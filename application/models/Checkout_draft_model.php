<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Checkout_draft_model extends CI_Model
{
    private const LIFETIME = 7200;
    private const TABLE = 'checkout_drafts';
    private const FIELDS = array(
        'name', 'surname', 'phone', 'email', 'city', 'address',
        'house', 'porch', 'apartament', 'floor', 'message', 'delivery', 'pay',
    );

    public function available(): bool
    {
        return $this->db->table_exists(self::TABLE);
    }

    public function context(int $clientId, bool $newIfExpired): array
    {
        $draft = $_SESSION['checkout_draft_context'] ?? array();
        if ($draft && (int) $draft['client_id'] !== $clientId) {
            $this->clear();
            $draft = array();
        }

        if ($newIfExpired && (!$draft || ($draft['expires_at'] && $draft['expires_at'] <= time()))) {
            $draft = array(
                'token' => bin2hex(random_bytes(32)),
                'client_id' => $clientId,
                'expires_at' => 0,
            );
            $_SESSION['checkout_draft_context'] = $draft;
        }

        return $draft;
    }

    public function read(array $draft): array
    {
        if (!$draft || $draft['expires_at'] <= time()) {
            return array();
        }

        $row = $this->db->where('draft_key', hash('sha256', $draft['token']))
            ->where('expires_at >', time())->get(self::TABLE)->row();
        return $row ? (json_decode($row->fields, true) ?: array()) : array();
    }

    public function save(array $draft, array $input): bool
    {
        $now = time();
        if (!$draft || ($draft['expires_at'] && $draft['expires_at'] <= $now)) {
            return false;
        }

        $fields = array();
        foreach (self::FIELDS as $name) {
            if (isset($input[$name]) && is_string($input[$name])) {
                $fields[$name] = mb_substr($input[$name], 0, $name === 'message' ? 2000 : 255, 'UTF-8');
            }
        }

        $expiresAt = $draft['expires_at'] ?: $now + self::LIFETIME;
        $saved = $this->db->query(
            'INSERT INTO checkout_drafts (draft_key, expires_at, fields) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE fields = IF(expires_at > ?, VALUES(fields), fields)',
            array(hash('sha256', $draft['token']), $expiresAt, json_encode($fields, JSON_INVALID_UTF8_SUBSTITUTE), $now)
        );
        if ($saved) {
            $_SESSION['checkout_draft_context']['expires_at'] = $expiresAt;
        }
        return (bool) $saved;
    }

    public function clear(): void
    {
        $draft = $_SESSION['checkout_draft_context'] ?? array();
        if ($draft && $this->available()) {
            $this->db->where('draft_key', hash('sha256', $draft['token']))->delete(self::TABLE);
        }
        unset($_SESSION['checkout_draft_context']);
    }

    public function purge(): void
    {
        $this->db->where('expires_at <=', time())->delete(self::TABLE);
    }
}
