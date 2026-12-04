<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Client_addresses_model extends CI_Model
{
    public function available()
    {
        return $this->db->table_exists('client_addresses');
    }

    public function forClient($clientId)
    {
        if ($clientId <= 0 || !$this->available()) return [];
        return $this->db->order_by('id', 'DESC')->get_where('client_addresses', ['client_id' => $clientId])->result_array();
    }

    public function add($clientId, array $address, $onlyIfEmpty = false)
    {
        $this->db->trans_begin();
        $client = $this->db->query('SELECT id FROM clients WHERE id = ? FOR UPDATE', [$clientId]);
        $ok = $client && $client->num_rows() === 1;
        if ($ok && (!$onlyIfEmpty || !$this->db->where('client_id', $clientId)->count_all_results('client_addresses'))) {
            $ok = $this->db->insert('client_addresses', $address + ['client_id' => $clientId]);
        }
        if (!$ok || !$this->db->trans_status()) {
            $this->db->trans_rollback();
            return false;
        }
        return $this->db->trans_commit();
    }

    public function remove($clientId, $addressId)
    {
        return $this->db->delete('client_addresses', ['id' => $addressId, 'client_id' => $clientId]);
    }

    public function afterCheckout($orderId, $clientId, $online, array $address)
    {
        if ($clientId <= 0 || !$this->available()) return;
        $limits = ['city' => 100, 'street' => 150, 'house' => 32, 'entrance' => 32, 'apartment' => 32, 'floor' => 32];
        foreach ($limits as $field => $limit) {
            $address[$field] = mb_substr(trim((string) ($address[$field] ?? '')), 0, $limit);
        }
        if ($address['city'] === '' || $address['street'] === '' || $address['house'] === '') return;
        if (!$online) {
            $this->add($clientId, $address, true);
            return;
        }
        if (!$this->db->table_exists('checkout_first_addresses')
            || $this->db->where('client_id', $clientId)->count_all_results('client_addresses')) return;
        $this->db->where('created_at <', date('Y-m-d H:i:s', time() - 86400 * 7))->delete('checkout_first_addresses');
        $payload = json_encode($address, JSON_INVALID_UTF8_SUBSTITUTE);
        if ($payload !== false) {
            $this->db->insert('checkout_first_addresses', [
                'order_id' => $orderId, 'client_id' => $clientId, 'address_json' => $payload,
            ]);
        }
    }

    public function confirmPaidOrder($order)
    {
        if (!$order || (int) $order->pay_success !== 1 || (int) $order->payment !== 2
            || !$this->available() || !$this->db->table_exists('checkout_first_addresses')) return;
        $pending = $this->db->get_where('checkout_first_addresses', ['order_id' => $order->id, 'client_id' => $order->client_id])->row();
        if (!$pending) return;
        $address = json_decode($pending->address_json, true);
        if (is_array($address) && $this->add((int) $order->client_id, $address, true)) {
            $this->db->delete('checkout_first_addresses', ['order_id' => $order->id]);
        }
    }
}
