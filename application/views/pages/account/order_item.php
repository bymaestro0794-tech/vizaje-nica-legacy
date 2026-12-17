<?php
defined('BASEPATH') or exit('No direct script access allowed');
$orderDetailRo = $lclang === 'ro';
$accountUri = '/' . $lclang . '/' . $menu['all'][15]->uri;
$ordersUri = '/' . $lclang . '/' . $menu['all'][16]->uri;
$isCreatorClient = !empty($client_info->is_creator);
$rawOrderStatus = strtolower(trim((string) ($order->status ?? 'new')));
$currentOrderStage = array(
    'new' => 0,
    'progress' => 1,
    'assembled' => 2,
    'courier' => 3,
    'delivered' => 4,
    'finished' => 4,
    'canceled' => -1,
)[$rawOrderStatus] ?? 0;
$orderStatusTitle = array(
    'new' => $orderDetailRo ? 'Comanda așteaptă confirmarea' : 'Заказ ожидает подтверждения',
    'progress' => $orderDetailRo ? 'Comanda este în procesare' : 'Заказ в обработке',
    'assembled' => $orderDetailRo ? 'Comanda a fost pregătită' : 'Заказ собран',
    'courier' => $orderDetailRo ? 'Comanda este în drum' : 'Заказ в пути',
    'delivered' => $orderDetailRo ? 'Comanda a fost livrată' : 'Заказ доставлен',
    'finished' => $orderDetailRo ? 'Comanda a fost livrată' : 'Заказ доставлен',
    'canceled' => $orderDetailRo ? 'Comanda a fost anulată' : 'Заказ отменён',
)[$rawOrderStatus] ?? ($orderDetailRo ? 'Comanda a fost înregistrată' : 'Заказ принят');
$orderStatusDescription = $rawOrderStatus === 'courier'
    ? ($orderDetailRo ? 'Curierul a preluat comanda și se îndreaptă spre tine.' : 'Курьер забрал заказ и направляется к вам.')
    : ($rawOrderStatus === 'delivered' || $rawOrderStatus === 'finished'
        ? ($orderDetailRo ? 'Comanda a fost livrată.' : 'Заказ доставлен.')
        : ($rawOrderStatus === 'canceled'
            ? ($orderDetailRo ? 'Comanda a fost anulată.' : 'Заказ отменён.')
            : ($orderDetailRo ? 'Îți vom actualiza starea comenzii aici.' : 'Статус заказа будет обновляться здесь.')));
$orderTimelineLabels = $orderDetailRo
    ? array('Așteaptă confirmarea', 'În procesare', 'Pregătit', 'În drum', 'Livrat')
    : array('Ожидает подтверждения', 'В обработке', 'Собран', 'В пути', 'Доставлен');
$courierStages = ['PICKED_UP' => 2, 'IN_TRANSIT' => 3, 'DELIVERED' => 4];
$courierStage = $order->courier_stage ?? '';
if (isset($courierStages[$courierStage])) {
    $orderTimelineLabels = $orderDetailRo
        ? ['Așteaptă confirmarea', 'În procesare', 'Curierul a preluat comanda', 'Curierul este în drum', 'Livrată clientului']
        : ['Ожидает подтверждения', 'В обработке', 'Курьер забрал заказ', 'Курьер выехал', 'Доставлен покупателю'];
    $currentOrderStage = $courierStages[$courierStage];
    $orderStatusTitle = $orderTimelineLabels[$currentOrderStage];
    if ($courierStage === 'PICKED_UP') {
        $orderStatusDescription = $orderDetailRo ? 'Comanda a fost predată curierului.' : 'Заказ передан курьеру.';
    } elseif ($courierStage === 'IN_TRANSIT') {
        $orderStatusDescription = $orderDetailRo ? 'Curierul se îndreaptă spre adresa ta.' : 'Курьер направляется по вашему адресу.';
    } else {
        $orderStatusDescription = $orderDetailRo ? 'Comanda a fost livrată.' : 'Заказ доставлен.';
    }
}
$deliveryType = (int) ($order->delivery ?? 0);
$deliveryTitle = $deliveryType === 1
    ? ($orderDetailRo ? 'Ridicare din magazin' : 'Самовывоз')
    : ($deliveryType === 3
        ? ($orderDetailRo ? 'Livrare expres' : 'Экспресс-доставка')
        : ($orderDetailRo ? 'Livrare prin curier' : 'Курьерская доставка'));
$paymentType = (int) ($order->payment ?? 0);
$paymentTitle = array(
    0 => $orderDetailRo ? 'Plata la primire' : 'Оплата при получении',
    1 => $orderDetailRo ? 'Plata la primire' : 'Оплата при получении',
    2 => $orderDetailRo ? 'Plată online cu cardul' : 'Оплата картой онлайн',
    3 => $orderDetailRo ? 'Plata cu cardul la curier' : 'Оплата картой курьеру',
)[$paymentType] ?? ($orderDetailRo ? 'Plata la primire' : 'Оплата при получении');
$orderItemsCount = 0;
foreach (($order->products ?? array()) as $orderLine) {
    $orderItemsCount += (int) ($orderLine->qty ?? 0);
}
$orderItemsLabel = $orderDetailRo ? $orderItemsCount . ' produse' : $orderItemsCount . ' товара';
if (!$orderDetailRo) {
    $lastTwoDigits = $orderItemsCount % 100;
    $lastDigit = $orderItemsCount % 10;
    if ($lastTwoDigits >= 11 && $lastTwoDigits <= 14) {
        $orderItemsLabel = $orderItemsCount . ' товаров';
    } elseif ($lastDigit === 1) {
        $orderItemsLabel = $orderItemsCount . ' товар';
    } elseif ($lastDigit >= 2 && $lastDigit <= 4) {
        $orderItemsLabel = $orderItemsCount . ' товара';
    } else {
        $orderItemsLabel = $orderItemsCount . ' товаров';
    }
}
$orderProductsTotal = (float) ($order->total ?? 0);
$orderDeliveryPrice = (float) ($order->delivery_price ?? 0);
$orderBonusMinus = (float) ($order->bonus_minus ?? 0);
$orderGrandTotal = $orderProductsTotal + $orderDeliveryPrice - $orderBonusMinus;
$storedOrderAddress = trim((string) ($order->address ?? ''));
$orderAddress = $storedOrderAddress !== ''
    ? $storedOrderAddress
    : ($orderDetailRo ? 'Adresa va fi confirmată telefonic.' : 'Адресу уточним при подтверждении заказа.');
$orderDateTimestamp = strtotime((string) ($order->added ?? ''));
$orderMonths = $orderDetailRo
    ? array('ianuarie', 'februarie', 'martie', 'aprilie', 'mai', 'iunie', 'iulie', 'august', 'septembrie', 'octombrie', 'noiembrie', 'decembrie')
    : array('января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря');
$orderDateLabel = $orderDateTimestamp
    ? date('d', $orderDateTimestamp) . ' ' . $orderMonths[(int) date('n', $orderDateTimestamp) - 1] . ' ' . date('Y', $orderDateTimestamp)
    : '';
?>
<main class="page page--account-area page--account-order-details">
    <section class="account account-order-details-page">
        <div class="account-profile-mobile-bar" aria-hidden="true"><?= $orderDetailRo ? 'Comandă' : 'Заказ' ?></div>
        <div class="account__container _container">
            <div class="account-mobile-heading">
                <a class="account-mobile-heading__back" href="<?= html_escape($ordersUri) ?>" aria-label="<?= $orderDetailRo ? 'Înapoi la comenzi' : 'Назад к заказам' ?>">
                    <img src="/app/img/account/privacy-back.svg" width="20" height="20" alt="">
                    <span><?= $orderDetailRo ? 'Comenzile mele' : 'Мои заказы' ?></span>
                </a>
            </div>
            <div class="account__content">
                <?php $this->load->view('pages/account/sidebar', array(
                    'accountUri' => $accountUri,
                    'isCreatorClient' => $isCreatorClient,
                    'activeAccountSection' => 'orders',
                )); ?>
                <div class="account__main main-account">
                    <article class="account-order-detail">
                        <?php $this->load->view('pages/account/back_button', [
                            'backUrl' => $ordersUri,
                            'backLabel' => $orderDetailRo ? 'Comenzile mele' : 'Мои заказы',
                            'desktopOnly' => true,
                        ]); ?>
                        <header class="account-order-detail__header">
                            <h1><?= $orderDetailRo ? 'Comanda' : 'Заказ' ?> № <?= html_escape((string) $order->order_id) ?></h1>
                            <p><?= $orderDetailRo ? 'Plasată' : 'Оформлен' ?> <?= html_escape($orderDateLabel) ?></p>
                        </header>

                        <section class="account-order-tracking" aria-label="<?= $orderDetailRo ? 'Starea comenzii' : 'Статус заказа' ?>">
                            <div class="account-order-tracking__heading">
                                <h2><?= html_escape($orderStatusTitle) ?></h2>
                                <p><?= html_escape($orderStatusDescription) ?></p>
                            </div>
                            <?php if ($currentOrderStage >= 0) : ?>
                                <ol class="account-order-tracking__steps">
                                    <?php foreach ($orderTimelineLabels as $stageIndex => $stageLabel) :
                                        $stageState = $stageIndex < $currentOrderStage ? 'is-complete' : ($stageIndex === $currentOrderStage ? 'is-current' : '');
                                        ?>
                                        <li class="account-order-tracking__step <?= html_escape($stageState) ?>">
                                            <span class="account-order-tracking__dot" aria-hidden="true"></span>
                                            <span><?= html_escape($stageLabel) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </section>

                        <section class="account-order-detail__products">
                            <h2><?= $orderDetailRo ? 'Produse în comandă' : 'Товары в заказе' ?></h2>
                            <?php if (!empty($order->box_raffle_ticket)) : ?>
                                <div class="account-order-ticket" id="order-raffle-ticket">
                                    <img src="/app/img/raffle/holiday-ticket-front.png" alt="" loading="lazy">
                                    <div>
                                        <strong><?= $orderDetailRo ? 'Bilet la tombolă' : 'Билет на розыгрыш' ?></strong>
                                        <?php if (!empty($orderTicketNumber)) : ?>
                                            <span>№ <?= html_escape($orderTicketNumber) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="account-order-ticket__price">0 MDL</span>
                                </div>
                            <?php endif; ?>
                            <div class="account-order-detail__product-list">
                                <?php foreach (($order->products ?? array()) as $orderLine) :
                                    $lineQty = (int) ($orderLine->qty ?? 0);
                                    $lineTotal = !empty($orderLine->total)
                                        ? (float) $orderLine->total
                                        : $lineQty * (float) ($orderLine->price ?? 0);
                                    $lineImage = '';
                                    if (!empty($orderLine->product->variable->img->img)) {
                                        $lineImage = $orderLine->product->variable->img->img;
                                    } elseif (!empty($orderLine->product->img->img)) {
                                        $lineImage = $orderLine->product->img->img;
                                    }
                                    $lineImageSrc = newthumbs($lineImage, 'products');
                                    $lineProductUrl = !empty($orderLine->product->cat_uri) && !empty($orderLine->product->uri)
                                        ? '/' . $lclang . '/' . $menu['all'][3]->uri . '/' . $orderLine->product->cat_uri . '/' . $orderLine->product->uri
                                        : '#';
                                    ?>
                                    <article class="account-order-detail__product">
                                        <a class="account-order-detail__product-image" href="<?= html_escape($lineProductUrl) ?>">
                                            <picture>
                                                <source srcset="<?= html_escape($lineImageSrc) ?>" type="image/webp">
                                                <img src="<?= html_escape($lineImageSrc) ?>" alt="<?= html_escape($orderLine->product->title ?? '') ?>" loading="lazy">
                                            </picture>
                                        </a>
                                        <div class="account-order-detail__product-info">
                                            <p class="account-order-detail__brand"><?= html_escape($orderLine->product->brand_title ?? '') ?></p>
                                            <a class="account-order-detail__product-name" href="<?= html_escape($lineProductUrl) ?>"><?= html_escape($orderLine->product->title ?? '') ?></a>
                                            <span class="account-order-detail__quantity"><?= $lineQty ?> <?= $orderDetailRo ? 'buc.' : 'шт.' ?></span>
                                        </div>
                                        <strong class="account-order-detail__line-total"><?= mdl_format($lineTotal) ?> <?= MDL ?></strong>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="account-order-detail__bottom">
                            <div class="account-order-detail__information">
                                <h2><?= $orderDetailRo ? 'Livrare și plată' : 'Доставка и оплата' ?></h2>
                                <div class="account-order-detail__information-grid">
                                    <div class="account-order-detail__information-card">
                                        <span><?= $orderDetailRo ? 'Livrare' : 'Доставка' ?></span>
                                        <strong><?= html_escape($deliveryTitle) ?></strong>
                                        <?php if ($deliveryType !== 1) : ?><p><?= nl2br(html_escape($orderAddress)) ?></p><?php endif; ?>
                                    </div>
                                    <div class="account-order-detail__information-card">
                                        <span><?= $orderDetailRo ? 'Plată' : 'Оплата' ?></span>
                                        <strong><?= html_escape($paymentTitle) ?></strong>
                                        <?php if ($paymentType === 2 && isset($order->pay_success) && (int) $order->pay_success === 0) : ?>
                                            <p><?= $orderDetailRo ? 'Plata încă nu a fost confirmată.' : 'Оплата пока не подтверждена.' ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <aside class="account-order-detail__summary">
                                <div class="account-order-detail__summary-row">
                                    <span><?= html_escape($orderItemsLabel) ?></span>
                                    <strong><?= mdl_format($orderProductsTotal) ?> <?= MDL ?></strong>
                                </div>
                                <?php if ($orderDeliveryPrice > 0) : ?>
                                    <div class="account-order-detail__summary-row">
                                        <span><?= $orderDetailRo ? 'Livrare' : 'Доставка' ?></span>
                                        <strong><?= mdl_format($orderDeliveryPrice) ?> <?= MDL ?></strong>
                                    </div>
                                <?php endif; ?>
                                <?php if ($orderBonusMinus > 0) : ?>
                                    <div class="account-order-detail__summary-row">
                                        <span><?= $orderDetailRo ? 'Bonusuri utilizate' : 'Списано бонусами' ?></span>
                                        <strong>−<?= mdl_format($orderBonusMinus) ?> <?= MDL ?></strong>
                                    </div>
                                <?php endif; ?>
                                <div class="account-order-detail__summary-total">
                                    <span><?= $orderDetailRo ? 'Total' : 'Итого' ?></span>
                                    <strong><?= mdl_format($orderGrandTotal) ?> <?= MDL ?></strong>
                                </div>
                            </aside>
                        </section>
                    </article>
                    <?php $this->load->view('partials/telegram-support', array('class' => 'vn-telegram-support--account vn-telegram-support--account-orders')); ?>
                </div>
            </div>
        </div>
    </section>
</main>
