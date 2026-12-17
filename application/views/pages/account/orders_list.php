<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ordersListRo = ($lclang ?? 'ru') === 'ro';
$ordersListLabels = array(
    'all' => $ordersListRo ? 'Toate comenzile' : 'Все заказы',
    'progress' => $ordersListRo ? 'În procesare' : 'В обработке',
    'courier' => $ordersListRo ? 'În tranzit' : 'В пути',
    'delivered' => $ordersListRo ? 'Livrate' : 'Доставлены',
);
$ordersListEmpty = $ordersListRo ? 'Nu aveți comenzi încă.' : 'У вас пока нет заказов.';
$ordersListDelivery = array(
    1 => $ordersListRo ? 'Ridicare din magazin' : 'Самовывоз',
    2 => $ordersListRo ? 'Livrare prin curier' : 'Курьерская доставка',
    3 => $ordersListRo ? 'Livrare expres' : 'Экспресс-доставка',
);
$ordersListMonths = $ordersListRo
    ? array('ianuarie', 'februarie', 'martie', 'aprilie', 'mai', 'iunie', 'iulie', 'august', 'septembrie', 'octombrie', 'noiembrie', 'decembrie')
    : array('января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря');
?>
<div class="main-account__orders orders-main-account" data-account-orders>
    <h1 class="orders-main-account__title"><?= html_escape($menu['all'][16]->title) ?></h1>
    <p class="account-orders-intro"><?= $ordersListRo ? 'Istoricul cumpărăturilor, starea comenzilor și informații despre livrare.' : 'История покупок, актуальные статусы и информация о доставке.' ?></p>

    <div class="account-orders-filters" role="group" aria-label="<?= $ordersListRo ? 'Filtrează comenzile' : 'Фильтр заказов' ?>">
        <?php foreach ($ordersListLabels as $filterKey => $filterLabel) : ?>
            <button type="button" data-order-filter="<?= html_escape($filterKey) ?>" aria-pressed="<?= $filterKey === 'all' ? 'true' : 'false' ?>">
                <span class="account-orders-filter__desktop"><?= html_escape($filterLabel) ?></span>
                <span class="account-orders-filter__mobile"><?= $filterKey === 'all' ? ($ordersListRo ? 'Toate' : 'Все') : html_escape($filterLabel) ?></span>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="orders-main-account__list">
        <?php if (!empty($orders)) : ?>
            <?php foreach ($orders as $order) :
                $rawStatus = strtolower(trim((string) ($order->status ?? 'new')));
                $filterStatus = array(
                    'new' => 'progress',
                    'progress' => 'progress',
                    'courier' => 'courier',
                    'delivered' => 'delivered',
                    'finished' => 'delivered',
                )[$rawStatus] ?? 'other';
                $statusLabels = array(
                    'new' => $ordersListRo ? 'În așteptare' : 'Ожидает',
                    'progress' => $ordersListRo ? 'În procesare' : 'В обработке',
                    'courier' => $ordersListRo ? 'În tranzit' : 'В пути',
                    'delivered' => $ordersListRo ? 'Livrată' : 'Доставлен',
                    'finished' => $ordersListRo ? 'Livrată' : 'Доставлен',
                    'canceled' => $ordersListRo ? 'Anulată' : 'Отменён',
                );
                $orderStatusLabel = $statusLabels[$rawStatus] ?? ($ordersListRo ? 'Actualizare în curs' : 'Статус обновляется');
                $courierStage = $order->courier_stage ?? '';
                if ($courierStage === 'PICKED_UP') {
                    $orderStatusLabel = $ordersListRo ? 'Curierul a preluat comanda' : 'Курьер забрал заказ';
                    $filterStatus = 'courier';
                } elseif ($courierStage === 'IN_TRANSIT') {
                    $orderStatusLabel = $ordersListRo ? 'Curierul este în drum' : 'Курьер выехал';
                    $filterStatus = 'courier';
                } elseif ($courierStage === 'DELIVERED') {
                    $orderStatusLabel = $ordersListRo ? 'Livrată clientului' : 'Доставлен покупателю';
                    $filterStatus = 'delivered';
                }
                $orderDateTimestamp = strtotime((string) $order->added);
                $orderDateLabel = $orderDateTimestamp
                    ? date('d', $orderDateTimestamp) . ' ' . $ordersListMonths[(int) date('n', $orderDateTimestamp) - 1] . ' ' . date('Y', $orderDateTimestamp)
                    : '';
                $orderUrl = '/' . $lclang . '/' . $menu['all'][16]->uri . '/' . rawurlencode((string) $order->order_id);
                $orderTotal = (float) ($order->total ?? 0)
                    + (float) ($order->delivery_price ?? 0)
                    - (float) ($order->bonus_minus ?? 0);
                $itemCount = 0;
                foreach (($order->products ?? array()) as $orderProduct) {
                    $itemCount += (int) (client_uses_wholesale_prices() && isset($orderProduct->qtyWH)
                        ? $orderProduct->qtyWH
                        : ($orderProduct->qty ?? 0));
                }
                if ($ordersListRo) {
                    $itemCountLabel = $itemCount . ' ' . ($itemCount === 1 ? 'produs' : 'produse');
                } else {
                    $lastTwoDigits = $itemCount % 100;
                    $lastDigit = $itemCount % 10;
                    $itemNoun = ($lastTwoDigits >= 11 && $lastTwoDigits <= 14)
                        ? 'товаров'
                        : ($lastDigit === 1 ? 'товар' : ($lastDigit >= 2 && $lastDigit <= 4 ? 'товара' : 'товаров'));
                    $itemCountLabel = $itemCount . ' ' . $itemNoun;
                }
                $deliveryType = (int) ($order->delivery ?? 0);
                $deliveryLabel = $ordersListDelivery[$deliveryType] ?? ($ordersListRo ? 'Livrare' : 'Доставка');
                $deliveryLocation = '';
                if ($deliveryType === 1) {
                    $deliveryLocation = trim((string) ($order->store_title ?? ''));
                } else {
                    $storedAddress = trim((string) ($order->address ?? ''));
                    if (strpos($storedAddress, ',') !== false) {
                        $deliveryLocation = trim(explode(',', $storedAddress, 2)[0]);
                    }
                }
                if ($deliveryLocation !== '') {
                    $deliveryLabel .= ' · ' . $deliveryLocation;
                }
                ?>
                <article class="orders-main-account__item" data-order-status="<?= html_escape($filterStatus) ?>">
                    <a class="orders-main-account__card-link" href="<?= html_escape($orderUrl) ?>" aria-label="<?= html_escape(($ordersListRo ? 'Deschide comanda' : 'Открыть заказ') . ' № ' . $order->order_id) ?>"></a>
                    <span class="account-order-number"><?= $ordersListRo ? 'Comanda' : 'Заказ' ?> № <?= html_escape((string) $order->order_id) ?></span>
                    <span class="account-order-date"><?= html_escape($orderDateLabel) ?></span>
                    <span class="account-order-status"><?= html_escape($orderStatusLabel) ?></span>

                    <div class="orders-main-account__products products-orders-main-account" aria-label="<?= $ordersListRo ? 'Produse comandate' : 'Товары в заказе' ?>">
                        <div class="products-orders-main-account__list">
                            <?php foreach (($order->products ?? array()) as $orderProduct) :
                                $orderItemQty = (int) (client_uses_wholesale_prices() && isset($orderProduct->qtyWH)
                                    ? $orderProduct->qtyWH
                                    : ($orderProduct->qty ?? 0));
                                $imagePath = '';
                                if (!empty($orderProduct->product->variable->img->img)) {
                                    $imagePath = $orderProduct->product->variable->img->img;
                                } elseif (!empty($orderProduct->product->img->img)) {
                                    $imagePath = $orderProduct->product->img->img;
                                }
                                $imageSrc = newthumbs($imagePath, 'products');
                                ?>
                                <span class="products-orders-main-account__item" aria-hidden="true">
                                    <picture class="products-orders-main-account__image">
                                        <source srcset="<?= html_escape($imageSrc) ?>" type="image/webp">
                                        <img src="<?= html_escape($imageSrc) ?>" alt="<?= html_escape($orderProduct->product->title ?? '') ?>" loading="lazy">
                                    </picture>
                                    <?php if ($orderItemQty > 1) : ?><span class="products-orders-main-account__counts"><?= $orderItemQty ?></span><?php endif; ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <span class="account-order-delivery"><?= html_escape($deliveryLabel) ?></span>
                    <div class="account-order-total">
                        <strong><?= mdl_format($orderTotal) ?> <?= MDL ?></strong>
                        <span class="account-order-quantity"><?= html_escape($itemCountLabel) ?></span>
                    </div>
                    <div class="orders-main-account__other">
                        <a href="<?= html_escape($orderUrl) ?>" class="orders-main-account__more">
                            <span><?= $ordersListRo ? 'Detalii despre comandă' : 'Подробнее о заказе' ?></span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h15M13 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <p class="account-orders-empty" data-orders-empty<?= !empty($orders) ? ' hidden' : '' ?>><?= html_escape($ordersListEmpty) ?></p>
</div>
<?php $this->load->view('partials/telegram-support', array('class' => 'vn-telegram-support--account vn-telegram-support--account-orders')); ?>
