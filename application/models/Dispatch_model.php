<?php
defined('BASEPATH') or exit;
require_once APPPATH.'libraries/Dispatch_client.php';

class Dispatch_model extends CI_Model
{
    public $client;
    private $source;

    public function __construct()
    {
        parent::__construct();
        $this->config->load('manual_dispatch', true);
        $cfg = $this->config->item('manual_dispatch');
        if (!$cfg['enabled']) throw new RuntimeException('',503);
        $this->source = $cfg['source'];
        $this->client = new Dispatch_client($cfg);
        $this->db->db_debug = false;
        $this->db->save_queries = false;
    }

    private function sql($query, $params = [])
    {
        // CI logs the full interpolated SQL on query errors. Keep recipient data out of logs.
        if (strpos($query, 'INSERT INTO dispatch_outbox') === 0 || strpos($query, 'INSERT INTO dispatch_inbox') === 0) {
            $result = $this->db->simple_query($this->db->compile_binds($query,$params));
        } else {
            $result = $this->db->query($query,$params);
        }
        if (!$result) throw new RuntimeException('',503);
        return $result;
    }

    private function atomic(callable $fn)
    {
        if (!$this->db->trans_begin()) throw new RuntimeException('',503);
        try {
            $result = $fn();
            if (!$this->db->trans_status() || !$this->db->trans_commit()) throw new RuntimeException('',503);
            return $result;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        }
    }

    public function state($id, $lock = false)
    {
        $s = $this->sql('SELECT * FROM dispatch_state WHERE order_id=?'.($lock?' FOR UPDATE':''),[$id])->row();
        if ($s && $s->source !== $this->source) throw new RuntimeException('',403);
        return $s;
    }

    public function lastEvent($id)
    {
        return $this->sql('SELECT event_id,state,http_code,attempts,kind FROM dispatch_outbox WHERE order_id=? ORDER BY id DESC LIMIT 1',[$id])->row();
    }

    public function order($id,$operator,$lock = false)
    {
        $o = $this->sql('SELECT * FROM orders WHERE id=?'.($lock?' FOR UPDATE':''),[$id])->row();
        if (!$o || !in_array((int)$o->delivery,[2,3],true)) throw new RuntimeException('',404);
        if ($operator && (!property_exists($o,'operator_admin_id') ||
            (!empty($o->operator_admin_id) && (int)$o->operator_admin_id !== $operator))) throw new RuntimeException('',403);
        return $o;
    }

    public function snapshot($o)
    {
        $rows = $this->sql('SELECT op.id,op.qty,op.options,p.titleRU,p.titleRO,v.SKU,v.id variant_id
            FROM orders_products op LEFT JOIN products p ON p.id=op.product_id
            LEFT JOIN products_variable v ON v.id=op.options AND v.product_id=p.id
            WHERE op.order_id=? ORDER BY op.id LIMIT 101',[$o->id])->result();
        $district = '';
        if ($this->db->table_exists('order_delivery_zones') && $this->db->table_exists('delivery_sectors')) {
            $this->load->model('Delivery_zone_model', 'dispatch_zones');
            $zone = $this->sql('SELECT s.name_ro FROM order_delivery_zones z JOIN delivery_sectors s ON s.code=z.sector WHERE z.order_id=? AND z.address_hash=?',
                [(int)$o->id, $this->dispatch_zones->addressHash($o)])->row();
            $district = $zone->name_ro ?? '';
        }
        return self::mapOrder($o,$rows,$district);
    }

    public static function mapOrder($o,$rows,$district = '')
    {
        $channel = strtoupper((string)$o->order_source);
        $method = [1=>'CASH',2=>'PAYNET',3=>'CARD_ON_DELIVERY'][$o->payment] ?? null;
        $paid = $method === 'PAYNET' && (int)$o->pay_success === 1;
        if (!in_array($channel,['WEB','APP'],true) || !$method || ($method === 'PAYNET' && !$paid)
            || !in_array($o->status,['new','progress','courier'],true) || !$rows || count($rows)>100
            || !in_array((int)$o->delivery,[2,3],true)) throw new RuntimeException('',422);
        $minor = 0;
        foreach ([$o->total,$o->delivery_price,$o->bonus_minus ?? 0] as $i=>$value) {
            if (!is_numeric($value) || $value < 0) throw new RuntimeException('',422);
            $minor += ($i===2 ? -1 : 1) * (int)round($value*100);
        }
        if ($minor<0 || $minor>2147483647) throw new RuntimeException('',422);
        $items = [];
        foreach ($rows as $r) {
            $name = trim((string)($r->titleRU ?: $r->titleRO));
            if (!$name || mb_strlen($name)>200 || !is_numeric($r->qty) || $r->qty<=0 || $r->qty>10000
                || ($r->options && !$r->variant_id)) throw new RuntimeException('',422);
            $line = ['externalItemId'=>(string)$r->id,'name'=>$name,'quantity'=>(float)$r->qty];
            if ($r->variant_id) $line['variant'] = (string)($r->SKU ?: $r->variant_id);
            if (mb_strlen($line['variant'] ?? '')>200) throw new RuntimeException('',422);
            $items[] = $line;
        }
        $notes = trim((string)($channel==='APP' ? ($o->notes ?? '') : ($o->message ?? '')));
        $address = trim((string)$o->address);
        if ($district !== '') $address .= ', sectorul '.$district;
        $data = ['sourceChannel'=>$channel,'deliveryMethod'=>(int)$o->delivery===3?'EXPRESS':'COURIER',
            'sourceOrderStatus'=>$o->status,'items'=>$items,'recipientName'=>trim($o->name.' '.$o->surname),
            'recipientPhone'=>trim((string)$o->phone),'deliveryAddress'=>$address,'deliveryNotes'=>$notes!==''?$notes:null,
            'paymentMethod'=>$method,'paymentStatus'=>$paid?'PAID':'PENDING','currency'=>'MDL','amountToCollectMinor'=>$paid?0:$minor];
        foreach (['recipientName'=>200,'recipientPhone'=>32,'deliveryAddress'=>500] as $k=>$max) {
            if (!$data[$k] || mb_strlen($data[$k])>$max) throw new RuntimeException('',422);
        }
        if (mb_strlen((string)$data['deliveryNotes'])>1000 || mb_strlen($data['deliveryAddress'])<5
            || strlen(preg_replace('/\D/','',$data['recipientPhone']))<5) throw new RuntimeException('',422);
        return $data;
    }

    public static function fingerprint($data)
    {
        return hash('sha256',json_encode($data,JSON_THROW_ON_ERROR));
    }

    public function enqueue($id,$admin,$operator,$form)
    {
        return $this->atomic(function() use ($id,$admin,$operator,$form) {
            $o = $this->order($id,$operator,true);
            $data = $this->snapshot($o);
            if (($form['hash'] ?? '') !== self::fingerprint($data)) throw new RuntimeException('',409);
            $s = $this->state($id,true);
            if (!$s) {
                $this->sql('INSERT INTO dispatch_state(order_id,source,channel) VALUES(?,?,?)',[$id,$this->source,$data['sourceChannel']]);
                $s = $this->state($id,true);
            }
            $last = $this->lastEvent($id);
            if (($last && $last->state==='queued') || $s->channel!==$data['sourceChannel']
                || (string)$s->seq !== ($form['seq'] ?? '')) throw new RuntimeException('',409);
            $kind = $form['kind'] ?? '';
            $event = ['eventId'=>Dispatch_client::eventId(),'eventType'=>$kind,'externalOrderId'=>(string)$id,
                'sourceSystem'=>$this->source,'occurredAt'=>gmdate('Y-m-d\TH:i:s.000\Z')];
            if ($kind==='dispatch.assign') {
                $courier = $form['courier'] ?? '';
                $reason = trim((string)($form['reason'] ?? ''));
                if (!$s->delivery_id || !in_array($s->status,['PENDING','ASSIGNED'],true)
                    || $s->snapshot_hash !== self::fingerprint($data) || !Dispatch_client::uuid($courier)
                    || $courier===$s->courier || ($s->status==='ASSIGNED' && $reason==='') || mb_strlen($reason)>500)
                    throw new RuntimeException('',409);
                $event['courierId']=$courier;
                $event['expectedSequence']=(int)$s->seq;
                if ($reason!=='') $event['reason']=$reason;
            } else {
                if ($kind!==($s->delivery_id?'order.updated':'order.created')
                    || !in_array($s->status,['LOCAL','PENDING','ASSIGNED','ACCEPTED'],true)) throw new RuntimeException('',409);
                $event['order']=$data;
            }
            $this->sql('INSERT INTO dispatch_outbox(event_id,order_id,admin_id,kind,payload,due) VALUES(?,?,?,?,?,UTC_TIMESTAMP())',
                [$event['eventId'],$id,$admin,$kind,json_encode($event,JSON_THROW_ON_ERROR)]);
            return $event['eventId'];
        });
    }

    private function merge($id,$data,$hash=null)
    {
        $s = $this->state($id,true);
        if (!$s || !Dispatch_client::uuid($data['id'] ?? null) || ($s->delivery_id && $s->delivery_id!==$data['id'])
            || ($data['sourceSystem'] ?? '')!==$s->source || ($data['externalOrderId'] ?? '')!==(string)$id
            || ($data['sourceChannel'] ?? '')!==$s->channel || !is_int($data['eventSequence'] ?? null)
            || $data['eventSequence']<0 || !array_key_exists('assignedCourierId',$data)
            || ($data['assignedCourierId']!==null && !Dispatch_client::uuid($data['assignedCourierId']))
            || !in_array($data['status'] ?? '',['PENDING','ASSIGNED','ACCEPTED','PICKED_UP','IN_TRANSIT','DELIVERED','CANCELED','FAILED'],true))
            throw new RuntimeException('',502);
        if ($data['eventSequence'] >= $s->seq) {
            $this->sql('UPDATE dispatch_state SET delivery_id=?,seq=?,status=?,courier=? WHERE order_id=?',
                [$data['id'],$data['eventSequence'],$data['status'],$data['assignedCourierId'],$id]);
        }
        if ($hash) $this->sql('UPDATE dispatch_state SET snapshot_hash=? WHERE order_id=?',[$hash,$id]);
    }

    public function refresh($id)
    {
        $s=$this->state($id);
        if (!$s || !$s->delivery_id) return $s;
        $response=$this->client->request('deliveries/'.$s->delivery_id);
        $this->atomic(function() use ($id,$response) { $this->merge($id,$response['data']); });
        return $this->state($id);
    }

    public function drain()
    {
        $rows=$this->sql("SELECT event_id FROM dispatch_outbox WHERE state='queued' AND due<=UTC_TIMESTAMP() ORDER BY due LIMIT 20")->result();
        foreach ($rows as $row) $this->send($row->event_id);
    }

    public function send($eventId)
    {
        // Lease expires on worker crash. Only the current attempt can finish the row.
        $this->sql("UPDATE dispatch_outbox SET attempts=attempts+1,due=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 90 SECOND)
            WHERE event_id=? AND state='queued' AND due<=UTC_TIMESTAMP()",[$eventId]);
        if (!$this->db->affected_rows()) return;
        $r=$this->sql('SELECT * FROM dispatch_outbox WHERE event_id=?',[$eventId])->row();
        $event=json_decode($r->payload,true,512,JSON_THROW_ON_ERROR);
        if ($event['sourceSystem']!==$this->source) throw new RuntimeException('',403);
        try {
            $response=$this->client->request($r->kind==='dispatch.assign'?'dispatch/assign':'events',$r->payload);
            foreach (['eventId','eventType','externalOrderId'] as $k) {
                if (($response[$k] ?? null)!==$event[$k]) throw new RuntimeException('',502);
            }
            if (($response['deliveryId'] ?? '')!==($response['data']['id'] ?? null)) throw new RuntimeException('',502);
            $this->atomic(function() use ($r,$event,$response) {
                $this->merge($r->order_id,$response['data'],isset($event['order'])?self::fingerprint($event['order']):null);
                $this->sql("UPDATE dispatch_outbox SET state='sent',http_code=200 WHERE id=? AND attempts=? AND state='queued'",[$r->id,$r->attempts]);
                if (!$this->db->affected_rows()) throw new RuntimeException('',503);
            });
        } catch (RuntimeException $e) {
            $code=$e->getCode();
            $retry=$code>=500 || in_array($code,[408,425,429],true);
            $delay=min(3600,30*(2**min(7,$r->attempts-1)));
            $this->sql("UPDATE dispatch_outbox SET state=?,http_code=?,due=DATE_ADD(UTC_TIMESTAMP(),INTERVAL ? SECOND)
                WHERE id=? AND attempts=? AND state='queued'",[$retry?'queued':'failed',$code,$delay,$r->id,$r->attempts]);
        }
    }

    public function receive($raw,$headers)
    {
        $e=$this->client->verify($raw,$headers);
        return $this->atomic(function() use ($e,$raw) {
            $id=$e['external_order_id'];
            // Match enqueue's lock order before updating the commercial status.
            $order = $this->sql('SELECT id FROM orders WHERE id=? FOR UPDATE', [$id])->row();
            $s=$this->state($id,true);
            if (!$order || !$s || !$s->delivery_id) throw new RuntimeException('',503);
            if ($s->delivery_id!==$e['delivery_id'] || $s->channel!==$e['source_channel']) throw new RuntimeException('',409);
            $prior=$this->sql('SELECT payload FROM dispatch_inbox WHERE event_id=?',[$e['event_id']])->row();
            if ($prior && $prior->payload!==$raw) throw new RuntimeException('',409);
            if (!$prior) {
                $this->sql('INSERT INTO dispatch_inbox(event_id,order_id,seq,status,payload,received) VALUES(?,?,?,?,?,UTC_TIMESTAMP())',
                    [$e['event_id'],$id,$e['sequence'],$e['status'],$raw]);
                if ($e['sequence']>$s->seq) {
                    $this->sql("UPDATE dispatch_state SET seq=?,status=?,courier=IF(? IN ('ASSIGNED','CANCELED'),NULL,courier) WHERE order_id=?",
                        [$e['sequence'],$e['status'],$e['status'],$id]);
                }
                if ($e['sequence'] > $s->seq || ($e['sequence'] == $s->seq && $e['status'] === $s->status)) {
                    if ($e['status'] === 'IN_TRANSIT') {
                        $this->sql("UPDATE orders SET status='courier' WHERE id=? AND status IN ('new','progress')", [$id]);
                    } elseif ($e['status'] === 'DELIVERED') {
                        $this->sql("UPDATE orders SET status='delivered' WHERE id=? AND status IN ('new','progress','courier')", [$id]);
                    }
                }
            }
            return ['eventId'=>$e['event_id'],'accepted'=>true,'idempotent'=>(bool)$prior];
        });
    }
}
