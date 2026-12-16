<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class BackEndController extends CI_Controller
{
    protected $site_url;
    protected $main_page;
    protected $main_layout;
    protected $indev_view;
    protected $item_view;
    protected $view;
    protected $path;
    protected $a_path;
    protected $e_path;
    protected $o_path;
    protected $del_path;
    protected $data;
    protected $admin_role = 'admin';

    private function _enforce_admin_role()
    {
        if ($this->admin_role === 'admin' || empty($_SESSION['admin_id'])) {
            return;
        }

        $controller = (string) uri(2);
        $operator_controllers = array('orders', 'feedback', 'products', 'dispatch', 'delivery_zones');
        $accountant_controllers = array('orders', 'creators', 'creator_payouts');

        if ($this->admin_role === 'operator') {
            if (in_array($controller, $operator_controllers, true)) {
                return;
            }

            // Operators can open administrative pages by URL. Keep write endpoints
            // in previously inaccessible sections restricted to administrators.
            $readMethods = array(
                'index', 'item', 'view', 'profile', 'preview', 'products',
                'funnel', 'site', 'raffle_settings', 'raffle_participants',
                'health', 'stats', 'product_lookup', 'variant_lookup', 'products_alt'
            );
            $method = strtolower((string) $this->router->fetch_method());
            $requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
            if (in_array($requestMethod, array('GET', 'HEAD'), true)
                && in_array($method, $readMethods, true)) {
                return;
            }
        }

        $allowed = $this->admin_role === 'operator'
            ? $operator_controllers
            : ($this->admin_role === 'accountant' ? $accountant_controllers : array());

        if (!in_array($controller, $allowed, true)) {
            show_error('У вас нет доступа к этому разделу админки.', 403, 'Доступ запрещён');
        }
    }

    private function _is_logged_in()
    {
        $admin_id = @$_SESSION['admin_id'];
        $login = @$_SESSION['login'];
        $key = @$_SESSION['admin_key'];

        if (empty($admin_id) || empty($login) || empty($key)) {

            if (uri(1) != 'cp' || uri(2) != 'login') {
                redirect("/cp/login/");
                exit();
            }
        }
        log_message(
            'error',
            'ADMIN CHECK: sid=' . session_id()
            . ' admin_id=' . ($_SESSION['admin_id'] ?? 'none')
            . ' login=' . ($_SESSION['login'] ?? 'none')
            . ' key=' . (!empty($_SESSION['admin_key']) ? 'yes' : 'no')
        );
    }

    private function _admin_is_valid()
    {

        if (uri(1) == 'cp' && uri(2) == 'logout') {
            return false;
        }
        $admin_id = (int)@$_SESSION['admin_id'];
        $login = @$_SESSION['login'];
        $key = @$_SESSION['admin_key'];

        if (!empty($admin_id) && !empty($login) && !empty($key)) {
            try {
                $admin = $this->db->where('ID', $admin_id)->get('admins')->row();

                if (empty($admin)) {
                    throw new Exception('Admin ERROR');
                }

                // Until the role patch is applied, existing admins retain full access.
                $this->admin_role = isset($admin->role) ? (string) $admin->role : 'admin';
                if (!in_array($this->admin_role, array('admin', 'operator', 'accountant'), true)) {
                    $this->admin_role = 'restricted';
                }

                if ($login != $admin->login) {
                    throw new Exception('Login ERROR');
                }

                $key_check = hash('sha512', $admin->login . $admin->password);

                if ($key != $key_check) {
                    throw new Exception('Key ERROR');
                }
            } catch (Exception $e) {
                log_message('error', $e->getMessage());
                redirect("/cp/logout/");
                exit();
            }
        }
    }

    public function __construct($class)
    {
        parent::__construct();

        session_start();
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $started = session_start();

            log_message(
                'error',
                'SESSION: started=' . ($started ? 'yes' : 'no')
                . ' status=' . session_status()
                . ' sid=' . session_id()
                . ' save_path=' . session_save_path()
            );
        }

        header('Content-type: text/html; charset=utf-8');

        $this->_is_logged_in();

        $this->_admin_is_valid();
        $this->_enforce_admin_role();

        $this->output->set_header('X-XSS-Protection: 1; mode=block');

        $this->output->set_header('X-Frame-Options: DENY');

        $this->output->set_header('X-Content-Type-Options: nosniff');

        // limba default pentru adminka
        $this->lang->load('site', get_language_for_admin());

        $this->site_url = (isset($_SERVER['HTTPS']) ? "https" : "http") . '://' . $_SERVER['HTTP_HOST'] . '/ru/';
        $this->main_page = strtolower($class);
        $this->main_layout = 'dashboard/index';
        $this->folder = 'dashboard/' . $this->main_page . '/';
        $this->path = '/' . ADM_CONTROLLER . '/' . $this->main_page . '/';
        $this->index_view = $this->folder . 'index';
        $this->item_view = $this->folder . 'item';

        $this->a_path = $this->path . 'put';
        $this->e_path = $this->path . 'item/';
        $this->o_path = $this->path . 'update_order';
        $this->del_path = $this->path . 'delete/';

        $this->data['path'] = $this->path;
        $this->data['a_path'] = $this->a_path;
        $this->data['e_path'] = $this->e_path;
        $this->data['o_path'] = $this->o_path;
        $this->data['del_path'] = $this->del_path;
        $this->data['site_url'] = $this->site_url;
        $this->data['table'] = strtolower($class);
        $this->data['admin_role'] = $this->admin_role;
        $this->data['count_order'] = $this->db->select('id')->where('status','new')->get('orders')->result();

        $this->load->model('site_feedback_model');
        $this->data['new_feedback_count'] = $this->site_feedback_model->count_new_feedback();

        // Keep actionable creator-program counts available in the shared admin sidebar.
        // The tables may not exist yet on older environments, so fail closed to zero.
        $this->data['creator_program_pending_count'] = 0;
        if ($this->db->table_exists('creator_program_applications')) {
            $row = $this->db->select('COUNT(*) AS total', false)
                ->where('status', 'pending')
                ->get('creator_program_applications')
                ->row();
            $this->data['creator_program_pending_count'] = $row ? (int) $row->total : 0;
        }

        $this->data['creator_payout_pending_count'] = 0;
        if ($this->db->table_exists('creator_payout_requests')) {
            $row = $this->db->select('COUNT(*) AS total', false)
                ->where('status', 'pending')
                ->get('creator_payout_requests')
                ->row();
            $this->data['creator_payout_pending_count'] = $row ? (int) $row->total : 0;
        }

        $this->data['creator_feedback_pending_count'] = 0;
        if ($this->db->table_exists('creator_feedback_messages')) {
            $row = $this->db->select('COUNT(*) AS total', false)
                ->where('status', 'new')
                ->get('creator_feedback_messages')
                ->row();
            $this->data['creator_feedback_pending_count'] = $row ? (int) $row->total : 0;
        }
    }
}
