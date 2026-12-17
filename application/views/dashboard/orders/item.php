<!-- BEGIN PAGE HEADER-->
<?php
$orderProductDiscountTotal = 0.0;
$orderLinePromoDiscountTotal = 0.0;
foreach ((array) $products as $discountProduct) {
    $orderProductDiscountTotal += max(0, (float) ($discountProduct->product_discount ?? 0));
    $orderLinePromoDiscountTotal += max(0, (float) ($discountProduct->promo_discount ?? 0));
}
$orderPromoDiscountTotal = max(
    max(0, (float) ($item->promo_discount ?? 0)),
    $orderLinePromoDiscountTotal
);
$orderMatryoshkaPercent = max(0, (float) ($item->matryoshka_percent ?? 0));
?>
<!-- BEGIN PAGE BAR -->
<div class="page-bar">
    <ul class="page-breadcrumb">
        <li>
            <i class="fa fa-home"></i>
            <a href="<?= ($admin_role ?? 'admin') === 'operator' ? '/cp/orders/' : '/' . ADM_CONTROLLER . '/menu/' ?>">Home</a>
            <i class="fa fa-circle"></i>
        </li>
        <li>
            <a href="<?= $parent_url ?>"><?= $parent_title ?></a>
            <i class="fa fa-circle"></i>
        </li>
        <li>
            <span><?= $title ?></span>
        </li>
    </ul>
</div>
<!-- END PAGE BAR -->
<!-- END PAGE HEADER-->

<!-- BEGIN PAGE TITLE-->
<h1 class="page-title"><?= $title ?></h1>
<!-- END PAGE TITLE-->

<?php // Отображаем сообщения пользователю ?>
<?php if (isset($_SESSION['success'])) : ?>
    <div class="alert alert-block alert-success fade in">
        <button type="button" class="close" data-dismiss="alert"></button>
        <?= $_SESSION['success']; ?>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>
<?php if (isset($_SESSION['error'])) : ?>
    <div class="alert alert-block alert-danger fade in">
        <button type="button" class="close" data-dismiss="alert"></button>
        <?php foreach ($_SESSION['error'] as $error) : ?>
            <?= $error ?>
            <br/>
        <?php endforeach; ?>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<?php if (!empty($is_assigned_to_other_operator)): ?>
    <div class="alert alert-warning" style="margin:15px;">
        Этот заказ уже взял оператор <strong><?= html_escape((string) $item->operator_login) ?></strong>.
        Вы можете просмотреть заказ, но изменять его может только назначенный оператор или администратор.
    </div>
<?php endif; ?>

<div class="row">
    <div class="portlet light">
        <div class="portlet-body">
            <div class="panel-body">
                <div class="tab-content">
                    <div class="tab-pane fade active in" id="tab_1_1">
                        <form method="post" enctype="multipart/form-data">
                            <div class="panel-body">
                                <div class="tab-content">
                                    <div class="col-md-6 col-sm-12">
                                        <div class="portlet yellow-crusta box">
                                            <div class="portlet-title">
                                                <div class="caption">
                                                    <i class="fa fa-cogs"></i><?= lang('Information') ?>
                                                </div>
                                            </div>
                                            <div class="portlet-body">
                                                <div class="row static-info">
                                                    <div class="col-md-5 name"> <?= lang('Order') ?>:</div>
                                                    <div class="col-md-7 value"> #<?= $item->order_id ?>
                                                    </div>
                                                </div>
                                                <div class="row static-info">
                                                    <div class="col-md-5 name">Оператор:</div>
                                                    <div class="col-md-7 value">
                                                        <?= !empty($item->operator_login) ? html_escape((string) $item->operator_login) : 'Не назначен' ?>
                                                    </div>
                                                </div>
                                                <?php if (!empty($creator_referral)) { ?>
                                                    <div class="row static-info">
                                                        <div class="col-md-5 name">Источник:</div>
                                                        <div class="col-md-7 value">
                                                            <span class="label" style="display:inline-block;background:#f6c500;color:#111;font-size:12px;font-weight:700;padding:6px 9px;">
                                                                <i class="fa fa-gift" aria-hidden="true"></i>
                                                                <?= $creator_referral['link_type'] === 'promo' ? 'ЗАКАЗ ПО ПРОМОКОДУ КРЕАТОРА' : 'ЗАКАЗ ПО ССЫЛКЕ КРЕАТОРА' ?>
                                                            </span>
                                                            <div style="margin-top:7px;">
                                                                Креатор: <?= html_escape(trim((string) $creator_referral['name'] . ' ' . (string) $creator_referral['surname'])) ?>
                                                                <?php if (!empty($creator_referral['label'])) { ?>
                                                                    <br><?= $creator_referral['link_type'] === 'promo' ? '' : 'Ссылка: ' ?><?= html_escape((string) $creator_referral['label']) ?>
                                                                <?php } ?>
                                                                <?php if ((float) $creator_referral['creator_commission_percent'] > 0) { ?>
                                                                    <br>Комиссия: <?= number_format((float) $creator_referral['creator_commission_percent'], 2, '.', '') ?>% (<?= number_format((float) $creator_referral['creator_commission_amount'], 2, '.', '') ?> MDL)
                                                                <?php } ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php } ?>
                                                <div class="row static-info">
                                                    <div class="col-md-5 name"> <?= lang('Status') ?>:</div>
                                                    <div class="col-md-7 value">
                                                        <?
                                                        $status = [
                                                            'new' => lang('new'),
                                                            'progress' => lang('progress'),
                                                            'courier' => lang('courier'),
                                                            'delivered' => lang('delivered'),
                                                            'finished' => lang('finished'),
                                                            'canceled' => lang('canceled')
                                                        ];
                                                        $currentStatus = strtolower(trim((string) ($item->status ?? '')));
                                                        if (!isset($status[$currentStatus])) {
                                                            $currentStatus = 'new';
                                                        }
                                                        ?>
                                                        <?php if (($admin_role ?? 'admin') === 'accountant'): ?>
                                                            <span class="form-control" style="display:block;height:auto;min-height:34px;background:#f5f5f5;">
                                                                <?= html_escape($status[$currentStatus]) ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <select name="status" id="status" class="form-control" <?= !empty($is_assigned_to_other_operator) ? 'disabled' : '' ?>>
                                                                <? foreach ($status as $key => $title) { ?>
                                                                    <option value="<?= $key ?>" <?= ($currentStatus == $key) ? 'selected' : '' ?>><?= $title ?></option>
                                                                <? } ?>
                                                            </select>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="row static-info">
                                                    <div class="col-md-5 name"> <?= lang('Delivery') ?>:</div>
                                                    <div class="col-md-7 value">
                                                        <? $delivery = [
                                                            '1' => lang('Delivery1'),
                                                            '2' => lang('Delivery2'),
                                                            '3' => lang('Delivery3'),
                                                        ] ?>
                                                        <?= $delivery[$item->delivery] ?>
                                                        <?php if ($item->delivery == 1) { ?>
                                                            <?php foreach ($stores as $store) { ?>
                                                                <?php if ($store->id == $item->stores) { ?>
                                                                    <br>
                                                                    <?=$store->title?> <?=$store->text?>
                                                                <?php } ?>
                                                            <?php } ?>
                                                        <?php } ?>
                                                    </div>
                                                </div>
                                                <?php if (!empty($show_dispatch)): ?>
                                                    <div class="row static-info">
                                                        <div class="col-md-5 name">Ручная доставка:</div>
                                                        <div class="col-md-7 value">
                                                            <?php if (!in_array((int)$item->delivery, [2, 3], true)): ?>
                                                                <span class="text-muted">Недоступна для самовывоза</span>
                                                            <?php elseif (empty($dispatch_enabled)): ?>
                                                                <span class="label label-warning">Интеграция выключена</span>
                                                            <?php elseif (!empty($can_dispatch)): ?>
                                                                <a class="btn btn-sm btn-info" href="/cp/dispatch/item/<?= (int)$item->id ?>">
                                                                    <i class="fa fa-truck"></i> <?= html_escape(!empty($dispatch_status_label) ? $dispatch_status_label : 'Назначить курьера') ?>
                                                                </a>
                                                            <?php endif ?>
                                                        </div>
                                                    </div>
                                                <?php endif ?>
                                                <div class="row static-info">
                                                    <div class="col-md-5 name"> <?= lang('Payment methods') ?>:</div>
                                                    <div class="col-md-7 value">
                                                        <? $pay = $pay = [
                                                            '0' => '<span class="label label-sm label-danger"> ' . lang('pay1') . '</span>',
                                                            '1' => '<span class="label label-sm label-warning"> ' . lang('pay1') . '</span>',
                                                            '2' => '<span class="label label-sm label-info"> ' . lang('pay2') . '</span>',
                                                            '3' => '<span class="label label-sm label-warning"> ' . lang('pay3') . '</span>'
                                                        ]
                                                        ?>
                                                        <?php if ($item->payment == 2 && $item->pay_success == 0){?><span class="label label-sm label-danger"> <?=lang('Payment error')?> </span><?php } else {?><?=$pay[$item->payment]?> <?php } ?>
                                                    </div>
                                                </div>
                                                <div class="row static-info">
                                                    <div class="col-md-5 name"> <?= lang('Data comenzii') ?>:</div>
                                                    <div class="col-md-7 value"><?= date('d.m.Y H:i:s', strtotime($item->added)) ?></div>
                                                </div>
                                                <div class="row static-info">
                                                    <div class="col-md-5 name"> <?= lang('Delivery') ?></div>
                                                    <div class="col-md-7 value"> <?= $item->delivery_price ?> (MDL)
                                                    </div>
                                                </div>
                                                <?php if (!empty($item->voucher)) { ?>
                                                    <div class="row static-info">
                                                        <div class="col-md-5 name"> <?= lang('Voucher') ?></div>
                                                        <div class="col-md-7 value"> 10 (MDL)
                                                        </div>
                                                    </div>
                                                <?php } ?>
                                                <?php if (!empty($item->promo_code) || $orderPromoDiscountTotal > 0) { ?>
                                                    <div class="row static-info">
                                                        <div class="col-md-5 name">
                                                            <?= $orderMatryoshkaPercent > 0 ? 'Матрёшка' : 'Промокод' ?>
                                                            <?php if ($orderMatryoshkaPercent > 0) : ?>
                                                                <?= rtrim(rtrim(number_format($orderMatryoshkaPercent, 2, '.', ''), '0'), '.') ?>%
                                                            <?php endif; ?>
                                                        </div>

                                                        <div class="col-md-7 value">
                                                            <?php if (!empty($item->promo_code)) { ?>
                                                                <?php if ($orderMatryoshkaPercent > 0): ?>+ промокод <?php endif ?>
                                                                <?= html_escape((string) $item->promo_code) ?>
                                                            <?php } ?>
                                                            <?php if ($orderPromoDiscountTotal > 0) { ?>
                                                                <strong>
                                                                    −<?= number_format(
                                                                        $orderPromoDiscountTotal,
                                                                        2,
                                                                        '.',
                                                                        ''
                                                                    ) ?> MDL
                                                                </strong>
                                                            <?php } ?>
                                                        </div>
                                                    </div>
                                                <?php } ?>
                                                <?php if ($orderProductDiscountTotal > 0) { ?>
                                                    <div class="row static-info">
                                                        <div class="col-md-5 name">Скидка на товары</div>
                                                        <div class="col-md-7 value">
                                                            <strong>−<?= number_format($orderProductDiscountTotal, 2, '.', '') ?> MDL</strong>
                                                        </div>
                                                    </div>
                                                <?php } ?>
                                                <?php if ($orderProductDiscountTotal + $orderPromoDiscountTotal > 0) { ?>
                                                    <div class="row static-info">
                                                        <div class="col-md-5 name">Общая скидка</div>
                                                        <div class="col-md-7 value">
                                                            <strong>−<?= number_format($orderProductDiscountTotal + $orderPromoDiscountTotal, 2, '.', '') ?> MDL</strong>
                                                        </div>
                                                    </div>
                                                <?php } ?>
                                                <?php if (!empty($item->bonus_plus)) { ?>
                                                    <div class="row static-info">
                                                        <div class="col-md-5 name"> <?= lang('Bonus') ?></div>
                                                        <div class="col-md-7 value"> + <?=$item->bonus_plus?>
                                                        </div>
                                                    </div>
                                                <?php }?>
                                                <div class="row static-info">
                                                    <div class="col-md-5 name"> <?= lang('Total') ?></div>
                                                    <div class="col-md-7 value"> <?= $item->total + $item->delivery_price - (!empty($item->bonus_minus)?$item->bonus_minus:0) ?>
                                                        (MDL)
                                                    </div>
                                                </div>
                                                <?php if ($item->isb2b) { ?>
                                                    <div class="row static-info text-center" style="margin-top: 40px;">
                                                        <span class="label label-sm label-primary" style="font-size: 20px;"> <?= lang('B2b Order') ?> </span>
                                                    </div>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-sm-12">
                                        <div class="portlet blue-hoki box">
                                            <div class="portlet-title">
                                                <div class="caption">
                                                    <i class="fa fa-cogs"></i><?= lang('Customer Information') ?>
                                                </div>
                                            </div>
                                            <div class="portlet-body">
                                                <div class="row static-info">
                                                    <div class="col-md-5 name"> <?= lang('Title') ?>:</div>
                                                    <div class="col-md-7 value"> <?= $item->name ?> <?= $item->surname ?></div>
                                                </div>
                                                <div class="row static-info">
                                                    <div class="col-md-5 name"> <?= lang('Email') ?>:</div>
                                                    <div class="col-md-7 value"> <?= $item->email ?> </div>
                                                </div>
                                                <div class="row static-info">
                                                    <div class="col-md-5 name"> <?= lang('Phone') ?>:</div>
                                                    <div class="col-md-7 value"> <?= $item->phone ?> </div>
                                                </div>
                                                <div class="row static-info">
                                                    <div class="col-md-5 name"> <?= lang('Address') ?>:</div>
                                                    <div class="col-md-7 value"> <?= $item->address ?>  </div>
                                                </div>
                                               <div class="row static-info">
                                                    <div class="col-md-5 name">
                                                        <?= lang('Notes') ?>
                                                    </div>
                                                
                                                    <div class="col-md-7 value">
                                                        <?= !empty($item->message)
                                                            ? nl2br(
                                                                html_escape(
                                                                    $item->message
                                                                )
                                                            )
                                                            : '' ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-12 col-sm-12">
                                        <div class="portlet grey-cascade box">
                                            <div class="portlet-title">
                                                <div class="caption">
                                                    <i class="fa fa-cogs"></i><?= lang('Basket') ?>
                                                </div>
                                            </div>
                                            <div class="portlet-body">
                                                <div class="table-responsive">
                                                    <table class="table table-hover table-bordered table-striped">
                                                        <thead>
                                                            <tr>
                                                                <th><?= lang('Code') ?></th>
                                                                <th><?= lang('Barcode') ?></th>
                                                                <th>WarehouseName</th>
                                                                <th><?= lang('Product') ?></th>
                                                                <th width="150">Цена без скидки / шт.</th>
                                                                <th width="70"><?= lang('Qty') ?></th>
                                                                <th width="190">Скидка товара / промокод</th>
                                                                <th width="140">Сумма после скидки</th>
                                                            </tr>
                                                        </thead>

                                                        <?php
                                                        $storedLinePromoDiscount = 0.0;
                                                        foreach ($products as $orderProduct) {
                                                            $storedLinePromoDiscount += max(
                                                                0,
                                                                (float) ($orderProduct->promo_discount ?? 0)
                                                            );
                                                        }
                                                        $orderPromoDiscountFallback = $storedLinePromoDiscount <= 0
                                                            ? max(0, (float) ($item->promo_discount ?? 0))
                                                            : 0;
                                                        $orderPromoDiscountFallbackShown = false;
                                                        ?>
                                                        <tbody>
                                                            <?php foreach ($products as $product) { ?>
                                                                <?php $isRouletteGift = !empty($product->roulette_gift_id); $isPromotionGift = !empty($product->gift_promotion_id); $isGift = $isRouletteGift || $isPromotionGift; ?>
                                                                <?php
                                                                $productPromoDiscount = max(
                                                                    0,
                                                                    (float) ($product->promo_discount ?? 0)
                                                                );
                                                                if (
                                                                    $productPromoDiscount <= 0
                                                                    && $orderPromoDiscountFallback > 0
                                                                    && !$orderPromoDiscountFallbackShown
                                                                    && !$isGift
                                                                ) {
                                                                    $productPromoDiscount = $orderPromoDiscountFallback;
                                                                    $orderPromoDiscountFallbackShown = true;
                                                                }
                                                                $productSaleDiscount = max(
                                                                    0,
                                                                    (float) ($product->product_discount ?? 0)
                                                                );
                                                                $productQuantity = max(1, (int) ($product->qty ?? 1));
                                                                $unitPriceBeforeDiscounts =
                                                                    (float) ($product->price ?? 0)
                                                                    + ($productSaleDiscount / $productQuantity);
                                                                ?>
                                                                <tr>
                                                                    <td>
                                                                        <?php if ($isRouletteGift) { ?>
                                                                            <span style="display:inline-block;background:#f6c500;color:#111;font-size:11px;font-weight:700;padding:3px 6px;margin:0 6px 4px 0;">
                                                                                ПОДАРОК РУЛЕТКИ
                                                                            </span><br>
                                                                        <?php } ?>
                                                                        <?php if ($isPromotionGift) { ?>
                                                                            <span style="display:inline-block;background:#ff1493;color:#fff;font-size:11px;font-weight:700;padding:3px 6px;margin:0 6px 4px 0;">
                                                                                ПОДАРОК АКЦИИ
                                                                            </span><br>
                                                                        <?php } ?>
                                                                        <?php if (!empty($product->product->variable)) { ?>
                                                                            <?= $product->product->variable->SKU ?>
                                                                        <?php } else { ?>
                                                                            <?= $product->product->SKU ?>
                                                                        <?php } ?>
                                                                    </td>

                                                                    <td>
                                                                        <?php if (!empty($product->product->variable)) { ?>
                                                                            <?= $product->product->variable->barcode ?>
                                                                        <?php } else { ?>
                                                                            <?= $product->product->barcode ?>
                                                                        <?php } ?>
                                                                    </td>

                                                                    <td>
                                                                        <?php if (!empty($product->product->variable)) { ?>
                                                                            <?= $product->product->variable->WarehouseName ?>
                                                                        <?php } else { ?>
                                                                            <?= $product->product->WarehouseName ?>
                                                                        <?php } ?>
                                                                    </td>

                                                                    <td>
                                                                        <?php if (!empty($product->product->variable)) { ?>
                                                                            <a
                                                                                href="/cp/products/item/<?= !empty($product->product->product_id)
                                                                                    ? $product->product->product_id
                                                                                    : $product->product_id ?>"
                                                                                target="_blank"
                                                                            >
                                                                                <?= $product->product->title ?>
                                                                            </a>

                                                                            <br>

                                                                            Cod furnizor:
                                                                            <?= $product->product->variable->SKU ?>.
                                                                            Volume:
                                                                            <?= $product->product->variable->titleRO ?>
                                                                        <?php } else { ?>
                                                                            <a
                                                                                href="/cp/products/item/<?= !empty($product->product->product_id)
                                                                                    ? $product->product->product_id
                                                                                    : $product->product_id ?>"
                                                                                target="_blank"
                                                                            >
                                                                                <?= $product->product->title ?>
                                                                            </a>
                                                                        <?php } ?>
                                                                    </td>

                                                                    <td>
                                                                        <?= number_format(
                                                                            $unitPriceBeforeDiscounts,
                                                                            2,
                                                                            '.',
                                                                            ''
                                                                        ) ?> MDL
                                                                    </td>

                                                                    <td>
                                                                        <?= (int) $product->qty ?>
                                                                    </td>

                                                                    <td>
                                                                        <?php if ($productSaleDiscount > 0) { ?>
                                                                            <span style="display:block;color:#b26f4a;">Товар: −<?= number_format($productSaleDiscount, 2, '.', '') ?> MDL</span>
                                                                        <?php } ?>
                                                                        <?php if ($productPromoDiscount > 0) { ?>
                                                                            <span style="display:block;color:#b26f4a;">
                                                                                <?= $orderMatryoshkaPercent > 0 && !empty($item->promo_code) ? 'Скидка акции' : ($orderMatryoshkaPercent > 0
                                                                                    ? 'Матрёшка ' . rtrim(rtrim(number_format($orderMatryoshkaPercent, 2, '.', ''), '0'), '.') . '%'
                                                                                    : (!empty($item->promo_code) ? 'Промокод ' . html_escape((string) $item->promo_code) : 'Промокод')) ?>: −<?= number_format($productPromoDiscount, 2, '.', '') ?> MDL
                                                                            </span>
                                                                        <?php } ?>
                                                                        <?php if ($productSaleDiscount <= 0 && $productPromoDiscount <= 0) { ?>—<?php } ?>
                                                                    </td>

                                                                    <td>
                                                                        <strong>
                                                                            <?= number_format(
                                                                                (float) $product->total,
                                                                                2,
                                                                                '.',
                                                                                ''
                                                                            ) ?> MDL
                                                                        </strong>
                                                                    </td>
                                                                </tr>
                                                            <?php } ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div style="text-align: center;">
                                <button class="btn btn-primary" <?= !empty($is_assigned_to_other_operator) ? 'disabled' : '' ?>><?= lang('Save') ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    $('.return_pay').click(function () {
        let prompt = window.confirm("<?=lang('Confirm refund')?>");
        if (prompt) {
            return true;
        } else {
            return false;
        }
    });
</script>
