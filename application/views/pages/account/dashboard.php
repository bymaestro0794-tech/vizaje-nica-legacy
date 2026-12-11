<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
$nameParts = array_values(array_filter([
    trim((string) ($client_info->name ?? '')),
    trim((string) ($client_info->surname ?? '')),
]));
$name = implode(' ', $nameParts);
$avatarId = (int) ($client_info->avatar_id ?? 1);
$avatarId = $avatarId >= 1 && $avatarId <= 5 ? $avatarId : 1;
$avatarImageFiles = [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5];
$avatarImage = '/app/img/account/avatars/mascot-' . $avatarImageFiles[$avatarId] . '.png';
$items = [
    ['?profile', $ro ? 'Setările profilului' : 'Настройки профиля', 'profile'],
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
            <img src="<?= html_escape($avatarImage) ?>" alt="" width="150" height="150">
        </div>
        <div>
            <h1 id="account-hub-title"><?= html_escape($name ?: ($ro ? 'Profil' : 'Профиль')) ?></h1>
            <p><?= $ro ? 'Contul meu' : 'Личный кабинет' ?></p>
        </div>
        <div class="account-hub__actions">
            <a class="account-hub__edit" href="?profile" aria-label="<?= $ro ? 'Editează profilul' : 'Редактировать профиль' ?>">
                <img src="/app/img/account/pencil.svg" alt="" width="21" height="21">
            </a>
            <button class="account-hub__edit" type="button" data-account-avatar-open aria-haspopup="dialog" aria-controls="account-avatar-picker" aria-label="<?= $ro ? 'Alege avatarul' : 'Выбрать аватар' ?>">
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
            </button>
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
        <?php if (empty($client_info->workapp_customer_code)) : ?>
            <section class="account-hub__loyalty-link" aria-labelledby="account-loyalty-link-title">
                <div>
                    <h2 id="account-loyalty-link-title"><?= $ro ? 'Card de fidelitate' : 'Карта лояльности' ?></h2>
                    <p><?= !empty($client_info->phone_verified_at)
                        ? ($ro ? 'Numărul este confirmat. Conectați cardul găsit în 1C.' : 'Номер подтверждён. Подключите карту, найденную в 1С.')
                        : ($ro ? 'Confirmați telefonul pentru a conecta cardul și a vedea bonusurile.' : 'Подтвердите телефон, чтобы привязать карту и видеть бонусы.') ?></p>
                </div>
                <button type="button" data-auth-link-card data-phone="<?= html_escape((string) ($client_info->phone ?? '')) ?>">
                    <?= $ro ? 'Conectează cardul' : 'Связать карту' ?>
                </button>
            </section>
        <?php endif; ?>
        <a class="account-hub__bonus" href="?bonus">
            <span><?= $ro ? 'Bonusuri disponibile' : 'Доступно бонусов' ?><strong><?= html_escape((string) ($client_info->Bonus ?? 0)) ?></strong><?= $ro ? 'bonusuri' : 'бонусов' ?></span>
            <span><?= $ro ? 'Acumulare' : 'Начисление' ?><strong><?= html_escape((string) ($client_info->discount ?? $client_info->Discount ?? 0)) ?>%</strong><?= $ro ? 'pentru cumpărături' : 'за покупки' ?></span>
        </a>
        <?php if (!empty($latest_ticket_order)) : ?>
            <section class="account-order-ticket account-hub__ticket" aria-label="<?= $ro ? 'Bilet la tombolă' : 'Билет на розыгрыш' ?>">
                <img src="/app/img/raffle/holiday-ticket-front.png" alt="" loading="lazy">
                <div>
                    <strong><?= $ro ? 'Bilet la tombolă' : 'Билет на розыгрыш' ?></strong>
                    <?php if (!empty($latest_ticket_number)) : ?>
                        <span>№ <?= html_escape($latest_ticket_number) ?></span>
                    <?php endif; ?>
                </div>
                <button type="button" class="account-hub__ticket-view" data-cart-ticket-preview aria-haspopup="dialog">
                    <?= $ro ? 'Vezi biletul' : 'Посмотреть' ?>
                </button>
                <?php $this->load->view('layouts/pages/cart/ticket-preview', [
                    'ticketToken' => $latest_ticket_order->box_raffle_ticket,
                    'ticketDisplayNumber' => $latest_ticket_number ?? '',
                ]); ?>
            </section>
        <?php endif; ?>
        <?php if (!empty($saved_ticket_rewards)) : ?>
            <section class="account-hub__gift account-hub__saved-promos" aria-labelledby="account-saved-promos-title">
                <div>
                    <h2 id="account-saved-promos-title"><?= $ro ? 'Coduri promoționale salvate' : 'Сохранённые промокоды' ?></h2>
                    <?php foreach ($saved_ticket_rewards as $savedReward) : ?>
                        <div class="account-hub__promo-row">
                            <p><b><?= html_escape($savedReward->promo_code) ?></b> · −15%</p>
                            <button type="button" class="account-hub__promo-copy"
                                data-copy-promo="<?= html_escape($savedReward->promo_code) ?>"
                                data-copied="<?= $ro ? 'Copiat' : 'Скопировано' ?>"
                                data-copy-error="<?= $ro ? 'Copiază manual' : 'Скопируйте вручную' ?>">
                                <?= $ro ? 'Copiază codul' : 'Скопировать код' ?>
                            </button>
                        </div>
                    <?php endforeach; ?>
                    <small><?= $ro ? 'Valabil în perioada 1–31 ianuarie 2027.' : 'Действует с 1 по 31 января 2027.' ?></small>
                </div>
            </section>
        <?php endif; ?>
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
<?php if (!empty($saved_ticket_rewards)) : ?>
    <script>
        document.querySelectorAll('[data-copy-promo]').forEach(button => {
            const label = button.textContent.trim()
            let timer
            button.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(button.dataset.copyPromo)
                    button.textContent = button.dataset.copied
                } catch {
                    button.textContent = button.dataset.copyError
                }
                clearTimeout(timer)
                timer = setTimeout(() => { button.textContent = label }, 2000)
            })
        })
    </script>
<?php endif; ?>
<?php $this->load->view('pages/account/avatar_picker', [
    'accountUri' => '/' . $lclang . '/' . $menu['all'][15]->uri,
    'accountAvatarId' => $avatarId,
]); ?>
