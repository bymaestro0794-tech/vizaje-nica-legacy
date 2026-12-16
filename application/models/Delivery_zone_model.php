<?php
defined('BASEPATH') or exit;

class Delivery_zone_model extends CI_Model
{
    public function available()
    {
        return $this->db->table_exists('order_delivery_zones');
    }

    public function classifySafely($id)
    {
        $debug = $this->db->db_debug;
        try {
            $this->db->db_debug = false;
            $this->classifyOrder($id);
        } catch (Throwable $exception) {
            log_message('error', 'Delivery zone classification failed for order ID '.(int)$id);
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    private function fingerprint($order)
    {
        return hash('sha256', json_encode([
            $order->address ?? '', $order->city ?? '', $order->district ?? '',
            $order->latitude ?? null, $order->longitude ?? null
        ], JSON_UNESCAPED_UNICODE));
    }

    public function classifyOrder($id)
    {
        if (!$id || !$this->available()) return;
        $this->load->library('Chisinau_zones');
        $this->db->trans_begin();
        try {
        $order = $this->db->query('SELECT * FROM orders WHERE id=? FOR UPDATE', [$id])->row();
        if (!$order || !in_array((int)$order->delivery, [2,3], true)) {
            $this->db->trans_rollback();
            return;
        }
        $hash = $this->fingerprint($order);
        $existing = $this->db->query('SELECT * FROM order_delivery_zones WHERE order_id=? FOR UPDATE', [$id])->row();
        if ($existing && $existing->source === 'manual') {
            if ($existing->address_hash !== $hash) {
                $this->db->where('order_id', $id)->update('order_delivery_zones', ['needs_review'=>1]);
            }
        } elseif (!$existing || $existing->address_hash !== $hash || $existing->boundary_version !== $this->chisinau_zones->version) {
            $city = trim((string)($order->city ?? ''));
            $outside = $city !== '' && !preg_match('/^(?:chișinău|chisinau|кишин[её]в)$/iu', $city);
            $district = $order->district ?? '';
            // A stored district may describe the previous address. Require fresh
            // explicit information in the changed address before using it again.
            if ($existing && ($existing->address_hash !== $hash || $existing->source === 'unknown')) $district = '';
            // Legacy often stores the city and explicit sector in the address string.
            if ($district === '' && preg_match('/(?:^|[,;])\\s*(?:chișinău|chisinau|кишин[её]в)\\s*[,;]/iu', (string)$order->address)
                && preg_match('/(?:^|[,;])\\s*((?:sector(?:ul)?|sect\\.?|сектор|район)\\s*:?\\s*[^,;]+)(?:[,;]|$)/iu',
                    (string)$order->address, $match)) {
                $district = $match[1];
            }
            $latitude = $order->latitude ?? null;
            $longitude = $order->longitude ?? null;
            if ($existing && (($existing->address_hash !== $hash
                && (string)$existing->latitude === (string)$latitude && (string)$existing->longitude === (string)$longitude)
                || ($existing->address_hash === $hash && $existing->latitude === null && $existing->longitude === null))) {
                $latitude = $longitude = null;
            }
            $result = $outside ? ['sector'=>null,'source'=>'unknown','version'=>$this->chisinau_zones->version]
                : $this->chisinau_zones->classify($latitude, $longitude, $district);
            $values = [
                'sector'=>$result['sector'], 'neighborhood_id'=>null, 'source'=>$result['source'],
                'boundary_version'=>$result['version'], 'address_hash'=>$hash,
                'latitude'=>$latitude, 'longitude'=>$longitude,
                'needs_review'=>$result['sector'] === null ? 1 : 0, 'updated_by'=>null,
                'updated_at'=>date('Y-m-d H:i:s')
            ];
            if ($existing) $this->db->where('order_id', $id)->update('order_delivery_zones', $values);
            else $this->db->insert('order_delivery_zones', ['order_id'=>$id] + $values);
        }
        if ($this->db->trans_status() === false) $this->db->trans_rollback();
        else $this->db->trans_commit();
        } catch (Throwable $exception) {
            $this->db->trans_rollback();
            throw $exception;
        }
    }

    public function saveManual($id, $sector, $neighborhood, $admin, $expectedHash, $operator = 0)
    {
        $this->db->trans_begin();
        $order = $this->db->query('SELECT * FROM orders WHERE id=? FOR UPDATE', [$id])->row();
        if (!$order || !in_array((int)$order->delivery, [2,3], true) || $this->fingerprint($order) !== $expectedHash
            || ($operator && !empty($order->operator_admin_id) && (int)$order->operator_admin_id !== $operator)) {
            $this->db->trans_rollback();
            return false;
        }
        if ($neighborhood && (!$sector || !$this->db->where('id', $neighborhood)->where('sector', $sector)->get('delivery_neighborhoods')->row())) {
            $this->db->trans_rollback();
            return false;
        }
        if ($sector && !$this->db->where('code', $sector)->get('delivery_sectors')->row()) {
            $this->db->trans_rollback();
            return false;
        }
        $this->load->library('Chisinau_zones');
        $values = ['sector'=>$sector ?: null, 'neighborhood_id'=>$neighborhood ?: null, 'source'=>'manual',
            'boundary_version'=>$this->chisinau_zones->version, 'address_hash'=>$expectedHash,
            'needs_review'=>$sector ? 0 : 1, 'updated_by'=>$admin, 'updated_at'=>date('Y-m-d H:i:s')];
        $exists = $this->db->query('SELECT order_id FROM order_delivery_zones WHERE order_id=? FOR UPDATE', [$id])->row();
        if ($exists) $this->db->where('order_id', $id)->update('order_delivery_zones', $values);
        else $this->db->insert('order_delivery_zones', ['order_id'=>$id] + $values);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }
        return $this->db->trans_commit();
    }

    public function addressHash($order) { return $this->fingerprint($order); }
}
