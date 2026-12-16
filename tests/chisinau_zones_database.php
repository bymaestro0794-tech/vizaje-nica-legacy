<?php
// Run only against a disposable local MariaDB instance on port 34986.
if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--disposable') exit(1);
define('BASEPATH', dirname(__DIR__).'/system/');
define('APPPATH', dirname(__DIR__).'/application/');
define('ENVIRONMENT', 'testing');
function log_message(...$args) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function config_item($key) { return false; }
class CI_Model {
    public $db, $load, $chisinau_zones;
    public function __construct() {
        $this->db = $GLOBALS['db'];
        $this->load = new class($this) {
            private $model;
            public function __construct($model) { $this->model = $model; }
            public function library($name) {
                require_once APPPATH.'libraries/Chisinau_zones.php';
                $this->model->chisinau_zones = new Chisinau_zones();
            }
        };
    }
}
require BASEPATH.'database/DB.php';
require APPPATH.'models/Delivery_zone_model.php';
$db = DB(['hostname'=>'127.0.0.1','port'=>34986,'username'=>'root','password'=>'','database'=>'',
    'dbdriver'=>'mysqli','db_debug'=>false,'char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_unicode_ci','pconnect'=>false], true);
$name = 'zones_test_'.bin2hex(random_bytes(6));
function checkZone($condition) { if (!$condition) throw new Exception('Zone test failed at '.debug_backtrace()[0]['line']); }
checkZone($db->query("CREATE DATABASE $name") && $db->db_select($name));
foreach (explode(';', file_get_contents(dirname(__DIR__).'/database/patches/2026-12-16-chisinau-zones.sql')) as $sql) {
    if (trim($sql)) checkZone($db->query($sql));
}
checkZone($db->query("CREATE TABLE orders AS SELECT 1 id, 2 delivery, 5 operator_admin_id,
    'Chisinau, test' address, 'Chisinau' city, 'Centru' district, NULL latitude, NULL longitude"));
checkZone($db->query('ALTER TABLE orders MODIFY address VARCHAR(500), MODIFY city VARCHAR(100), MODIFY district VARCHAR(100)'));
$model = new Delivery_zone_model();
$model->classifyOrder(1);
$get = function() use ($db) { return $db->query('SELECT * FROM order_delivery_zones WHERE order_id=1')->row(); };
checkZone($get()->sector === 'Centru' && $get()->source === 'district');
$order = $db->query('SELECT * FROM orders WHERE id=1')->row();
checkZone(!$model->saveManual(1,'Botanica',0,6,$model->addressHash($order),6));
checkZone($model->saveManual(1,'Botanica',0,5,$model->addressHash($order),5));
checkZone($db->query("UPDATE orders SET address='Changed' WHERE id=1"));
$model->classifyOrder(1);
checkZone($get()->sector === 'Botanica' && $get()->source === 'manual' && (int)$get()->needs_review === 1);
checkZone(!$model->saveManual(1,'Centru',0,5,$model->addressHash($order)));
$db->query("INSERT INTO orders (id,delivery,operator_admin_id,address,city,district) VALUES (2,2,0,'Outside','Orhei','Centru')");
$model->classifyOrder(2);
checkZone($db->query('SELECT sector FROM order_delivery_zones WHERE order_id=2')->row()->sector === null);
$db->query("INSERT INTO orders (id,delivery,operator_admin_id,address,city,district) VALUES (3,2,0,'Old','Chisinau','Centru')");
$model->classifyOrder(3);
checkZone($db->query("UPDATE orders SET address='New unknown address' WHERE id=3"));
$model->classifyOrder(3);
checkZone($db->query('SELECT sector FROM order_delivery_zones WHERE order_id=3')->row()->sector === null);
echo "Migration, classification, permissions, manual priority and address changes OK\n";
