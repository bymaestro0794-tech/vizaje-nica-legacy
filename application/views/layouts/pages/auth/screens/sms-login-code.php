<?php
defined('BASEPATH') or exit('No direct script access allowed');
$smsLogin = true;
$codeAction = '/' . $lclang . '/sms_login_verify';
require __DIR__ . '/sms-code.php';
