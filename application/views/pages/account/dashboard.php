<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
$nameParts = array_values(array_filter([
    trim((string) ($client_info->name ?? '')),
    trim((string) ($client_info->surname ?? '')),
]));
$name = implode(' ', $nameParts);
$avatarId = (int) ($client_info->avatar_id ?? 0);
$avatarImage = $avatarId >= 1 && $avatarId <= 5
    ? '/app/img/account/avatars/mascot-' . $avatarId . '.png'
    : '';
$initials = '';
foreach ($nameParts as $part) {
    $initials .= mb_strtoupper(mb_substr($part, 0, 1));
}
$items = [
    ['?profile', $ro ? 'Profilul meu' : 'Мой профиль', 'profile'],
    ['?orders', $ro ? 'Comenzile mele' : 'Мои заказы', 'orders'],
    ['?favorite', $ro ? 'Favorite' : 'Избранное', 'favorites'],
    ['?personal-data', $ro ? 'Datele mele personale' : 'Мои персональные данные', 'privacy'],
    ['?bonus', $ro ? 'Program de bonusuri' : 'Бонусная программа', 'bonus'],
];
if ($isCreatorClient) {
    $items[] = ['?creator', $ro ? 'Panoul creatorului' : 'Кабинет креатора', 'creator'];
}
$items[] = ['?notifications', $ro ? 'Setări notificări' : 'Настройки уведомлений', 'secondary'];
$items[] = ['?addresses', $ro ? 'Adresele mele' : 'Мои адреса', 'secondary'];
$items[] = ['/' . $lclang . '/logout', $ro ? 'Ieșire' : 'Выйти', 'secondary'];
?>
<section class="account-dashboard account-hub" aria-labelledby="account-hub-title">
    <div class="account-hub__identity">
        <div class="account-hub__avatar" aria-hidden="true">
            <?php if ($avatarImage !== '') : ?>
                <img src="<?= html_escape($avatarImage) ?>" alt="" width="150" height="150">
            <?php else : ?>
                <?= html_escape($initials ?: 'VN') ?>
            <?php endif; ?>
        </div>
        <div>
            <h1 id="account-hub-title"><?= html_escape($name ?: ($ro ? 'Profil' : 'Профиль')) ?></h1>
            <p><?= $ro ? 'Contul meu' : 'Личный кабинет' ?></p>
        </div>
        <div class="account-hub__actions">
            <a class="account-hub__edit" href="?profile" aria-label="<?= $ro ? 'Editează profilul' : 'Редактировать профиль' ?>">
                <img src="/app/img/account/pencil.svg" alt="" width="21" height="21">
            </a>
            <button class="account-hub__edit account-hub__avatar-trigger" type="button" data-account-avatar-open aria-haspopup="dialog" aria-controls="account-avatar-picker" aria-label="<?= $ro ? 'Alege avatarul' : 'Выбрать аватар' ?>">
                <svg viewBox="0 0 24 24" width="21" height="21" fill="none" aria-hidden="true">
                    <circle cx="9" cy="8" r="3.2" stroke="currentColor" stroke-width="1.6"/>
                    <path d="M3.5 19c.5-3.1 2.3-4.7 5.5-4.7s5 1.6 5.5 4.7M18 7v8m-4-4h8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                </svg>
            </button>
            <a class="account-hub__edit" href="?bonus" aria-label="<?= $ro ? 'Program de bonusuri' : 'Бонусная программа' ?>">
                <svg width="22" height="21" fill="none" viewBox="0 0 22 21" aria-hidden="true">
                    <g clip-path="url(#loyalty-rabbit-a)" stroke="currentColor" stroke-width="1.25">
                        <path d="M18.5 13.3c0 3.259-3.358 5.9-7.5 5.9-2.516 0-4.743-.974-6.103-2.47-.88-.966-1.397-2.15-1.397-3.43 0-1.16.426-2.242 1.161-3.155C5.991 8.495 8.333 7.4 11 7.4c4.142 0 7.5 2.642 7.5 5.9Z"/>
                        <path d="M17.162 9.844v-6.79a2.054 2.054 0 1 0-4.108 0V8"/>
                        <path d="M4.838 10V3.054a2.054 2.054 0 0 1 4.108 0V8"/>
                        <path stroke-linecap="square" d="m3.5 12.497-2.446-.59"/>
                        <path stroke-linecap="square" d="m18.5 12.497 2.446-.59"/>
                        <path stroke-linecap="square" d="m3.5 14.35-2.5.282"/>
                        <path stroke-linecap="square" d="m18.5 14.35 2.5.282"/>
                    </g>
                    <defs><clipPath id="loyalty-rabbit-a"><path fill="currentColor" d="M0 0h22v21H0z"/></clipPath></defs>
                </svg>
            </a>
        </div>
    </div>
    <nav class="account-hub__nav" aria-label="<?= $ro ? 'Navigare cont' : 'Разделы кабинета' ?>">
        <?php foreach ($items as [$url, $label, $kind]) : ?>
            <a class="account-hub__nav-link account-hub__nav-link--<?= $kind ?>" href="<?= html_escape($url) ?>">
                <span><?= html_escape($label) ?></span>
                <img src="/app/img/account/chevron.svg" alt="" width="16" height="16">
            </a>
        <?php endforeach; ?>
        <div class="account-hub__support">
            <?php if (!empty($telegram_support['enabled']) && !empty($telegram_support['url'])) : ?>
                <p><?= $ro ? 'Asistență' : 'Поддержка' ?></p>
                <a class="account-hub__nav-link" href="<?= html_escape($telegram_support['url']) ?>" target="_blank" rel="noopener">
                    <span><?= $ro ? 'Scrie serviciului de asistență' : 'Написать в поддержку' ?></span>
                    <img src="/app/img/account/chevron.svg" alt="" width="16" height="16">
                </a>
            <?php endif; ?>
            <a class="account-hub__nav-link" href="?personal-data">
                <span><?= $ro ? 'Datele mele personale' : 'Мои персональные данные' ?></span>
                <img src="/app/img/account/chevron.svg" alt="" width="16" height="16">
            </a>
        </div>
    </nav>
    <div class="account-hub__body">
        <a class="account-hub__bonus" href="?bonus">
            <span><?= $ro ? 'Bonusuri disponibile' : 'Доступно бонусов' ?><strong><?= html_escape((string) ($client_info->Bonus ?? 0)) ?></strong><?= $ro ? 'bonusuri' : 'бонусов' ?></span>
            <span><?= $ro ? 'Acumulare' : 'Начисление' ?><strong><?= html_escape((string) ($client_info->discount ?? $client_info->Discount ?? 0)) ?>%</strong><?= $ro ? 'pentru cumpărături' : 'за покупки' ?></span>
        </a>
        <?php if ($giftCertificateUri !== '') : ?>
            <a class="account-hub__gift" href="<?= html_escape($giftCertificateUri) ?>">
                <span><strong><?= $ro ? 'Certificate cadou' : 'Подарочные карты' ?></strong><small><?= $ro ? 'Un cadou pentru orice ocazie' : 'Сертификат для любого повода' ?></small></span>
                <img src="/app/img/account/next.svg" alt="" width="24" height="24">
            </a>
        <?php endif; ?>
        <div class="account-hub__favorites">
            <div class="account-hub__favorites-heading">
                <h2><a href="?favorite"><?= $ro ? 'Favorite' : 'Избранное' ?></a></h2>
                <a class="account-hub__favorites-count" href="?favorite"><?= (int) ($products_count ?? 0) ?> <?= $ro ? 'produse' : 'товаров' ?></a>
            </div>
            <?php if (!empty($recent_favorites)) : ?>
                <div class="account-hub__products">
                    <?php foreach ($recent_favorites as $product) : ?>
                        <div class="account-hub__product"><?php $this->load->view('layouts/pages/product_main', ['item' => $product, 'is_account_favorite_card' => true]); ?></div>
                    <?php endforeach; ?>
                </div>
                <a class="account-hub__favorites-all" href="?favorite"><?= $ro ? 'Vezi toate' : 'Посмотреть всё' ?></a>
            <?php else : ?>
                <p><?= $ro ? 'Nu ai produse favorite încă.' : 'В избранном пока нет товаров.' ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php $this->load->view('pages/account/avatar_picker', [
    'accountUri' => '/' . $lclang . '/' . $menu['all'][15]->uri,
    'accountAvatarId' => $avatarId,
]); ?>
