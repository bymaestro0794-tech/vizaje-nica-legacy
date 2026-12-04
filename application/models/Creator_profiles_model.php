<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Creator_profiles_model extends CI_Model
{
    public function available(): bool
    {
        return $this->db->table_exists('creator_public_profiles')
            && $this->db->table_exists('creator_profile_collections');
    }

    public function profile(int $clientId): array
    {
        return $this->db->get_where('creator_public_profiles', array('client_id' => $clientId))->row_array() ?: array();
    }

    public function publicProfile(string $slug): array
    {
        return $this->db->select('p.*')->from('creator_public_profiles p')
            ->join('clients c', 'c.id = p.client_id')
            ->where(array('p.slug' => $slug, 'p.published' => 1, 'c.active' => 1, 'c.is_creator' => 1))
            ->get()->row_array() ?: array();
    }

    public function collections(int $clientId, bool $publishedOnly): array
    {
        $this->db->where('client_id', $clientId);
        if ($publishedOnly) $this->db->where('published', 1);
        return $this->db->order_by('pinned', 'DESC')->order_by('id', 'DESC')
            ->get('creator_profile_collections')->result_array();
    }

    public function products(array $ids, string $locale): array
    {
        if (!$ids) return array();
        $lang = $locale === 'ru' ? 'RU' : 'RO';
        $rows = $this->db->select("p.id, p.title{$lang} AS title, p.uri{$lang} AS uri, p.price, p.discount_price,
            p.on_stock, c.uri{$lang} AS category_uri,
            (SELECT img FROM products_img WHERE product_id = p.id ORDER BY sorder ASC, id DESC LIMIT 1) AS img", false)
            ->from('products p')->join('categories c', 'c.id = p.category_id', 'left')
            ->where('p.isShown', 1)->where_in('p.id', $ids)->get()->result_array();
        return array_column($rows, null, 'id');
    }

    public function recordActivity(int $clientId, int $collectionId, string $activity, int $productId): bool
    {
        $key = array('client_id' => $clientId, 'id' => $collectionId, 'published' => 1);
        $collection = $this->db->get_where('creator_profile_collections', $key)->row_array();
        if (!$collection) return false;
        if ($activity === 'product' && !in_array($productId, json_decode($collection['product_ids'], true) ?: array(), true)) return false;
        $column = $activity === 'product' ? 'product_click_count' : 'open_count';
        return $this->db->set($column, "$column + 1", false)->where($key)->update('creator_profile_collections');
    }

    public function saveProfile(int $clientId, array $profile): bool
    {
        $this->load->model('legacy_creator_links_model');
        $this->db->trans_begin();
        // Also serializes the first save, when the profile row does not exist.
        $this->db->query('SELECT id FROM clients WHERE id = ? FOR UPDATE', array($clientId));
        $current = $this->profile($clientId);
        $profile['client_id'] = $clientId;
        $profile['slug'] = !empty($current['referral_link_id']) ? $current['slug'] : $profile['slug'];
        $profile['referral_link_id'] = $current['referral_link_id'] ?? null;

        $oldDebug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            $saved = $current
                ? $this->db->where('client_id', $clientId)->update('creator_public_profiles', $profile)
                : $this->db->insert('creator_public_profiles', $profile);
            if ($saved && $profile['published'] && !$profile['referral_link_id']) {
                $link = $this->legacy_creator_links_model->create(
                    $clientId, 'Публичный профиль', 'profile', 'ro',
                    rtrim((string) $this->config->item('base_url'), '/') . '/creators/' . $profile['slug']
                );
                $saved = $link && $this->db->where('client_id', $clientId)
                    ->update('creator_public_profiles', array('referral_link_id' => (int) $link['id']));
            }
            if (!$saved || !$this->db->trans_status()) {
                $this->db->trans_rollback();
                return false;
            }
            return $this->db->trans_commit();
        } finally {
            $this->db->db_debug = $oldDebug;
        }
    }

    public function saveCollection(int $clientId, int $id, array $collection): bool
    {
        $this->db->trans_begin();
        $this->db->query('SELECT client_id FROM creator_public_profiles WHERE client_id = ? FOR UPDATE', array($clientId));
        if (!$this->profile($clientId) || ($id && !$this->db->get_where('creator_profile_collections',
            array('id' => $id, 'client_id' => $clientId))->row_array())) {
            $this->db->trans_rollback();
            return false;
        }
        if ($collection['pinned'] && $collection['published']) {
            $this->db->where('client_id', $clientId)->update('creator_profile_collections', array('pinned' => 0));
        } else {
            $collection['pinned'] = 0;
        }
        $collection['client_id'] = $clientId;
        $saved = $id ? $this->db->where(array('id' => $id, 'client_id' => $clientId))->update('creator_profile_collections', $collection)
            : $this->db->insert('creator_profile_collections', $collection);
        if (!$saved || !$this->db->trans_status()) {
            $this->db->trans_rollback();
            return false;
        }
        return $this->db->trans_commit();
    }
}
