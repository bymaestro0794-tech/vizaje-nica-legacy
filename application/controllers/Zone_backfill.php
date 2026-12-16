<?php
defined('BASEPATH') or exit;

class Zone_backfill extends CI_Controller
{
    public function index($database = '', $after = 0)
    {
        if (PHP_SAPI !== 'cli') show_404();
        $environment = getenv('VN_ZONES_ENV');
        if (!in_array($environment, ['local','staging'], true) || getenv('VN_ZONES_BACKFILL') !== '1'
            || !preg_match('/_(?:local|staging)$/D', $database)
            || $this->db->database !== $database) {
            fwrite(STDERR, "Set the isolated database name and enable local/staging backfill.\n");
            exit(1);
        }
        $this->load->model('Delivery_zone_model', 'zones');
        if (!$this->zones->available()) {
            fwrite(STDERR, "Apply the zones migration first.\n");
            exit(1);
        }
        $orders = $this->db->select('id')->where_in('delivery', [2,3])->where('id >', (int)$after)
            ->order_by('id', 'ASC')->limit(500)->get('orders')->result();
        $cursor = (int)$after;
        foreach ($orders as $order) {
            $this->zones->classifyOrder($order->id);
            $cursor = (int)$order->id;
        }
        echo 'Processed '.count($orders).", next cursor ".$cursor."\n";
    }
}
