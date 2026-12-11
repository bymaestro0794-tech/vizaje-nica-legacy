<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<a class="account-profile-form__back<?= !empty($desktopOnly) ? ' account-back--desktop' : '' ?>" href="<?= html_escape($backUrl) ?>">
    <svg viewBox="0 0 25 15" width="25" height="15" fill="none" aria-hidden="true">
        <path stroke="currentColor" d="M6 2 .5 7.5 6 13"/>
        <path fill="currentColor" d="M1 7h20v1H1z"/>
    </svg>
    <?= html_escape($backLabel ?? ($lclang === 'ro' ? 'Înapoi' : 'Назад')) ?>
</a>
