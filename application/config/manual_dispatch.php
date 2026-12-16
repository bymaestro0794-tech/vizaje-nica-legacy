<?php
defined('BASEPATH') or exit;
$dispatchEnvFiles = [];
if (defined('FCPATH')) {
    $documentRoot = rtrim(FCPATH, '/\\');
    foreach ([dirname($documentRoot), $documentRoot] as $directory) {
        $path = $directory . DIRECTORY_SEPARATOR . '.env';
        if (is_readable($path)) {
            $settings = @parse_ini_file($path, false, INI_SCANNER_RAW);
            if (is_array($settings)) $dispatchEnvFiles[] = $settings;
        }
    }
}
$readDispatchSetting = static function ($name) use ($dispatchEnvFiles) {
    $value = getenv($name);
    if ($value !== false) return $value;
    if (isset($_SERVER[$name]) && is_string($_SERVER[$name])) return $_SERVER[$name];
    foreach ($dispatchEnvFiles as $settings) {
        if (isset($settings[$name]) && is_string($settings[$name])) return $settings[$name];
    }
    return '';
};
$target = $readDispatchSetting('VN_DISPATCH_ENV');
$hosts = ['staging'=>'https://delivery-staging.vizaje-nica.com', 'production'=>'https://delivery-api.vizaje-nica.com'];
// Values are supplied to PHP and CLI through the server environment.
// Keep the two environments separate and never commit their secrets.
$variables = [
    'staging' => [
        'enabled'=>'VN_DISPATCH_STAGING_ENABLED', 'source'=>'VN_DISPATCH_STAGING_SOURCE',
        'api_key'=>'VN_DISPATCH_STAGING_API_KEY', 'hook_key'=>'VN_DISPATCH_STAGING_HOOK_KEY',
        'key_id'=>'VN_DISPATCH_STAGING_KEY_ID',
    ],
    'production' => [
        'enabled'=>'VN_DISPATCH_PRODUCTION_ENABLED', 'source'=>'VN_DISPATCH_PRODUCTION_SOURCE',
        'api_key'=>'VN_DISPATCH_PRODUCTION_API_KEY', 'hook_key'=>'VN_DISPATCH_PRODUCTION_HOOK_KEY',
        'key_id'=>'VN_DISPATCH_PRODUCTION_KEY_ID',
    ],
];
$config['origin'] = $hosts[$target] ?? '';
foreach (['source','api_key','hook_key','key_id'] as $key) {
    $name = $variables[$target][$key] ?? null;
    $config[$key] = $name === null ? '' : $readDispatchSetting($name);
}
$enabledName = $variables[$target]['enabled'] ?? null;
$config['enabled'] = $config['origin'] && $enabledName !== null && $readDispatchSetting($enabledName) === '1'
    && strlen($config['api_key']) >= 32 && strlen($config['hook_key']) >= 32
    && $config['api_key'] !== $config['hook_key'] && $config['key_id'] !== ''
    && preg_match('/^[A-Za-z0-9_.-]{1,64}$/D', $config['source']);
