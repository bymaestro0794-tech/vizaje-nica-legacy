<?php
defined('BASEPATH') or exit;
$target = getenv('VN_DISPATCH_ENV');
$hosts = ['staging'=>'https://delivery-staging.vizaje-nica.com', 'production'=>'https://delivery-api.vizaje-nica.com'];
$prefix = 'VN_DISPATCH_' . strtoupper((string)$target) . '_';
$config['origin'] = $hosts[$target] ?? '';
foreach (['source','api_key','hook_key','key_id'] as $key) {
    $config[$key] = (string)getenv($prefix . strtoupper($key));
}
$config['enabled'] = $config['origin'] && getenv($prefix.'ENABLED') === '1'
    && strlen($config['api_key']) >= 32 && strlen($config['hook_key']) >= 32
    && $config['api_key'] !== $config['hook_key'] && $config['key_id'] !== ''
    && preg_match('/^[A-Za-z0-9_.-]{1,64}$/D', $config['source']);
