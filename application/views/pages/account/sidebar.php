<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
$activeAccountSection = $activeAccountSection ?? '';
$parts = array_filter([trim((string) ($client_info->name ?? '')), trim((string) ($client_info->surname ?? ''))]);
$avatarId = (int) ($client_info->avatar_id ?? 0);
$avatarImage = $avatarId >= 1 && $avatarId <= 5
    ? '/app/img/account/avatars/mascot-' . $avatarId . '.png'
    : '';
$initials = '';
foreach ($parts as $part) {
    $initials .= mb_strtoupper(mb_substr($part, 0, 1));
}
$items = [
    ['profile', $ro ? 'Profil' : 'Профиль', '?profile'],
    ['orders', $ro ? 'Comenzile mele' : 'Мои заказы', '?orders'],
    ['favorite', $ro ? 'Favorite' : 'Избранное', '?favorite'],
    ['bonus', $ro ? 'Program de bonusuri' : 'Бонусная программа', '?bonus'],
];
if ($isCreatorClient) {
    $items[] = ['creator', $ro ? 'Panoul creatorului' : 'Кабинет креатора', '?creator'];
}
?>
<aside class="account__sidebar account-section-sidebar">
    <a href="<?= html_escape($accountUri) ?>" class="account-section-sidebar__identity">
        <span class="account-section-sidebar__avatar" aria-hidden="true">
            <?php if ($avatarImage !== '') : ?>
                <img src="<?= html_escape($avatarImage) ?>" alt="" width="100" height="100">
            <?php else : ?>
                <?= html_escape($initials ?: 'VN') ?>
            <?php endif; ?>
        </span>
        <span><?= html_escape(implode(' ', $parts) ?: ($ro ? 'Contul meu' : 'Личный кабинет')) ?></span>
    </a>
    <nav aria-label="<?= $ro ? 'Navigare cont' : 'Разделы кабинета' ?>">
        <?php foreach ($items as [$key, $title, $href]) : ?>
            <a href="<?= html_escape($accountUri . $href) ?>"<?= (isset($_GET[$key]) || $activeAccountSection === $key) ? ' aria-current="page"' : '' ?>><?= html_escape($title) ?></a>
        <?php endforeach; ?>
        <div class="account-section-sidebar__secondary">
            <a href="<?= html_escape($accountUri) ?>?notifications"<?= isset($_GET['notifications']) ? ' aria-current="page"' : '' ?>><?= $ro ? 'Setări notificări' : 'Настройки уведомлений' ?></a>
            <a href="<?= html_escape($accountUri) ?>?addresses"<?= isset($_GET['addresses']) ? ' aria-current="page"' : '' ?>><?= $ro ? 'Adresele mele' : 'Мои адреса' ?></a>
            <a href="/<?= $lclang ?>/logout"><?= $ro ? 'Ieșire' : 'Выйти' ?></a>
        </div>
    </nav>
</aside>
