<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Creator_profile extends FrontEndController
{
    public function activity($slug = '')
    {
        if ($this->input->method() !== 'post') show_404();
        $expected = $_SESSION['creator_profile_activity_token'] ?? '';
        $token = $this->input->post('token');
        if (!is_string($token) || $expected === '' || !hash_equals($expected, $token)) show_error('Invalid request.', 403);
        $this->load->model('creator_profiles_model');
        if (!$this->creator_profiles_model->available()) show_404();
        $profile = $this->creator_profiles_model->publicProfile((string) $slug);
        if (!$profile) show_404();
        $activity = $this->input->post('activity');
        $collection = (int) $this->input->post('collection');
        $product = $activity === 'product' ? (int) $this->input->post('product') : 0;
        if (!in_array($activity, array('open', 'product'), true) || $collection <= 0) show_error('Invalid activity.', 422);
        $seen = $_SESSION['creator_profile_activity_seen'] ?? array();
        $key = $collection . ':' . $activity . ':' . $product;
        if (empty($seen[$key]) && count($seen) < 300
            && (int) ($_SESSION['user_id'] ?? 0) !== (int) $profile['client_id']
            && $this->creator_profiles_model->recordActivity((int) $profile['client_id'], $collection, $activity, $product)) {
            $seen[$key] = true;
            $_SESSION['creator_profile_activity_seen'] = $seen;
        }
        $this->output->set_status_header(204);
    }

    public function show($slug = '')
    {
        $this->load->model(array('creator_profiles_model', 'legacy_creator_links_model', 'legacy_creator_attribution_model'));
        if (!$this->creator_profiles_model->available()) show_404();
        $profile = $this->creator_profiles_model->publicProfile((string) $slug);
        if (!$profile) show_404();

        $this->output->set_header('Cache-Control: private, no-store');
        if ($this->input->method() === 'get' && (int) ($_SESSION['user_id'] ?? 0) !== (int) $profile['client_id']
            && !empty($profile['referral_link_id']) && $this->legacy_creator_attribution_model->isAvailable()
            && $this->legacy_creator_links_model->registerProfileVisit((int) $profile['referral_link_id'], (int) $profile['client_id'])) {
            $this->legacy_creator_attribution_model->issueForLink((int) $profile['referral_link_id']);
        }

        $collections = $this->creator_profiles_model->collections((int) $profile['client_id'], true);
        $ids = array();
        foreach ($collections as $collection) {
            foreach (json_decode($collection['product_ids'], true) ?: array() as $id) $ids[(int) $id] = (int) $id;
        }
        $this->data['page_title'] = $profile['display_name'];
        $this->data['page_name'] = $profile['display_name'];
        $this->data['public_creator'] = $profile;
        $this->data['public_collections'] = $collections;
        $this->data['public_products'] = $this->creator_profiles_model->products(array_values($ids), $this->lclang);
        $this->data['catalog_path'] = ($this->lclang === 'ru' ? '/ru/' : '/') . $this->data['menu']['all'][3]->uri;
        $_SESSION['creator_profile_activity_token'] = $_SESSION['creator_profile_activity_token'] ?? bin2hex(random_bytes(32));
        $this->data['creator_profile_activity_token'] = $_SESSION['creator_profile_activity_token'];
        $this->data['lang_urls'] = array('ro' => 'creators/' . $profile['slug'], 'ru' => 'creators/' . $profile['slug']);
        $this->data['inner_view'] = 'pages/creator_program/profile';
        $this->_render();
    }
}
