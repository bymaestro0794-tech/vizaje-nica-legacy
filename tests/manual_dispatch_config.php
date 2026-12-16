<?php
if (PHP_SAPI !== 'cli') exit(1);
define('BASEPATH', __DIR__);

// Exercise only process-local test values. Never print keys.
$names = ['VN_DISPATCH_ENV'];
foreach (['STAGING','PRODUCTION'] as $environment) {
    foreach (['ENABLED','SOURCE','API_KEY','HOOK_KEY','KEY_ID'] as $name) {
        $names[] = 'VN_DISPATCH_'.$environment.'_'.$name;
    }
}
foreach ($names as $name) putenv($name);
$read = function () {
    $config = [];
    require dirname(__DIR__).'/application/config/manual_dispatch.php';
    return $config;
};
$check = function ($condition) {
    if (!$condition) throw new RuntimeException('Dispatch configuration test failed');
};
$check(!$read()['enabled']);
foreach (['staging','production'] as $environment) {
    $prefix = 'VN_DISPATCH_'.strtoupper($environment).'_';
    putenv('VN_DISPATCH_ENV='.$environment);
    putenv($prefix.'SOURCE=legacy-test');
    putenv($prefix.'API_KEY='.bin2hex(random_bytes(32)));
    putenv($prefix.'HOOK_KEY='.bin2hex(random_bytes(32)));
    putenv($prefix.'KEY_ID=legacy-test-v1');
    putenv($prefix.'ENABLED=0');
    $check(!$read()['enabled']);
    putenv($prefix.'ENABLED=1');
    $check($read()['enabled'] === true);
    putenv($prefix.'HOOK_KEY='.(string)getenv($prefix.'API_KEY'));
    $check(!$read()['enabled']);
    putenv($prefix.'ENABLED=0');
}
putenv('VN_DISPATCH_ENV=invalid');
$check(!$read()['enabled']);
echo "Dispatch configuration OK\n";
