<?php
defined('BASEPATH') or exit;

class Dispatch extends BackEndController
{
    public function __construct()
    {
        parent::__construct(__CLASS__);
        if (!in_array($this->admin_role,['admin','operator'],true)) show_error('Доступ запрещён',403);
        $this->config->load('manual_dispatch',true);
        if (!$this->config->item('enabled','manual_dispatch')) show_404();
        $this->load->model('Dispatch_model','bridge');
    }

    public function item($id=0)
    {
        $id=(int)$id;
        $admin=(int)$_SESSION['admin_id'];
        $operator=$this->admin_role==='operator'?$admin:0;
        $token=$_SESSION['dispatch_token'] ?? ($_SESSION['dispatch_token']=bin2hex(random_bytes(32)));
        $messages=[
            400=>'Delivery отклонил данные заказа. Проверьте поля.',
            401=>'Проверьте ключ и часы сервера.',403=>'Доступ или источник запрещён.',
            404=>'Заказ или курьер не найден.',409=>'Данные изменились или курьер недоступен. Проверьте состояние и выберите заново.',
            422=>'Проверьте статус, оплату, самовывоз, адрес и позиции заказа.',
            502=>'Нет корректного ответа Delivery.',503=>'Сервис временно недоступен.'
        ];
        try {
            $order=$this->bridge->order($id,$operator);
            $this->load->model('Delivery_zone_model', 'zones');
            $zonesAvailable = $this->zones->available();
            $zone = $zonesAvailable ? $this->db->where('order_id', $id)->get('order_delivery_zones')->row() : null;
            $sectors = $zonesAvailable ? $this->db->order_by('name_ru')->get('delivery_sectors')->result() : [];
            $zoneHash = $zonesAvailable ? $this->zones->addressHash($order) : '';
            if ($this->input->method(true)==='POST') {
                if (!is_string($_POST['token'] ?? null) || !hash_equals($token,$_POST['token'])) show_error('Обновите страницу',403);
                if (($_POST['kind'] ?? '') === 'zone.save') {
                    $sector = $_POST['sector'] ?? null;
                    $submittedHash = $_POST['zone_hash'] ?? null;
                    if (!$zonesAvailable) throw new RuntimeException('', 503);
                    if (!is_string($sector) || !is_string($submittedHash)) throw new RuntimeException('', 400);
                    $neighborhood = ($zone->sector ?? null) === $sector ? (int)($zone->neighborhood_id ?? 0) : 0;
                    if (!$this->zones->saveManual($id, $sector, $neighborhood, $admin, $submittedHash, $operator)) {
                        throw new RuntimeException('', 409);
                    }
                    redirect('/cp/dispatch/item/'.$id, 'location', 303);
                    return;
                }
                $event=$this->bridge->enqueue($id,$admin,$operator,$_POST);
                $this->bridge->send($event);
                redirect('/cp/dispatch/item/'.$id,'location',303);
                return;
            }
            $state=$this->bridge->state($id);
            $last=$this->bridge->lastEvent($id);
        } catch (Throwable $e) {
            $code=isset($messages[$e->getCode()])?$e->getCode():503;
            if ($code===409) {
                $_SESSION['dispatch_conflict']=true;
                redirect('/cp/dispatch/item/'.$id,'location',303);
                return;
            }
            show_error($messages[$code],$code);
            return;
        }
        $alerts=[];
        if (!empty($_SESSION['dispatch_conflict'])) {
            $alerts[]=$messages[409];
            unset($_SESSION['dispatch_conflict']);
        }
        $couriers=[];
        $fresh=false;
        $snapshot=null;
        try {
            $state=$this->bridge->refresh($id);
            $couriers=$this->bridge->client->request('couriers')['data'];
            $fresh=true;
        } catch (Throwable $e) {
            $alerts[]=$messages[$e->getCode()] ?? $messages[503];
        }
        try {
            $snapshot=$this->bridge->snapshot($order);
        } catch (Throwable $e) {
            $alerts[]=$messages[$e->getCode()] ?? $messages[503];
        }
        if ($last && $last->state!=='sent') {
            $alerts[]=$last->state==='queued'?'Событие в очереди. Обновите страницу позже.':
                ($messages[$last->http_code] ?? 'Ошибка передачи события.');
        }
        $district='Район не указан';
        foreach (['Centru','Ciocana','Rîșcani','Botanica','Buiucani'] as $name) {
            if (preg_match('/^(?:sector(?:ul)?|sect\.?|район)\s*:?\s*'. $name .'$/iu',trim((string)($order->district ?? '')))
                || strcasecmp(trim((string)($order->district ?? '')),$name)===0
                || preg_match('/(?:^|[,;])\s*(?:sector(?:ul)?|sect\.?|район)\s*:?\s*'.$name.'\s*(?:[,;]|$)/iu',$order->address)) {
                $district=$name;
                break;
            }
        }
        $selectedSector = $zone ? (string)$zone->sector : $district;
        if ($zone) {
            $district = 'Район не указан';
            foreach ($sectors as $sector) {
                if ($sector->code === $selectedSector) $district = $sector->name_ru;
            }
        }
        $this->data+=compact('order','state','couriers','token','alerts','district','snapshot','fresh','last','sectors','selectedSector','zoneHash');
        $this->data['title']='Доставка';
        $this->data['inner_view']='dashboard/orders/dispatch';
        $this->output->set_header('Cache-Control: private, no-store');
        $this->load->vars($this->data);
        $this->load->view($this->main_layout);
    }
}
