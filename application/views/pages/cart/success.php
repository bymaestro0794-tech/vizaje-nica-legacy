<?php
    $deliveryPrice = !empty($order->delivery_price)
        ? (float) $order->delivery_price
        : 0;

    $bonusMinus = !empty($order->bonus_minus)
        ? (float) $order->bonus_minus
        : 0;

    $orderTotal = (float) $order->total + $deliveryPrice - $bonusMinus;
    $orderNumberPrefix = $lclang === 'ro' ? 'Nr. ' : '№ ';
    $orderNumber = $orderNumberPrefix . trim((string) ($order->order_id ?? $order->id ?? 0));
    $catalogUri = $menu['all'][3]->uri ?? ($lclang === 'ro' ? 'catalog' : 'katalog');
    $ordersUri = $menu['all'][16]->uri ?? ($lclang === 'ro' ? 'comenzile-mele' : 'zakazyi');
    $catalogUrl = '/' . $lclang . '/' . trim((string) $catalogUri, '/');
    $isAuthenticated = !empty($client_info->id);
    $ordersUrl = '/' . $lclang . '/' . trim((string) $ordersUri, '/');
    $primaryActionUrl = $isAuthenticated ? $ordersUrl : $catalogUrl;
    $secondaryActionUrl = $isAuthenticated ? $catalogUrl : '/' . $lclang;
?>

<main class="page order-success-page__main">
    <section class="order-success" aria-labelledby="order-success-title">
        <a
            class="order-success__close"
            href="/<?= html_escape($lclang) ?>"
            aria-label="<?= $lclang === 'ro' ? 'Închide și mergi la pagina principală' : 'Закрыть и перейти на главную' ?>"
        >
            <svg viewBox="0 0 20 20" focusable="false" aria-hidden="true">
                <path d="m2 2 16 16"></path>
                <path d="M2 18 18 2"></path>
            </svg>
        </a>

        <div class="order-success__layout">
            <span class="order-success__icon" aria-hidden="true">
                <svg viewBox="0 0 80 80" focusable="false">
                    <circle cx="40" cy="40" r="40" fill="#e2f3e8"></circle>
                    <path d="m24 40.5 10.5 10.5L57 28.5" fill="none" stroke="#286844" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </span>

            <h1 class="order-success__title" id="order-success-title">
                <?= $lclang === 'ro' ? 'Comanda a fost plasată' : 'Заказ оформлен' ?>
            </h1>

            <p class="order-success__description">
                <?= $lclang === 'ro'
                    ? 'Vă mulțumim pentru cumpărătură! Am primit comanda și vă vom trimite o confirmare.'
                    : 'Спасибо за покупку! Мы приняли ваш заказ и отправим подтверждение.' ?>
            </p>

            <section class="order-success__summary" id="order-summary" aria-label="<?= $lclang === 'ro' ? 'Detalii comandă' : 'Детали заказа' ?>">
                <div class="order-success__number-block">
                    <span class="order-success__label">
                        <?= $lclang === 'ro' ? 'Numărul comenzii' : 'Номер заказа' ?>
                    </span>
                    <span class="order-success__number"><?= html_escape($orderNumber) ?></span>
                </div>

                <div class="order-success__total">
                    <span class="order-success__label">
                        <?= $lclang === 'ro' ? 'Total' : 'Итого' ?>
                    </span>
                    <span class="order-success__total-value">
                        <?= mdl_format($orderTotal) ?> <?= MDL ?>
                    </span>
                </div>
            </section>

            <?php if (!empty($order->box_raffle_ticket)) : ?>
                <section class="order-success__raffle" aria-label="<?= $lclang === 'ro' ? 'Bilet la tombolă' : 'Билет на розыгрыш' ?>">
                    <img src="/app/img/raffle/holiday-ticket-front.png" width="84" height="37" alt="">
                    <div>
                        <p class="order-success__raffle-title"><?= $lclang === 'ro' ? 'Bilet la tombolă' : 'Билет на розыгрыш' ?></p>
                        <p class="order-success__raffle-note"><?= $lclang === 'ro'
                            ? 'Participarea se confirmă după închiderea comenzii.'
                            : 'Участие подтвердится после закрытия заказа.' ?></p>
                    </div>
                    <?php if (!empty($raffle_ticket_display_number)) : ?>
                        <strong class="order-success__raffle-number">№ <?= html_escape($raffle_ticket_display_number) ?></strong>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <div class="order-success__actions">
                <a href="<?= html_escape($primaryActionUrl) ?>" class="order-success__button">
                    <?= $isAuthenticated
                        ? ($lclang === 'ro' ? 'VEZI COMANDA' : 'ПОСМОТРЕТЬ ЗАКАЗ')
                        : ($lclang === 'ro' ? 'CONTINUAȚI CUMPĂRĂTURILE' : 'ПРОДОЛЖИТЬ ПОКУПКИ') ?>
                </a>

                <a href="<?= html_escape($secondaryActionUrl) ?>" class="order-success__home">
                    <?= $isAuthenticated
                        ? ($lclang === 'ro' ? 'Continuați cumpărăturile' : 'Продолжить покупки')
                        : ($lclang === 'ro' ? 'Înapoi la pagina principală' : 'Вернуться на главную') ?>
                </a>
            </div>
        </div>
    </section>
</main>

<?php if (
    !empty($ga4_purchase)
    && !empty($ga4_purchase['transaction_id'])
    && !empty($ga4_purchase['items'])
) : ?>
    <script type="application/json" id="purchase-ga4-data"><?= json_encode(
        $ga4_purchase,
        JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
    ) ?></script>
<?php endif; ?>

<script>
	try {
		localStorage.removeItem('vizaje_checkout_draft_v2')
	} catch (error) {
		console.warn('[Checkout draft clear]', error)
	}
</script>
