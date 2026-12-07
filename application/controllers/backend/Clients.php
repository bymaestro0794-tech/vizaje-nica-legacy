<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Clients extends BackEndController
{
    protected $add;
    protected $index_title;
    protected $title;
    protected $success_add;
    protected $success_update_order;
    protected $success_edit;
    protected $success_delete;

    public function __construct()
    {
        parent::__construct(__CLASS__);

        $this->index_title = lang('Menu');
        $this->add = lang('Add');
        $this->success_update_order = lang('You have successfully updated display order!');
        $this->success_add = lang('You have successfully added an object');
        $this->success_edit = lang('You have successfully updated the object');
        $this->success_delete = lang('You have successfully deleted the object');

        $this->data['title'] = $this->index_title;
        $this->data['add'] = $this->add;
        $this->load->model('clients_model');
    }

    public function index()
    {
        init_load_img($this->main_page);
        $this->data['creator_flag_supported'] = $this->db->field_exists('is_creator', 'clients');


        if(isset($_GET['search']) && !empty($_GET['search'])){
            $objects = $this->clients_model->get_clients_active($_GET['search']);
            $this->data['objects'] = $objects;
            $this->data['count'] = 0;
        } else {
            $objects = $this->clients_model->pagination(40, isset($_GET['page']) ? $_GET['page'] : 1, isset($_GET['xml']) ? $_GET['xml'] : 1);
            $this->data['count'] = $objects['count'];
            $this->data['objects'] = $objects['data'];
        }
//
//        if(isset($_GET['search']) && !empty($_GET['search'])){
//            $objects = $this->clients_model->get_clients_active($_GET['search']);
//        } else{
//            $objects = $this->clients_model->find_active();
//        }

        $this->data['inner_view'] = $this->index_view;
//        $this->data['objects'] = $objects;

        $this->load->vars($this->data);
        $this->load->view($this->main_layout);
    }

    public function put()
    {
        check_if_POST();

        $post = array();

        init_load_img($this->main_page);

        try {
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index);
            }


            if (!empty($_FILES['img']['name'])) {
                $this->upload->do_upload('img');
                $file_data = $this->upload->data();
                $file = $file_data['file_name'];

                $file_types = array('.jpg', '.jpeg', '.gif', '.png');

                if (in_array(strtolower($file_data['file_ext']), $file_types)) {
                    $post['img'] = $file;
                }
            }

            $created = $this->clients_model->put($post);
            if (!$created) {
                throw new Exception('Ошибка записи данных в таблицу: ' . $this->main_page);
            }

            $_SESSION['success'] = $this->success_add;
        } catch (Exception $e) {
            log_message('error', $e->getMessage());
            $errors[] = 'Выброшено исключение : ' . $e->getMessage();
            $_SESSION['error'] = $errors;
        }

        redirect($this->path);
    }

    public function update_order()
    {
        check_if_POST();

        $this->load->model('clients_model');

        try {
            $post = $this->input->post('so');

            if (empty($post) || !is_array($post)) {
                throw new Exception('Ошибка в полученных данных!');
            }

            if (!$this->clients_model->update_sorder($post)) {
                throw new Exception('Ошибка записи данных в таблицу: ' . $this->main_page);
            }

            $_SESSION['success'] = $this->success_update_order;
        } catch (Exception $e) {
            $errors[] = 'Выброшено исключение : ' . $e->getMessage();
            $_SESSION['error'] = $errors;
        }

        redirect($this->path);
    }

    public function item($id = 0)
    {
        $id = (int)$id;
        init_load_img($this->main_page);
        $this->data['creator_flag_supported'] = $this->db->field_exists('is_creator', 'clients');
        $this->data['creator_commission_supported'] = $this->db->field_exists('creator_commission_percent', 'clients');
        $item = $this->clients_model->find_first($id);
        if (empty($item)) throw_on_404();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            try {
                foreach ($_POST as $index => $post_data) {
                    $post[$index] = $this->input->post($index);
                }

                if (!empty($this->data['creator_commission_supported'])) {
                    $commissionPercent = trim((string) ($post['creator_commission_percent'] ?? '0'));
                    if (!preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,2})?$/D', $commissionPercent)
                        || (float) $commissionPercent > 100) {
                        throw new InvalidArgumentException('Процент комиссии должен быть от 0 до 100.');
                    }
                    $post['creator_commission_percent'] = number_format((float) $commissionPercent, 2, '.', '');
                }

                if (!empty($post['password'])){
                    $post['password'] = sha1($post["password"]);
                } else {
                    unset($post['password']);
                }

                if (!$this->clients_model->update($post, $id)) {
                    throw new Exception('Ошибка записи данных в таблицу: ' . $this->main_page);
                }

                $_SESSION['success'] = $this->success_edit;
            } catch (Exception $e) {
                log_message('error', $e->getMessage());
                $errors[] = 'Выброшено исключение : ' . $e->getMessage();
                $_SESSION['error'] = $errors;
            }

            $item = $this->clients_model->find_first($id);
        }

        $this->load->model(
            'promocodes_model'
        );

        $promocodeEvents =
            $this->promocodes_model
                ->getClientEvents(
                    $id
                );

        $this->data['inner_view'] = $this->item_view;
        $this->data['title'] = 'Редактирование ' . $item->name;
        $this->data['parent_url'] = $this->path;
        $this->data['parent_title'] = $this->index_title;
        $this->data['item'] = $item;

        $this->data['social_identities'] = [];
        if ($this->admin_role === 'admin' && $this->db->table_exists('client_social_identities')) {
            $this->data['social_identities'] = $this->db
                ->select('provider, linked_at')
                ->where('client_id', $id)
                ->where_in('provider', ['google', 'telegram'])
                ->get('client_social_identities')->result_array();
            if (empty($_SESSION['admin_social_unlink_csrf'])) {
                $_SESSION['admin_social_unlink_csrf'] = bin2hex(random_bytes(32));
            }
            $this->data['social_unlink_csrf'] = $_SESSION['admin_social_unlink_csrf'];
        }

        $this->data['promocode_events'] =
            $promocodeEvents;

        $this->load->vars($this->data);
        $this->load->view($this->main_layout);
    }

    public function unlink_social($id = 0)
    {
        if ($this->admin_role !== 'admin' || empty($_SESSION['admin_id'])) show_error('Доступ запрещён.', 403);
        if ($this->input->method() !== 'post') show_404();

        $token = $_SESSION['admin_social_unlink_csrf'] ?? '';
        if ($token === '' || !hash_equals($token, (string) $this->input->post('token'))) {
            show_error('Недействительный запрос.', 403);
        }

        $id = (int) $id;
        $provider = $this->input->post('provider');
        if ($id <= 0 || !in_array($provider, ['google', 'telegram'], true)
            || !$this->db->table_exists('client_social_identities') || !$this->clients_model->find_first($id)) {
            show_404();
        }

        $deleted = $this->db->where('client_id', $id)->where('provider', $provider)->delete('client_social_identities');
        if ($deleted && $this->db->affected_rows() === 1) {
            $_SESSION['success'] = 'Привязка удалена.';
        } else {
            $_SESSION['error'] = ['Не удалось удалить привязку. Обновите карточку клиента.'];
        }
        redirect('/' . ADM_CONTROLLER . '/clients/item/' . $id);
    }

    public function delete($id = false)
    {
        $id = (int)$id;

        $item = $this->clients_model->find_first($id);

        if (empty($item)) throw_on_404();

        try {
            if (!empty($item->img)) {
                $fileList = recDirSearch($_SERVER['DOCUMENT_ROOT'] . '/public/clients/', $item->img);
            }

            if (!empty($fileList)) {
                foreach ($fileList as $file) {
                    unlink($file);
                }
            }
            if (!$this->clients_model->delete($id)) {
                throw new Exception('Ошибка удаления данных из таблицы: ' . $this->main_page);
            }
            $_SESSION['success'] = $this->success_delete;
        } catch (Exception $e) {
            $errors[] = 'Выброшено исключение : ' . $e->getMessage();
            $_SESSION['error'] = $errors;
        }

        redirect($this->path);
    }
}
