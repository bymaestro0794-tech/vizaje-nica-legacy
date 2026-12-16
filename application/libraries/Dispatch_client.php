<?php
defined('BASEPATH') or exit;

class Dispatch_client
{
    private $cfg;

    public function __construct(array $cfg)
    {
        $this->cfg = $cfg;
    }

    public static function uuid($v)
    {
        return is_string($v) && preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/Di', $v);
    }

    public static function eventId()
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 15) | 64);
        $b[8] = chr((ord($b[8]) & 63) | 128);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }

    public function request($path, $body = '')
    {
        if (!$this->cfg['enabled']) throw new RuntimeException('', 503);
        $ts = time();
        $sig = hash_hmac('sha256', $ts.'.'.$body, $this->cfg['api_key']);
        $headers = ["X-Integration-Timestamp: $ts", "X-Integration-Signature: $sig"];
        $ch = curl_init($this->cfg['origin'].'/v1/integrations/'.$path);
        if ($body !== '') {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER=>$headers, CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_CONNECTTIMEOUT=>3, CURLOPT_TIMEOUT=>10,
            CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2
        ]);
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false || $code < 200 || $code >= 300) throw new RuntimeException('', $raw === false ? 502 : $code);
        $response = json_decode($raw, true);
        if (!is_array($response['data'] ?? null)) throw new RuntimeException('', 502);
        return $response;
    }

    public function verify($raw, array $headers)
    {
        $id = $headers['HTTP_X_DELIVERY_EVENT_ID'] ?? '';
        $ts = $headers['HTTP_X_DELIVERY_TIMESTAMP'] ?? '';
        if (!$this->cfg['enabled'] || ($headers['HTTP_X_DELIVERY_KEY_ID'] ?? '') !== $this->cfg['key_id']
            || !self::uuid($id) || !ctype_digit($ts) || abs(time()-(int)$ts)>300
            || !hash_equals(hash_hmac('sha256', $ts.'.'.$id.'.'.$raw, $this->cfg['hook_key']),
                $headers['HTTP_X_DELIVERY_SIGNATURE'] ?? '')) throw new RuntimeException('',401);
        $e = json_decode($raw,true);
        if (($e['source_system'] ?? '') !== $this->cfg['source']) throw new RuntimeException('',403);
        if (($e['event_id'] ?? '') !== $id || !self::uuid($e['delivery_id'] ?? null)
            || !is_string($e['external_order_id'] ?? null) || !preg_match('/^[1-9][0-9]{0,17}$/D',$e['external_order_id'])
            || !in_array($e['source_channel'] ?? '', ['WEB','APP'], true)
            || ($e['event_version'] ?? null) !== 1 || !is_int($e['sequence'] ?? null) || $e['sequence'] < 1
            || !in_array($e['status'] ?? '', ['ASSIGNED','ACCEPTED','PICKED_UP','IN_TRANSIT','DELIVERED','FAILED','CANCELED'],true)
            || ($e['event_type'] ?? '') !== 'delivery.'.strtolower($e['status'])
            || !is_string($e['occurred_at'] ?? null) || strtotime($e['occurred_at']) === false) throw new RuntimeException('',400);
        return $e;
    }
}
