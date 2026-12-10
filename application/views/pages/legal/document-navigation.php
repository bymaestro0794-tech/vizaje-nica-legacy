<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="legal-document__mobile-bar">
    <a href="/<?= html_escape($lclang) ?>" aria-label="<?= $lclang === 'ro' ? 'Înapoi la pagina principală' : 'Назад на главную' ?>">
        <img src="/app/img/account/legal-back.svg" width="24" height="24" alt="">
    </a>
</div>
<nav class="legal-document__breadcrumbs legal-document__container" aria-label="<?= $lclang === 'ro' ? 'Navigare' : 'Навигация' ?>">
    <a href="/<?= html_escape($lclang) ?>"><?= html_escape($home_bc_title) ?></a>
    <span aria-hidden="true">/</span>
    <span aria-current="page"><?= $lclang === 'ro' ? 'Informații' : 'Информация' ?></span>
</nav>
