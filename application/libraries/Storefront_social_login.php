<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Storefront_social_login
{
    private $settings;
    private $lastDiagnostic = 'not_started';
    private $lastRequestDiagnostic = '';

    public function lastDiagnostic()
    {
        return $this->lastDiagnostic;
    }

    private function identityFailure($reason, $detail = '')
    {
        $reason = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $reason);
        $detail = preg_replace('/[^a-zA-Z0-9_=:.-]/', '', substr((string) $detail, 0, 160));
        $this->lastDiagnostic = $reason . ($detail !== '' ? ':' . $detail : '');
        return null;
    }

    public function __construct()
    {
        $path = getenv('VIZAJE_SOCIAL_LOGIN_CONFIG') ?: '';
        if ($path === '') {
            $documentRoot = rtrim(FCPATH, '/\\');
            $candidates = [
                dirname($documentRoot) . DIRECTORY_SEPARATOR . '.env.social-login',
                $documentRoot . DIRECTORY_SEPARATOR . '.env.social-login',
            ];
            foreach ($candidates as $candidate) {
                if (is_readable($candidate)) {
                    $path = $candidate;
                    break;
                }
            }
        }
        $this->settings = $path !== '' && is_readable($path)
            ? (parse_ini_file($path, false, INI_SCANNER_RAW) ?: [])
            : [];
    }

    public function enabled($provider = 'google')
    {
        if (!in_array($provider, ['google', 'telegram'], true)) return false;
        $prefix = strtoupper($provider);
        $redirectUri = $this->settings[$prefix . '_REDIRECT_URI'] ?? '';
        $redirectScheme = strtolower((string) parse_url($redirectUri, PHP_URL_SCHEME));
        $redirectHost = strtolower((string) parse_url($redirectUri, PHP_URL_HOST));
        $secureRedirect = $redirectScheme === 'https'
            || ($redirectScheme === 'http' && $redirectHost === 'localhost');
        return function_exists('curl_init') && function_exists('openssl_verify')
            && !empty($this->settings[$prefix . '_CLIENT_ID'])
            && !empty($this->settings[$prefix . '_CLIENT_SECRET'])
            && filter_var($redirectUri, FILTER_VALIDATE_URL)
            && $secureRedirect;
    }

    public function authorizationUrl(array $flow)
    {
        $telegram = $flow['provider'] === 'telegram';
        $prefix = strtoupper($flow['provider']);
        $endpoint = $telegram ? 'https://oauth.telegram.org/auth' : 'https://accounts.google.com/o/oauth2/v2/auth';
        $params = [
            'client_id' => $this->settings[$prefix . '_CLIENT_ID'],
            'redirect_uri' => $this->settings[$prefix . '_REDIRECT_URI'],
            'response_type' => 'code',
            'scope' => $telegram ? 'openid profile phone' : 'openid email profile',
            'state' => $flow['state'],
            'nonce' => $flow['nonce'],
            'code_challenge' => $this->encode(hash('sha256', $flow['verifier'], true)),
            'code_challenge_method' => 'S256',
        ];
        if (!$telegram) $params['prompt'] = 'select_account';
        return $endpoint . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function identity($code, array $flow)
    {
        $this->lastDiagnostic = 'identity_started';
        $provider = $flow['provider'];
        $telegram = $provider === 'telegram';
        $prefix = strtoupper($provider);
        $clientId = $this->settings[$prefix . '_CLIENT_ID'];
        $secret = $this->settings[$prefix . '_CLIENT_SECRET'];
        $post = [
            'code' => $code,
            'code_verifier' => $flow['verifier'],
            'client_id' => $clientId,
            'redirect_uri' => $this->settings[$prefix . '_REDIRECT_URI'],
            'grant_type' => 'authorization_code',
        ];
        if (!$telegram) $post['client_secret'] = $secret;
        $tokens = $this->request(
            $telegram ? 'https://oauth.telegram.org/token' : 'https://oauth2.googleapis.com/token',
            $post,
            $telegram ? $clientId . ':' . $secret : null
        );
        $idToken = $tokens['id_token'] ?? '';
        if (!is_string($idToken) || $idToken === '') {
            return $this->identityFailure('id_token_missing', $this->lastRequestDiagnostic);
        }
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) return $this->identityFailure('id_token_malformed');
        $header = json_decode($this->decode($parts[0]), true);
        $claims = json_decode($this->decode($parts[1]), true);
        if (!is_array($header)) return $this->identityFailure('jwt_header_invalid');
        if (($header['alg'] ?? '') !== 'RS256') return $this->identityFailure('signing_algorithm_unsupported');
        if (!is_string($header['kid'] ?? null) || $header['kid'] === '') return $this->identityFailure('signing_key_id_missing');
        if (!is_array($claims)) return $this->identityFailure('jwt_claims_invalid');
        $certificate = $this->verificationKey($provider, $header['kid']);
        if (!is_string($certificate)) {
            return $this->identityFailure('signing_key_not_found', $this->lastRequestDiagnostic);
        }
        $signatureResult = openssl_verify(
            $parts[0] . '.' . $parts[1],
            $this->decode($parts[2]),
            $certificate,
            OPENSSL_ALGO_SHA256
        );
        if ($signatureResult !== 1) {
            return $this->identityFailure('signature_invalid', 'openssl_result=' . (int) $signatureResult);
        }
        $issuers = $telegram ? ['https://oauth.telegram.org'] : ['https://accounts.google.com', 'accounts.google.com'];
        if (!in_array($claims['iss'] ?? '', $issuers, true)) return $this->identityFailure('issuer_mismatch');
        if (($claims['aud'] ?? '') !== $clientId) return $this->identityFailure('audience_mismatch');
        if (isset($claims['azp']) && $claims['azp'] !== $clientId) return $this->identityFailure('authorized_party_mismatch');
        if (($claims['exp'] ?? 0) <= time()) return $this->identityFailure('token_expired_or_expiration_missing');
        if (($claims['iat'] ?? PHP_INT_MAX) > time() + 60) return $this->identityFailure('issued_at_in_future');
        if ((!$telegram || isset($claims['nonce'])) && ($claims['nonce'] ?? '') !== $flow['nonce']) {
            return $this->identityFailure('nonce_mismatch');
        }
        if (!preg_match('/^[!-~]{1,255}$/D', (string) ($claims['sub'] ?? ''))) {
            return $this->identityFailure('subject_invalid');
        }
        $this->lastDiagnostic = 'verified';
        return [
            'provider' => $provider,
            'subject' => $claims['sub'],
            'email' => ($claims['email_verified'] ?? false) === true ? (string) ($claims['email'] ?? '') : '',
            'name' => (string) ($claims['given_name'] ?? ''),
            'surname' => (string) ($claims['family_name'] ?? ''),
            'phone' => $telegram && ($claims['phone_number_verified'] ?? false) === true
                ? (string) ($claims['phone_number'] ?? '') : '',
        ];
    }

    private function verificationKey($provider, $keyId)
    {
        if ($provider === 'google') {
            $certificates = $this->request('https://www.googleapis.com/oauth2/v1/certs');
            return $certificates[$keyId] ?? null;
        }
        $jwks = $this->request('https://oauth.telegram.org/.well-known/jwks.json');
        foreach ($jwks['keys'] ?? [] as $key) {
            if (($key['kid'] ?? '') !== $keyId || ($key['kty'] ?? '') !== 'RSA'
                || ($key['alg'] ?? 'RS256') !== 'RS256' || ($key['use'] ?? 'sig') !== 'sig') continue;
            $modulus = $this->decode((string) ($key['n'] ?? ''));
            $exponent = $this->decode((string) ($key['e'] ?? ''));
            if (strlen($modulus) < 256 || $exponent === '') return null;
            $rsa = $this->der(0x30, $this->derUnsignedInteger($modulus) . $this->derUnsignedInteger($exponent));
            $spki = $this->der(0x30, hex2bin('300d06092a864886f70d0101010500') . $this->der(0x03, "\x00" . $rsa));
            return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
        }
        return null;
    }

    private function derUnsignedInteger($bytes)
    {
        $bytes = ltrim($bytes, "\x00");
        if ($bytes === '' || ord($bytes[0]) >= 128) $bytes = "\x00" . $bytes;
        return $this->der(0x02, $bytes);
    }

    private function der($tag, $bytes)
    {
        $length = strlen($bytes);
        $encoded = $length < 128 ? chr($length) : ltrim(pack('N', $length), "\x00");
        if ($length >= 128) $encoded = chr(0x80 | strlen($encoded)) . $encoded;
        return chr($tag) . $encoded . $bytes;
    }

    private function request($url, array $post = [], $credentials = null)
    {
        $this->lastRequestDiagnostic = 'request_failed';
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        if ($post) curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($post));
        if ($credentials !== null) curl_setopt($handle, CURLOPT_USERPWD, $credentials);
        $body = curl_exec($handle);
        $curlErrorNumber = curl_errno($handle);
        $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if ($body === false) {
            $this->lastRequestDiagnostic = 'transport_error_curl_errno=' . (int) $curlErrorNumber;
            return [];
        }
        if ($status !== 200) {
            $errorCode = '';
            $errorPayload = json_decode((string) $body, true);
            if (is_array($errorPayload) && is_string($errorPayload['error'] ?? null)) {
                $errorCode = preg_replace('/[^a-zA-Z0-9_.-]/', '', substr($errorPayload['error'], 0, 64));
            }
            $this->lastRequestDiagnostic = 'http_status=' . (int) $status
                . ($errorCode !== '' ? ':provider_error=' . $errorCode : '');
            return [];
        }

        $payload = json_decode((string) $body, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($payload)) {
            $this->lastRequestDiagnostic = 'response_json_invalid';
            return [];
        }
        if (!$payload) {
            $this->lastRequestDiagnostic = 'response_empty';
            return [];
        }

        $this->lastRequestDiagnostic = 'request_ok';
        return $payload;
    }

    private function encode($value)
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function decode($value)
    {
        return base64_decode(strtr($value, '-_', '+/'), true) ?: '';
    }
}
