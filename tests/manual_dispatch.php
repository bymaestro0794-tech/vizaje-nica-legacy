<?php
// CLI only. Dedicated local disposable MariaDB, no application configuration.
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH',dirname(__DIR__).'/system/');
define('APPPATH',dirname(__DIR__).'/application/');
define('ENVIRONMENT','testing');
function log_message(...$args) {}
function is_php($v) { return version_compare(PHP_VERSION,$v,'>='); }
function config_item($key) { return false; }
class CI_Model {
    public $config, $db;
    function __construct() { $this->config=$GLOBALS['testConfig']; $this->db=$GLOBALS['db']; }
}
require BASEPATH.'database/DB.php';
require APPPATH.'models/Dispatch_model.php';
function check($condition) { if (!$condition) throw new Exception('Failed at '.debug_backtrace()[0]['line']); }
function rejects($code,$fn) {
    try { $fn(); } catch (RuntimeException $e) { check($e->getCode()===$code); return; }
    throw new Exception('Expected '.$code);
}
$testConfig=new class {
    function load(...$args) {}
    function item($key) { return ['enabled'=>true,'source'=>'test','hook_key'=>str_repeat('x',32),'key_id'=>'test']; }
};
$o=(object)['id'=>7,'status'=>'progress','order_source'=>'app','payment'=>1,'pay_success'=>0,'delivery'=>2,'total'=>'123.55',
    'delivery_price'=>10,'bonus_minus'=>2,'name'=>'Тест','surname'=>'Test','phone'=>'+000000','address'=>'Test 1','notes'=>'APP note'];
$rows=[(object)['id'=>5,'titleRU'=>'Товар','qty'=>2,'options'=>0,'variant_id'=>null]];
check(Dispatch_model::mapOrder($o,$rows)['amountToCollectMinor']===13155);
check(Dispatch_model::mapOrder($o,$rows)['deliveryNotes']==='APP note');
$o->stores=12;
check(Dispatch_model::mapOrder($o,$rows)['deliveryMethod']==='COURIER');
$o->payment=2;
rejects(422,function()use($o,$rows){Dispatch_model::mapOrder($o,$rows);});
$o->pay_success=1;
check(Dispatch_model::mapOrder($o,$rows)['amountToCollectMinor']===0);
$o->delivery=1;
rejects(422,function()use($o,$rows){Dispatch_model::mapOrder($o,$rows);});
echo "Mapping OK\n";
if (($argv[1]??'')!=='--database') exit;
$db=DB(['hostname'=>'127.0.0.1','port'=>34986,'username'=>'root','password'=>'','database'=>'','dbdriver'=>'mysqli',
    'db_debug'=>false,'char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_unicode_ci','pconnect'=>false],true);
$name='dispatch_test_'.bin2hex(random_bytes(6));
check($db->query("CREATE DATABASE $name") && $db->db_select($name));
foreach(explode(';',file_get_contents(dirname(__DIR__).'/database/patches/2026-12-16-manual-dispatch.sql')) as $sql)
    if (trim($sql)) check($db->query($sql));
check($db->query("CREATE TABLE orders AS SELECT 7 id, 2 delivery, 17 operator_admin_id, 'web' order_source, 'progress' status,
    3 payment, 100 total, 10 delivery_price, 0 bonus_minus, 'N' name, 'A' surname, '123456' phone, 'Test 1' address, '' message"));
check($db->query('CREATE TABLE orders_products AS SELECT 7 order_id, 1 id, 1 product_id, 1 qty, 0 options'));
check($db->query("CREATE TABLE products AS SELECT 1 id,'Продукт' titleRU,'Produs' titleRO"));
check($db->query("CREATE TABLE products_variable AS SELECT 2 id,1 product_id,'sku' SKU"));
$m=new Dispatch_model();
$real=$m->client;
$m->client=new class {
    public $code=503,$bodies=[],$seq=0,$courier=null;
    function request($path,$body='') {
        $this->bodies[]=$body;
        if ($this->code) throw new RuntimeException('',$this->code);
        $e=json_decode($body,true);
        if ($path==='dispatch/assign') { $this->seq++; $this->courier=$e['courierId']; }
        $id='30000000-0000-4000-8000-000000000001';
        return (array)$e+['deliveryId'=>$id,'data'=>['sourceSystem'=>'test','sourceChannel'=>'WEB','externalOrderId'=>'7',
            'id'=>$id,'status'=>$this->seq?'ASSIGNED':'PENDING','eventSequence'=>$this->seq,'assignedCourierId'=>$this->courier]];
    }
};
rejects(403,function()use($m){$m->order(7,18);});
$form=['seq'=>'0','kind'=>'order.created','hash'=>Dispatch_model::fingerprint($m->snapshot($m->order(7,17)))];
$m->send($m->enqueue(7,17,17,$form));
check($m->lastEvent(7)->state==='queued');
rejects(409,function()use($m,$form){$m->enqueue(7,17,17,$form);});
$db->query('UPDATE dispatch_outbox SET due=UTC_TIMESTAMP()');
$m->client->code=0;
$m->drain();
check($m->client->bodies[0]===$m->client->bodies[1] && $m->state(7)->status==='PENDING');
$form['kind']='order.updated';
foreach ([400,401,403,404] as $code) {
    $m->client->code=$code;
    $m->send($m->enqueue(7,17,17,$form));
    check($m->lastEvent(7)->state==='failed' && (int)$m->lastEvent(7)->http_code===$code);
}
$m->client->code=0;
$m->send($m->enqueue(7,17,17,$form));
$form['kind']='dispatch.assign';
$form['courier']=Dispatch_client::eventId();
$m->client->code=409;
$m->send($m->enqueue(7,17,17,$form));
check($m->lastEvent(7)->state==='failed');
$m->client->code=0;
$m->send($m->enqueue(7,17,17,$form));
check($m->refresh(7)->courier===$form['courier']);
rejects(409,function()use($m,$form){$m->enqueue(7,17,17,$form);});
$state=$m->state(7);
$order=$m->order(7,17);
$order->order_id='SYNTH';
$snapshot=$m->snapshot($order);
$district='Район не указан';
$token='test';
$alerts=[];
$last=$m->lastEvent(7);
$fresh=true;
$couriers=[['id'=>$state->courier,'name'=>'<Test>','available'=>true],
    ['id'=>Dispatch_client::eventId(),'name'=>'Other','available'=>false]];
ob_start();
require APPPATH.'views/dashboard/orders/dispatch.php';
$html=ob_get_clean();
check(strpos($html,'&lt;Test&gt;')!==false && strpos($html,'Переназначить')!==false && substr_count($html,'disabled')===2);
echo "Dispatch form and stale version OK\n";
$form['seq']='1';
$form['courier']=Dispatch_client::eventId();
rejects(409,function()use($m,$form){$m->enqueue(7,17,17,$form);});
$form['reason']='Test';
$m->send($m->enqueue(7,17,17,$form));
check((int)$m->state(7)->seq===2);
echo "Queue, update, conflict and reassignment OK\n";
$m->client=$real;
function hook($m,$seq,$status,$id,$age=0,$bad=false) {
    $ts=(string)(time()-$age);
    $raw=json_encode(['event_id'=>$id,'event_version'=>1,'source_system'=>'test','source_channel'=>'WEB',
        'external_order_id'=>'7','delivery_id'=>'30000000-0000-4000-8000-000000000001','sequence'=>$seq,
        'status'=>$status,'event_type'=>'delivery.'.strtolower($status),'occurred_at'=>'2026-01-15T12:01:00Z']);
    return $m->receive($raw,['HTTP_X_DELIVERY_EVENT_ID'=>$id,'HTTP_X_DELIVERY_TIMESTAMP'=>$ts,'HTTP_X_DELIVERY_KEY_ID'=>'test',
        'HTTP_X_DELIVERY_SIGNATURE'=>$bad?'bad':hash_hmac('sha256',$ts.'.'.$id.'.'.$raw,str_repeat('x',32))]);
}
$id=Dispatch_client::eventId();
rejects(401,function()use($m,$id){hook($m,3,'IN_TRANSIT',$id,305);});
rejects(401,function()use($m,$id){hook($m,3,'IN_TRANSIT',$id,0,true);});
check(!hook($m,3,'IN_TRANSIT',$id)['idempotent']);
check(hook($m,3,'IN_TRANSIT',$id)['idempotent']);
rejects(409,function()use($m,$id){hook($m,4,'DELIVERED',$id);});
hook($m,4,'DELIVERED',Dispatch_client::eventId());
hook($m,1,'ASSIGNED',Dispatch_client::eventId());
check($m->state(7)->status==='DELIVERED' && $m->order(7,17)->status==='progress');
echo "Inbox, signature, replay, sequence and separation OK\n";
