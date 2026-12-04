<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
$notifications = isset($_GET['notifications']);
$title = $notifications
    ? ($ro ? 'Setări notificări' : 'Настройки уведомлений')
    : ($ro ? 'Program de bonusuri' : 'Бонусная программа');
?>
<section class="account-preferences account-preferences--<?= $notifications ? 'notifications' : 'bonus' ?>">
    <h1><?= $title ?></h1>
    <p class="account-preferences__intro"><?= $notifications
        ? ($ro ? 'Alege notificările pe care vrei să le primești de la VIZAJE NICA.' : 'Выберите, какие уведомления вы хотите получать от VIZAJE NICA.')
        : ($ro ? 'Soldul bonusurilor și procentul actual de acumulare.' : 'Ваш бонусный баланс и текущий процент начисления.') ?></p>
    <?php if ($notifications) : ?>
        <?php if (!empty($account_notifications_saved)) : ?>
            <p role="status"><?= $ro ? 'Setările au fost salvate.' : 'Настройки сохранены.' ?></p>
        <?php endif; ?>
        <div class="account-preferences__options">
            <?php foreach ([
                'sms_subscribe' => [$ro ? 'Mesaje SMS' : 'СМС-рассылки', $ro ? 'Notificări și informații prin SMS' : 'Уведомления и информация по SMS'],
                'mail_subscribe' => [$ro ? 'Mesaje promoționale' : 'Рекламные рассылки об акциях', $ro ? 'Noutăți, reduceri și oferte speciale' : 'Новости, скидки и специальные предложения'],
            ] as $field => [$label, $description]) : ?>
                <?php $checked = !empty($client_info->{$field}); ?>
                <form method="post" class="account-preferences__option">
                    <input type="hidden" name="notifications_csrf" value="<?= html_escape($account_notifications_csrf) ?>">
                    <input type="hidden" name="notification" value="<?= $field ?>">
                    <input type="hidden" name="enabled" value="<?= $checked ? '0' : '1' ?>">
                    <div>
                        <h2 id="notification-<?= $field ?>"><?= $label ?></h2>
                        <p><?= $description ?></p>
                    </div>
                    <button type="submit" class="account-preferences__switch" role="switch" aria-checked="<?= $checked ? 'true' : 'false' ?>" aria-labelledby="notification-<?= $field ?>"><span></span></button>
                </form>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <div class="account-preferences__bonus-grid">
            <div class="account-preferences__bonus-card">
                <h2><?= $ro ? 'Bonusuri disponibile' : 'Доступно бонусов' ?></h2>
                <strong><?= html_escape((string) ($client_info->Bonus ?? 0)) ?></strong>
                <p><?= $ro ? 'bonusuri' : 'бонусов' ?></p>
            </div>
            <div class="account-preferences__bonus-card account-preferences__bonus-card--rate">
                <h2><?= $ro ? 'Procent de acumulare' : 'Процент начисления' ?></h2>
                <strong><?= html_escape((string) ($client_info->Discount ?? $client_info->discount ?? 0)) ?>%</strong>
                <p><?= $ro ? 'Bonusuri pentru cumpărături' : 'Бонусы за покупки' ?></p>
            </div>
        </div>
    <?php endif; ?>
</section>
