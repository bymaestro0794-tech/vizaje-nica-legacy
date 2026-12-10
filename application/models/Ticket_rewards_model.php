<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Ticket_rewards_model extends CI_Model
{
    public function saveForClient($clientId, $promo)
    {
        if (!$this->db->table_exists('client_ticket_rewards')) {
            return false;
        }

        $table = $this->db->protect_identifiers('client_ticket_rewards', true);
        return (bool) $this->db->query(
            "INSERT INTO {$table} (client_id, promo_id, promo_code) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE promo_code = VALUES(promo_code)",
            array($clientId, (int) $promo->id, strtoupper((string) $promo->code))
        );
    }

    public function getJanuaryPromo()
    {
        $this->load->model('promocodes_model');
        $promo = $this->promocodes_model->findByCode('WISH15');
        $now = (new DateTimeImmutable('now', new DateTimeZone('Europe/Chisinau')))->format('Y-m-d H:i:s');
        if (empty($promo) || (string) $promo->status !== 'active'
            || (string) $promo->type !== 'percentage' || (float) $promo->value !== 15.0
            || !empty($promo->requires_login) || !empty($promo->first_order_only)
            || (string) $promo->starts_at !== '2027-01-01 00:00:00'
            || !in_array((string) $promo->ends_at, array('2027-01-31 23:59:59', '2027-02-01 00:00:00'), true)
            || $now >= '2027-02-01 00:00:00'
        ) {
            return null;
        }
        return $promo;
    }

    public function listForClient($clientId)
    {
        if (!$this->db->table_exists('client_ticket_rewards')) {
            return array();
        }

        return $this->db->select('promo_code')
            ->where('client_id', $clientId)
            ->order_by('created_at', 'DESC')
            ->get('client_ticket_rewards')
            ->result();
    }
}
