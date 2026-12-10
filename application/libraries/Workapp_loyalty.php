<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Reads the loyalty snapshot from WORKAPP/1C using the mobile backend's
 * customer lookup, then resolves current tier and balance by customer Code.
 */
class Workapp_loyalty
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('clients_model');
    }

    /**
     * Refreshes only values returned by WORKAPP. On an upstream failure the
     * existing local snapshot is kept so the storefront can continue working.
     */
    public function syncClient($clientId, $phone)
    {
        $clientId = (int) $clientId;
        if ($clientId <= 0) {
            return array('success' => false, 'updated' => false);
        }

        if (!$this->CI->db->field_exists('phone_verified_at', 'clients')) {
            return array('success' => false, 'updated' => false, 'verification_required' => true);
        }
        $client = $this->CI->db
            ->select('phone_verified_at')
            ->where('id', $clientId)
            ->get('clients')
            ->row();
        if (!$client || empty($client->phone_verified_at)) {
            return array('success' => false, 'updated' => false, 'verification_required' => true);
        }

        $customer = false;
        foreach ($this->phoneCandidates($phone) as $candidate) {
            $candidateCustomer = $this->getJson('GetCustomerByPhone', $candidate);
            if (is_array($candidateCustomer) && !empty($candidateCustomer['Code'])) {
                $customer = $candidateCustomer;
                break;
            }
        }

        if (!is_array($customer) || empty($customer['Code'])) {
            return array('success' => false, 'updated' => false);
        }

        $updates = array();
        $code = preg_replace('/\s+/', '', trim((string) $customer['Code']));
        if ($this->CI->db->field_exists('workapp_customer_code', 'clients')) {
            $updates['workapp_customer_code'] = $code;
        }

        /*
         * GetCustomerPercentAndLimits is the live tier lookup. It includes
         * purchases made in retail, unlike a possibly stale profile value.
         */
        $percentData = $this->getJson('GetCustomerPercentAndLimits', $code);
        if (
            is_array($percentData)
            && array_key_exists('Discount', $percentData)
            && is_numeric($percentData['Discount'])
        ) {
            $updates['Discount'] = (float) $percentData['Discount'];
        }

        $bonusData = $this->getJson('GetBonusAccum', $code);
        if (is_array($bonusData) && array_key_exists('Bonus', $bonusData) && is_numeric($bonusData['Bonus'])) {
            $updates['Bonus'] = (float) $bonusData['Bonus'];
        }

        if (empty($updates)) {
            return array('success' => false, 'updated' => false);
        }

        if (!$this->CI->clients_model->update($updates, $clientId)) {
            return array('success' => false, 'updated' => false);
        }

        return array(
            'success' => true,
            'updated' => true,
            'fields' => array_keys($updates),
            'customer_code' => $code,
        );
    }

    public function syncClientIfDue($clientId, $phone, $interval = 600)
    {
        $clientId = (int) $clientId;
        if ($clientId <= 0 || empty($phone) || session_status() !== PHP_SESSION_ACTIVE) {
            return array('success' => false, 'updated' => false, 'skipped' => true);
        }

        if (!$this->isClientSyncDue($clientId, $interval)) {
            return array('success' => false, 'updated' => false, 'skipped' => true);
        }

        $this->markSyncAttempt($clientId);
        return $this->syncClient($clientId, $phone);
    }

    public function isClientSyncDue($clientId, $interval = 600)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        $clientId = (int) $clientId;
        $lastClientId = (int) ($_SESSION['workapp_loyalty_sync_client_id'] ?? 0);
        $lastAttempt = (int) ($_SESSION['workapp_loyalty_sync_attempt_at'] ?? 0);

        return $clientId > 0
            && ($lastClientId !== $clientId || $lastAttempt < (time() - max(0, (int) $interval)));
    }

    public function markSyncAttempt($clientId)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION['workapp_loyalty_sync_attempt_at'] = time();
        $_SESSION['workapp_loyalty_sync_client_id'] = (int) $clientId;
    }

    private function phoneCandidates($phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return array();
        }

        $candidates = array($digits);
        if (substr($digits, 0, 3) === '373') {
            $candidates[] = '0' . substr($digits, 3);
        } elseif (substr($digits, 0, 1) === '0') {
            $candidates[] = '373' . substr($digits, 1);
        }

        return array_values(array_unique($candidates));
    }

    private function getJson($method, $identifier)
    {
        $baseUrl = getenv('WORKAPP_API_URL');
        if (($baseUrl === false || trim((string) $baseUrl) === '') && isset($_SERVER['WORKAPP_API_URL'])) {
            $baseUrl = $_SERVER['WORKAPP_API_URL'];
        }
        if ($baseUrl === false || trim((string) $baseUrl) === '') {
            $baseUrl = 'http://api.vizaje-nica.com:90/Vizaje-Nica/hs/WORKAPP/';
        }

        $url = rtrim((string) $baseUrl, '/')
            . '/' . rawurlencode((string) $method)
            . '/' . rawurlencode((string) $identifier);

        $curl = curl_init();
        if ($curl === false) {
            return false;
        }

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => array('Accept: application/json'),
            CURLOPT_CUSTOMREQUEST => 'GET',
        ));

        $body = curl_exec($curl);
        $curlError = curl_errno($curl);
        $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($body === false || $curlError !== 0 || $httpStatus < 200 || $httpStatus >= 300) {
            log_message(
                'error',
                'WORKAPP loyalty request failed: method=' . $method
                . ' http_status=' . $httpStatus
                . ' curl_errno=' . $curlError
            );
            return false;
        }

        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : false;
    }
}
