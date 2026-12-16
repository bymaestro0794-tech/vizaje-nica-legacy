<?php
defined('BASEPATH') or exit;

class Delivery_zones extends BackEndController
{
    public function __construct()
    {
        parent::__construct(__CLASS__);
        if (!in_array($this->admin_role, ['admin','operator'], true)) show_error('Доступ запрещён', 403);
        $this->load->model('Delivery_zone_model', 'zones');
        if (!$this->zones->available()) show_error('Примените миграцию справочника доставки на тестовой базе', 503);
    }

    private function visibleOrder($id)
    {
        $this->db->where('id', (int)$id);
        if ($this->admin_role === 'operator') {
            $this->db->group_start()->where('operator_admin_id', (int)$_SESSION['admin_id'])
                ->or_where('operator_admin_id', null)->or_where('operator_admin_id', 0)->group_end();
        }
        $order = $this->db->get('orders')->row();
        if (!$order || !in_array((int)$order->delivery, [2,3], true)) show_404();
        return $order;
    }

    public function index()
    {
        $sector = (string)$this->input->get('sector');
        $neighborhood = (int)$this->input->get('neighborhood');
        $review = $this->input->get('review') === '1';
        $offset = max(0, (int)$this->input->get('offset'));
        $sectors = $this->db->get('delivery_sectors')->result();
        $neighborhoods = $this->db->get('delivery_neighborhoods')->result();
        $this->db->select('o.id,o.order_id,o.address,z.sector,z.neighborhood_id,z.source,z.needs_review')
            ->from('orders o')->join('order_delivery_zones z', 'z.order_id=o.id', 'left')
            ->where_in('o.delivery', [2,3]);
        if ($this->admin_role === 'operator') {
            $this->db->group_start()->where('o.operator_admin_id', (int)$_SESSION['admin_id'])
                ->or_where('o.operator_admin_id', null)->or_where('o.operator_admin_id', 0)->group_end();
        }
        if ($sector === 'unknown') $this->db->where('z.sector IS NULL', null, false);
        elseif ($sector !== '') $this->db->where('z.sector', $sector);
        if ($neighborhood) $this->db->where('z.neighborhood_id', $neighborhood);
        if ($review) $this->db->group_start()->where('z.needs_review', 1)->or_where('z.order_id IS NULL', null, false)->group_end();
        $orders = $this->db->order_by('o.id', 'DESC')->limit(200, $offset)->get()->result();
        $this->db->select('z.sector,z.source, COUNT(*) AS total', false)->from('orders o')
            ->join('order_delivery_zones z', 'z.order_id=o.id', 'left')->where_in('o.delivery', [2,3]);
        if ($this->admin_role === 'operator') {
            $this->db->group_start()->where('o.operator_admin_id', (int)$_SESSION['admin_id'])
                ->or_where('o.operator_admin_id', null)->or_where('o.operator_admin_id', 0)->group_end();
        }
        $stats = $this->db->group_by(['z.sector','z.source'])->get()->result();
        $this->data += compact('sectors','neighborhoods','orders','sector','neighborhood','offset','stats','review');
        $this->renderZones('index');
    }

    public function item($id)
    {
        $order = $this->visibleOrder($id);
        $token = $_SESSION['zone_token'] ?? ($_SESSION['zone_token'] = bin2hex(random_bytes(32)));
        if ($this->input->method(true) === 'POST') {
            if (!is_string($_POST['token'] ?? null) || !hash_equals($token, $_POST['token'])) show_error('Обновите страницу', 403);
            $this->visibleOrder($id);
            if (isset($_POST['classify'])) {
                $this->zones->classifyOrder((int)$id);
                redirect('/cp/delivery_zones/item/'.(int)$id, 'location', 303);
                return;
            }
            if (!$this->zones->saveManual((int)$id, (string)($_POST['sector'] ?? ''),
                (int)($_POST['neighborhood'] ?? 0), (int)$_SESSION['admin_id'], (string)($_POST['hash'] ?? ''),
                $this->admin_role === 'operator' ? (int)$_SESSION['admin_id'] : 0)) {
                show_error('Адрес изменился или микрорайон не относится к сектору. Обновите страницу.', 409);
            }
            redirect('/cp/delivery_zones/item/'.(int)$id, 'location', 303);
            return;
        }
        $zone = $this->db->where('order_id', (int)$id)->get('order_delivery_zones')->row();
        $sectors = $this->db->get('delivery_sectors')->result();
        $neighborhoods = $this->db->get('delivery_neighborhoods')->result();
        $hash = $this->zones->addressHash($order);
        $this->data += compact('order','zone','sectors','neighborhoods','token','hash');
        $this->renderZones('item');
    }

    private function renderZones($view)
    {
        $this->data['title'] = 'Зоны доставки';
        $this->data['inner_view'] = 'dashboard/delivery_zones/'.$view;
        $this->output->set_header('Cache-Control: private, no-store');
        $this->load->vars($this->data);
        $this->load->view($this->main_layout);
    }
}
