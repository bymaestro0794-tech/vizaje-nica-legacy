<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Creators extends BackEndController
{
    public function __construct()
    {
        parent::__construct(__CLASS__);
        $this->load->model('creators_model');
        $this->data['title'] = 'Креаторы';
    }

    public function index()
    {
        $state = (string) $this->input->get('state', true);
        $this->data['selected_state'] = in_array($state, array('all', 'active', 'inactive'), true) ? $state : 'all';
        $this->data['search'] = trim((string) $this->input->get('search', true));
        $this->data['creators'] = $this->creators_model->listCreators(
            $this->data['search'],
            $this->data['selected_state']
        );
        $this->data['creator_flag_supported'] = $this->db->field_exists('is_creator', 'clients');
        $this->data['inner_view'] = 'dashboard/creators/index';
        $this->load->vars($this->data);
        $this->load->view($this->main_layout);
    }

    private function profileCreator(int $id)
    {
        if (!in_array($this->admin_role, array('admin', 'operator'), true) || empty($_SESSION['admin_id'])) {
            show_error('Доступ запрещён.', 403);
        }
        if ($this->admin_role === 'operator' && $this->input->method() !== 'get') {
            show_error('Доступ запрещён.', 403);
        }
        $this->load->model(array('clients_model', 'creator_profiles_model'));
        $creator = $this->clients_model->get_client($id);
        if (!$creator || empty($creator->is_creator)) show_404();
        if (!$this->creator_profiles_model->available()) show_error('Примените SQL-патч публичных профилей.', 503);
        return $creator;
    }

    public function profile($id = 0)
    {
        $id = (int) $id;
        $creator = $this->profileCreator($id);
        $model = $this->creator_profiles_model;
        $profile = $model->profile($id);
        $path = '/' . ADM_CONTROLLER . '/creators/profile/' . $id;
        $csrf = $_SESSION['creator_profiles_csrf'] ?? bin2hex(random_bytes(32));
        $_SESSION['creator_profiles_csrf'] = $csrf;
        $error = '';

        if ($this->input->method() === 'post') {
            if (!hash_equals($csrf, (string) $this->input->post('csrf'))) show_error('Форма устарела.', 403);
            try {
                if ($this->input->post('section') === 'profile') {
                    $slug = !empty($profile['referral_link_id']) ? $profile['slug'] : $this->text('slug', 80);
                    $name = $this->text('display_name', 100);
                    if (!$name || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
                        throw new InvalidArgumentException('Укажите имя и адрес латиницей, например molly.');
                    }
                    $saved = $model->saveProfile($id, array(
                        'slug' => $slug, 'display_name' => $name, 'description' => $this->text('description', 500),
                        'photo_url' => $this->url('photo_url'),
                        'instagram_url' => $this->url('instagram_url', array('instagram.com', 'www.instagram.com')),
                        'published' => (int) (bool) $this->input->post('published'),
                    ));
                } else {
                    $title = $this->text('title', 160);
                    $ids = array_values(array_unique(array_filter(array_map('intval', preg_split('/[\s,]+/', $this->text('product_ids', 400))))));
                    if (!$title || !$ids || count($ids) > 20 || count($model->products($ids, 'ru')) !== count($ids)) {
                        throw new InvalidArgumentException('Укажите название и выберите от 1 до 20 видимых товаров.');
                    }
                    $saved = $model->saveCollection($id, (int) $this->input->post('collection_id'), array(
                        'title' => $title, 'cover_url' => $this->url('cover_url'),
                        'video_url' => $this->url('video_url', array('instagram.com', 'www.instagram.com', 'tiktok.com', 'www.tiktok.com', 'vm.tiktok.com', 'youtube.com', 'www.youtube.com', 'youtu.be')),
                        'product_ids' => json_encode($ids),
                        'published' => (int) (bool) $this->input->post('published'),
                        'pinned' => (int) (bool) $this->input->post('pinned'),
                    ));
                }
                if ($saved) redirect($path);
                $error = 'Не удалось сохранить. Проверьте, свободен ли адрес и установлена ли миграция реферальных ссылок.';
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
            }
        }

        $this->data = array_merge($this->data, array(
            'creator' => $creator, 'profile' => $profile, 'profile_path' => $path, 'profile_csrf' => $csrf,
            'profile_error' => $error, 'collections' => $model->collections($id, false),
            'inner_view' => 'dashboard/creators/profile',
        ));
        $this->load->vars($this->data);
        $this->load->view($this->main_layout);
    }

    public function products($id = 0)
    {
        $this->profileCreator((int) $id);
        $query = mb_substr(trim((string) $this->input->get('q')), 0, 100);
        $rows = mb_strlen($query) < 2 ? array() : $this->db->select('id, SKU, titleRU AS title')
            ->from('products')->where('isShown', 1)->group_start()->like('titleRU', $query)
            ->or_like('titleRO', $query)->or_like('SKU', $query)->or_where('id', ctype_digit($query) ? (int) $query : 0)
            ->group_end()->limit(15)->get()->result_array();
        $this->output->set_content_type('application/json')->set_output(json_encode($rows, JSON_INVALID_UTF8_SUBSTITUTE));
    }

    public function preview($id = 0)
    {
        $this->profileCreator((int) $id);
        $profile = $this->creator_profiles_model->profile((int) $id);
        if (!$profile) show_404();
        $this->output->set_header('Cache-Control: private, no-store');
        $this->output->set_header('X-Robots-Tag: noindex');
        $this->output->set_header('X-Frame-Options: SAMEORIGIN');
        $collections = $this->creator_profiles_model->collections((int) $id, false);
        $ids = array();
        foreach ($collections as $collection) {
            foreach (json_decode($collection['product_ids'], true) ?: array() as $productId) $ids[(int) $productId] = (int) $productId;
        }
        $this->load->view('dashboard/creators/preview', array(
            'public_creator' => $profile,
            'public_collections' => $collections,
            'public_products' => $this->creator_profiles_model->products(array_values($ids), 'ru'),
            'lclang' => 'ru',
        ));
    }

    private function text(string $field, int $limit): string
    {
        $value = $this->input->post($field);
        return is_string($value) ? mb_substr(trim($value), 0, $limit) : '';
    }

    private function url(string $field, array $hosts = array()): string
    {
        $value = $this->text($field, 2048);
        if ($value === '') return '';
        $parts = parse_url($value);
        if (!filter_var($value, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass'])
            || ($hosts && !in_array(strtolower($parts['host'] ?? ''), $hosts, true))) {
            throw new InvalidArgumentException('Проверьте HTTPS-ссылку в поле ' . $field . '.');
        }
        return $value;
    }
}
