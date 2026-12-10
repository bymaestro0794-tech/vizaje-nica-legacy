<?php
$isRomanian =
    $lclang === 'ro';

$cartWishlistIds = array_map('intval', explode(',', (string) get_cookie('produse_wishlust')));

$totalItems =
    isset($total_items_cart)
        ? (int) $total_items_cart
        : 0;

$productsTotal =
    isset($products_total)
        ? (float) $products_total
        : 0;

$productDiscountTotal =
    isset($product_discount_total)
        ? (float) $product_discount_total
        : 0;

$promoDiscountTotal =
    isset($promo_discount_total)
        ? (float) $promo_discount_total
        : 0;

$discountTotal =
    isset($discount_total)
        ? (float) $discount_total
        : 0;

$cartTotal =
    isset($cart_total)
        ? (float) $cart_total
        : 0;

$deliveryPrice =
    isset($delivery_price)
        ? (float) $delivery_price
        : 0;

$finalTotal =
    isset($final_total)
        ? (float) $final_total
        : (
            $cartTotal
            + $deliveryPrice
        );

$promo =
    isset($promo)
    && is_array($promo)
        ? $promo
        : array();

$roulette = isset($roulette) && is_array($roulette) ? $roulette : array();
$discountOptions = isset($discount_options) && is_array($discount_options)
    ? $discount_options
    : array();
$discountChoice = isset($discount_choice) ? (string) $discount_choice : 'none';
$selectedDiscount = isset($discount) && is_array($discount) ? $discount : array();

$shipping =
    isset($shipping)
    && is_array($shipping)
        ? $shipping
        : array();

$freeShippingValue =
    isset($shipping['threshold'])
        ? (float) $shipping['threshold']
        : 0;

$remainingForFreeShipping =
    isset($shipping['remaining'])
        ? (float) $shipping['remaining']
        : 0;

$freeShippingProgress =
    isset($shipping['progress'])
        ? (float) $shipping['progress']
        : 0;

$isFreeShipping =
    !empty($shipping['is_free']);

$promoApplied =
    !empty($promo['applied']);

$promoCode =
    !empty($promo['code'])
        ? (string) $promo['code']
        : '';

$promoReason =
    !empty($promo['reason'])
        ? (string) $promo['reason']
        : null;

$rouletteApplied = $discountChoice === 'roulette'
    && (
        !empty($selectedDiscount['discount'])
        || !empty($discountOptions['roulette']['free_shipping'])
        || !empty($discountOptions['roulette']['gift_id'])
    );
$rouletteExpiresAt = $rouletteApplied && !empty($selectedDiscount['expires_at'])
    ? (string) $selectedDiscount['expires_at']
    : '';
$selectedDiscountLabel = $rouletteApplied
    ? (!empty($discountOptions['roulette']['gift_id'])
        ? ($isRomanian ? 'Premiul ruletei' : 'Приз рулетки')
        : ($isRomanian ? 'Reducere la ruletă' : 'Скидка рулетки'))
    : ($isRomanian ? 'Cod promoțional' : 'Промокод');
$selectedDiscountCode = !empty($selectedDiscount['label'])
    ? (string) $selectedDiscount['label']
    : $promoCode;
if ($discountChoice === 'matryoshka') {
    $selectedDiscountLabel = '';
}
$promoChoiceAvailable = !empty($discountOptions['promo']['available']);
$rouletteChoiceAvailable = !empty($discountOptions['roulette']['available']);
$showDiscountChoice = ($promoChoiceAvailable && $rouletteChoiceAvailable)
    || ($promoChoiceAvailable && $discountChoice !== 'promo')
    || ($rouletteChoiceAvailable && $discountChoice !== 'roulette');


$promoExcludedCartBrands =
    !empty($promo['excluded_cart_brands'])
    && is_array($promo['excluded_cart_brands'])
        ? $promo['excluded_cart_brands']
        : array();

$promoExcludedBrandTitles =
    array();

foreach (
    $promoExcludedCartBrands as $brand
) {
    if (!empty($brand['title'])) {
        $promoExcludedBrandTitles[] =
            (string) $brand['title'];
    }
}


$promoErrorsRu = array(
    'PROMO_NOT_AUTHENTICATED' =>
        'Войдите в аккаунт, чтобы использовать промокод.',

    'PROMO_NOT_FOUND' =>
        'Промокод не найден.',

    'PROMO_NOT_STARTED' =>
        'Промокод ещё не начал действовать.',

    'PROMO_EXPIRED' =>
        'Срок действия промокода закончился.',

    'PROMO_MINIMUM_AMOUNT' =>
        'Недостаточная сумма подходящих товаров.',

    'PROMO_NOT_APPLICABLE' =>
        'Промокод не применяется к товарам в корзине.',

    'PROMO_ALREADY_USED' =>
        'Вы уже использовали этот промокод.',

    'PROMO_USAGE_LIMIT_REACHED' =>
        'Лимит использований промокода исчерпан.',
);

$promoErrorsRo = array(
    'PROMO_NOT_AUTHENTICATED' =>
        'Autentificați-vă pentru a utiliza codul promoțional.',

    'PROMO_NOT_FOUND' =>
        'Codul promoțional nu a fost găsit.',

    'PROMO_NOT_STARTED' =>
        'Codul promoțional nu este încă activ.',

    'PROMO_EXPIRED' =>
        'Codul promoțional a expirat.',

    'PROMO_MINIMUM_AMOUNT' =>
        'Valoarea produselor eligibile este insuficientă.',

    'PROMO_NOT_APPLICABLE' =>
        'Codul promoțional nu se aplică produselor din coș.',

    'PROMO_ALREADY_USED' =>
        'Ați utilizat deja acest cod promoțional.',

    'PROMO_USAGE_LIMIT_REACHED' =>
        'Limita de utilizare a codului promoțional a fost atinsă.',
);

$promoErrors =
    $isRomanian
        ? $promoErrorsRo
        : $promoErrorsRu;

$promoErrorMessage =
    $promoReason
    && isset($promoErrors[$promoReason])
        ? $promoErrors[$promoReason]
        : '';


if (
    $promoReason === 'PROMO_NOT_APPLICABLE'
    && !empty($promoExcludedBrandTitles)
) {
    if (count($promoExcludedBrandTitles) === 1) {
        $promoErrorMessage =
            (
                $isRomanian
                    ? 'Codul promoțional nu se aplică brandului '
                    : 'Промокод не действует на бренд '
            )
            . $promoExcludedBrandTitles[0]
            . '.';
    } else {
        $promoErrorMessage =
            (
                $isRomanian
                    ? 'Codul promoțional nu se aplică brandurilor '
                    : 'Промокод не действует на бренды '
            )
            . implode(
                ', ',
                $promoExcludedBrandTitles
            )
            . '.';
    }
}
        
?>

<?php if (empty($cart_items)) : ?>

    <div
        class="cart-drawer-empty"
        data-cart-empty
    >
        <span class="cart-drawer-empty__icon" aria-hidden="true">
            <img class="cart-drawer-empty__icon-image" src="/app/img/icons/cart-empty-bag.svg" width="70" height="75" alt="">
        </span>

        <h3 class="cart-drawer-empty__title">
            <?= $isRomanian
                ? 'Coșul este gol'
                : 'В корзине пока пусто' ?>
        </h3>

        <p class="cart-drawer-empty__text">
            <?= $isRomanian
                ? 'Alegeți ce vă place și adăugați produsele în coș.'
                : 'Найдите то, что вам понравится,<br>и добавьте товары в корзину.' ?>
        </p>

        <a
            href="/<?= $lclang ?>/<?= $menu['all'][3]->uri ?>"
            class="cart-drawer-empty__button"
        >
            <?= $isRomanian
                ? 'Continuă cumpărăturile'
                : 'Продолжить покупки' ?>
        </a>
    </div>

<?php else : ?>

    <div class="cart-drawer-content">

        <?php
        $this->load->model('site_themes_model');
        $boxRaffle = $this->site_themes_model->getActiveBoxRaffle();
        $raffleRows = array_column($cart_items, 'calculated');
        $boxRaffleTicket = $this->site_themes_model->getBoxRaffleTicket($boxRaffle, $raffleRows);
        $raffleLanguage = $isRomanian ? 'ro' : 'ru';
        ?>
        <?php if ($boxRaffle) : ?>
            <?php
            $raffleTotal = $this->site_themes_model->getBoxRaffleEligibleTotal($raffleRows) ?? 0;
            $raffleMinimum = (float) $boxRaffle['min_total'];
            $raffleQualified = $boxRaffleTicket !== null;
            $raffleProgress = $raffleMinimum > 0 ? min(100, 100 * $raffleTotal / $raffleMinimum) : 0;
            ?>
            <section class="cart-drawer-raffle-banner<?= $raffleQualified ? ' is-qualified' : '' ?>">
                <span class="cart-drawer-raffle-banner__icon" aria-hidden="true">
                    <svg width="34" height="34" viewBox="0 0 32 32" fill="none">
                        <path d="M5 14h22v14H5zM3 10h26v5H3z" fill="#111"/>
                        <path d="M14 10h4v18h-4z" fill="#D41E3B"/>
                        <path d="M16 10c-8 0-9-5-6-6 3-1 6 6 6 6Zm0 0c8 0 9-5 6-6-3-1-6 6-6 6Z" stroke="#111" stroke-width="2"/>
                    </svg>
                </span>
                <div class="cart-drawer-raffle-banner__copy">
                    <h3><?= $raffleQualified
                        ? ($isRomanian ? 'Participați la tombolă' : 'Участвуйте в розыгрыше')
                        : ($isRomanian ? 'Tombolă pentru cutia cadou' : 'Розыгрыш подарочного бокса') ?></h3>
                    <p><?= $raffleQualified
                        ? ($isRomanian ? 'Valoarea comenzii permite participarea' : 'Сумма заказа позволяет участвовать')
                        : ($isRomanian ? 'Pentru a participa mai lipsesc ' : 'До условия участия осталось ')
                            . mdl_format(max(0, $raffleMinimum - $raffleTotal)) . ' MDL' ?></p>
                </div>
                <a class="cart-drawer-raffle-banner__rules" href="#cart-drawer-raffle-rules" data-cart-raffle-rules>
                    <?= $isRomanian ? 'Cum funcționează?' : 'Как это работает?' ?>
                </a>
                <?php if (!$raffleQualified) : ?>
                    <div class="cart-drawer-raffle-banner__progress">
                        <p><?= mdl_format(min($raffleTotal, $raffleMinimum)) ?> / <?= mdl_format($raffleMinimum) ?> MDL</p>
                        <progress max="100" value="<?= $raffleProgress ?>" aria-label="<?= $isRomanian ? 'Progresul participării' : 'Прогресс участия' ?>"></progress>
                    </div>
                <?php endif; ?>
            </section>
        <?php else : ?>
        <section
    class="cart-drawer-shipping"
    data-cart-shipping
>
    <div
        class="cart-drawer-shipping__progress-state"
        data-cart-shipping-progress-state
        <?= $remainingForFreeShipping <= 0
            ? 'hidden'
            : '' ?>
    >
        <div class="cart-drawer-shipping__labels">
            <span>
                <?= $isRomanian
                    ? 'Livrare cu plată'
                    : 'Платная доставка' ?>
            </span>

            <span>
                <?= $isRomanian
                    ? 'Livrare gratuită'
                    : 'Бесплатная доставка' ?>
            </span>
        </div>

        <div class="cart-drawer-shipping__track">
            <span
                class="cart-drawer-shipping__progress"
                data-cart-shipping-progress
                style="width: <?= (float) $freeShippingProgress ?>%"
            ></span>
        </div>

        <div class="cart-drawer-shipping__values">
            <span aria-live="polite">
                <?= $isRomanian
                    ? 'Până la livrarea gratuită mai sunt '
                    : 'До бесплатной доставки осталось ' ?>
                <span data-cart-shipping-remaining><?= mdl_format($remainingForFreeShipping) ?> MDL</span>
            </span>

            <span data-cart-shipping-threshold>
                <?= mdl_format($freeShippingValue) ?>
                MDL
            </span>
        </div>
    </div>

    <div
        class="cart-drawer-shipping__success-state"
        data-cart-shipping-success-state
        <?= $remainingForFreeShipping > 0
            ? 'hidden'
            : '' ?>
    >
        <div class="cart-drawer-shipping__success">
            <?= $isRomanian
                ? 'Livrare gratuită'
                : 'Бесплатная доставка' ?>
            <span
                class="cart-drawer__halloween-shipping-pumpkin"
                aria-hidden="true"
            ></span>
        </div>
    </div>
</section>
        <?php endif; ?>

        <?php if (!empty($black_friday_campaign)) : ?>
            <?php
            $black_friday_timer_variant = 'cart';
            $this->load->view('layouts/pages/black-friday-timer');
            unset($black_friday_timer_variant);
            ?>
        <?php endif; ?>

        <?php if (!empty($welcome_offer_timer)) : ?>
            <div class="cart-drawer-welcome-offer">
                <?php $this->load->view('layouts/pages/welcome-offer-countdown'); ?>
            </div>
        <?php endif; ?>

        <div
            class="cart-drawer-products"
            data-cart-products
        >   
            <?php
            $availableCartItems = array();
            $giftCartItems = array();
            $unavailableCartItems = array();

            foreach ($cart_items as $cartItem) {
                $cartItemCalculation =
                    !empty($cartItem['calculated'])
                    && is_array($cartItem['calculated'])
                        ? $cartItem['calculated']
                        : array();

                $cartItemOutOfStock =
                    isset($cartItemCalculation['max_quantity'])
                    && (int) $cartItemCalculation['max_quantity'] <= 0;

                if ($cartItemOutOfStock) {
                    $unavailableCartItems[] = $cartItem;
                } elseif (!empty($cartItemCalculation['is_gift'])) {
                    $giftCartItems[] = $cartItem;
                } else {
                    $availableCartItems[] = $cartItem;
                }
            }

            $giftItemsStartAt = count($availableCartItems);
            $unavailableItemsStartAt = $giftItemsStartAt + count($giftCartItems);
            $cartItemsForDisplay = array_merge(
                $availableCartItems,
                $giftCartItems,
                $unavailableCartItems
            );
            ?>

            <?php foreach (
                $cartItemsForDisplay as $cartItemIndex => $item
            ) : ?>

                <?php if ($cartItemIndex === $giftItemsStartAt && !empty($giftCartItems)) : ?>
                    <h3 class="cart-drawer-out-of-stock__title">
                        <?= $isRomanian ? 'Cadou' : 'Подарок' ?>
                    </h3>
                <?php endif; ?>

                <?php if (
                    $cartItemIndex === $unavailableItemsStartAt
                    && !empty($unavailableCartItems)
                ) : ?>
                    <h3 class="cart-drawer-out-of-stock__title">
                        <?= $isRomanian
                            ? 'STOC EPUIZAT'
                            : 'НЕТ В НАЛИЧИИ' ?>
                    </h3>
                <?php endif; ?>

                <?php
                $product =
                    !empty($item['products'])
                        ? $item['products']
                        : null;

                $variable =
                    !empty($item['variable'])
                        ? $item['variable']
                        : null;

                if (empty($product)) {
                    continue;
                }

                if (
                    !empty($variable)
                    && !empty($variable->img[0])
                ) {
                    $image =
                        newthumbs(
                            $variable->img[0]->img,
                            'products_variable_img'
                        );
                } else {
                    $image =
                        newthumbs(
                            $product->img,
                            'products'
                        );
                }

                $variantTitle = '';

                if (!empty($variable)) {
                    if (
                        !empty($variable->color)
                    ) {
                        $variantTitle =
                            $variable->color;
                    } elseif (
                        !empty($variable->VolumeVar)
                    ) {
                        $variantTitle =
                            $variable->VolumeVar;
                    }
                } elseif (
                    !empty($product->volume)
                ) {
                    $variantTitle =
                        $product->volume;
                }

                $calculated =
                    !empty($item['calculated'])
                    && is_array($item['calculated'])
                        ? $item['calculated']
                        : array();

                $currentPrice =
                    isset($calculated['unit_price'])
                        ? (float) $calculated['unit_price']
                        : 0;

                $oldPrice =
                    !empty($calculated['has_product_discount'])
                        ? (float) $calculated['unit_original_price']
                        : 0;

                $maxStock =
                    isset($calculated['max_quantity'])
                        ? (int) $calculated['max_quantity']
                        : 1;

                $discountAmount =
                    isset($calculated['product_discount'])
                        ? (float) $calculated['product_discount']
                        : 0;

                $promoDiscountAmount =
                    isset($calculated['promo_discount'])
                        ? (float) $calculated['promo_discount']
                        : 0;
                $hasMatryoshkaDiscount = $discountChoice === 'matryoshka' && $promoDiscountAmount > 0;
                $displayPrice = $currentPrice * (int) $item['qty'];
                if ($hasMatryoshkaDiscount) {
                    $oldPrice = $currentPrice;
                    $discountAmount = $promoDiscountAmount;
                    $displayPrice = (float) $calculated['final_total'];
                }

                $isRouletteGift = !empty($calculated['is_roulette_gift']);
                $isPromotionGift = !empty($calculated['gift_promotion_id']);
                $isGift = $isRouletteGift || $isPromotionGift;
                $isOutOfStock = $maxStock <= 0;

                $productUrl =
                    '/'
                    . $lclang
                    . '/'
                    . $menu['all'][3]->uri
                    . '/'
                    . $product->cat_uri
                    . '/'
                    . $product->uri;
                ?>

                <?php
                    $analyticsPrice =
                        (float) $currentPrice;

                    $calculated =
                        !empty($item['calculated'])
                        && is_array($item['calculated'])
                            ? $item['calculated']
                            : null;

                    /*
                    * Если CartCalculator уже применил promo,
                    * используем реальную финальную unit price.
                    */
                    if (
                        !empty($calculated)
                        && isset($calculated['final_total'])
                        && (int) $item['qty'] > 0
                    ) {
                        $analyticsPrice =
                            round(
                                (float) $calculated['final_total']
                                / (int) $item['qty'],
                                2
                            );
                    }
                    ?>

                <article
                    class="cart-drawer-item<?= $isOutOfStock ? ' is-out-of-stock' : ($isGift ? ' is-gift' : '') ?>"
                    data-cart-drawer-row
                    <?= $isOutOfStock ? 'data-cart-out-of-stock' : '' ?>

                    data-rowid="<?= htmlspecialchars(
                        $item['rowid'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"

                    data-ga4-item-id="<?= (int) $product->id ?>"

                    data-ga4-item-name="<?= htmlspecialchars(
                        $product->title,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"

                    data-ga4-item-brand="<?= htmlspecialchars(
                        !empty($product->brand_title)
                            ? $product->brand_title
                            : '',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"

                    data-ga4-item-category="<?= htmlspecialchars(
                        !empty($product->cat_title)
                            ? $product->cat_title
                            : '',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"

                    data-ga4-item-variant="<?= htmlspecialchars(
                        $variantTitle,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"

                    data-ga4-item-price="<?= htmlspecialchars(
                        number_format(
                            $analyticsPrice,
                            2,
                            '.',
                            ''
                        ),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >
                    <div class="cart-drawer-item__media">
                        <a
                            href="<?= htmlspecialchars(
                                $productUrl,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            class="cart-drawer-item__image"
                        >
                            <img
                                src="<?= htmlspecialchars(
                                    $image,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                alt="<?= htmlspecialchars(
                                    $product->title,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >
                        </a>

                        <?php if (!$isGift) : ?>
                            <?php $cartItemLiked = in_array((int) $product->id, $cartWishlistIds, true); ?>
                            <button type="button" class="cart-drawer-image-action actions-info-card__like<?= $cartItemLiked ? ' _liked' : '' ?>"
                                data-product-id="<?= (int) $product->id ?>" aria-pressed="<?= $cartItemLiked ? 'true' : 'false' ?>"
                                aria-label="<?= $isRomanian ? 'Favorite' : 'Избранное' ?>">
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-width="1.25" d="M7.548 3.627 8 4.1l.452-.473c.371-.389 1.225-1.08 2.24-1.369.964-.275 2.078-.198 3.156.93 1.083 1.133 1.168 2.326.897 3.365-.28 1.077-.947 1.975-1.317 2.363l-3.255 3.406-1.824 1.909-.35.364-.348-.365-1.824-1.908-3.254-3.406c-.37-.388-1.037-1.286-1.318-2.363-.27-1.04-.186-2.232.897-3.365 1.077-1.128 2.191-1.205 3.156-.93 1.015.29 1.868.98 2.24 1.37Z"/>
                                </svg>
                            </button>
                        <?php endif; ?>

                        <div class="cart-drawer-quantity" data-cart-drawer-quantity>
                            <button
                                type="button"
                                class="cart-drawer-quantity__button"
                                data-cart-drawer-minus
                                aria-label="<?= $isRomanian ? 'Micșorează cantitatea' : 'Уменьшить количество' ?>"
                                <?= $isGift || (int) $item['qty'] <= 1 ? 'disabled' : '' ?>
                            >
                                <svg width="10" height="2" viewBox="0 0 10 2" fill="none" aria-hidden="true">
                                    <path d="M0 1H10" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
                                </svg>
                            </button>

                            <span
                                class="cart-drawer-quantity__value"
                                data-cart-drawer-qty
                                data-rowid="<?= htmlspecialchars($item['rowid'], ENT_QUOTES, 'UTF-8') ?>"
                                data-max="<?= (int) $maxStock ?>"
                            ><?= (int) $item['qty'] ?></span>

                            <button
                                type="button"
                                class="cart-drawer-quantity__button"
                                data-cart-drawer-plus
                                aria-label="<?= $isRomanian ? 'Mărește cantitatea' : 'Увеличить количество' ?>"
                                <?= $isGift || (int) $item['qty'] >= (int) $maxStock ? 'disabled' : '' ?>
                            >
                                <svg width="10" height="10" viewBox="0 0 10 10" fill="none" aria-hidden="true">
                                    <path d="M5 0V10M0 5H10" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="cart-drawer-item__content">
                        <div class="cart-drawer-item__top">
                            <div>
                                <p class="cart-drawer-item__brand">
                                    <?= $isGift && !$isOutOfStock
                                        ? htmlspecialchars($product->brand_title ?? '', ENT_QUOTES, 'UTF-8')
                                        : ($isRouletteGift
                                        ? ($isRomanian ? 'CADOU RULETĂ' : 'ПОДАРОК РУЛЕТКИ')
                                        : ($isPromotionGift
                                            ? ($isRomanian ? 'CADOU PROMOȚIONAL' : 'ПОДАРОК АКЦИИ')
                                        : htmlspecialchars(
                                        $product->brand_title,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ))) ?>
                                </p>

                                <a
                                    href="<?= htmlspecialchars(
                                        $productUrl,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                    class="cart-drawer-item__name"
                                >
                                    <?= htmlspecialchars(
                                        $product->title,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </a>

                                <?php if (
                                    $variantTitle !== ''
                                ) : ?>
                                    <p class="cart-drawer-item__variant">
                                        <?= htmlspecialchars(
                                            $variantTitle,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>
                                <?php endif; ?>
                                <?php if ($isGift && !$isOutOfStock) : ?>
                                    <span class="cart-drawer-item__gift-badge">
                                        <?= $isRomanian ? 'CADOU' : 'В ПОДАРОК' ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <button
                                type="button"
                                class="cart-drawer-item__remove"
                                data-cart-drawer-remove
                                aria-label="<?= $isRomanian
                                    ? 'Șterge produsul'
                                    : 'Удалить товар' ?>"
                                <?= $isGift ? 'disabled aria-disabled="true"' : '' ?>
                            >
                                <svg
                                    width="13"
                                    height="13"
                                    viewBox="0 0 13 13"
                                    fill="none"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M1 1L12 12M12 1L1 12"
                                        stroke="currentColor"
                                        stroke-width="1"
                                        stroke-linecap="round"
                                    />
                                </svg>
                            </button>
                            <button
                                type="button"
                                class="cart-drawer-item__more"
                                data-cart-drawer-more
                                aria-label="<?= $isRomanian
                                    ? 'Acțiuni produs'
                                    : 'Действия с товаром' ?>"
                                <?= $isGift ? 'disabled aria-disabled="true"' : '' ?>
                            >
                                <span></span>
                                <span></span>
                                <span></span>
                            </button>
                        </div>

                        <div class="cart-drawer-item__bottom">
                            <div class="cart-drawer-item__price">
                                <?php if ($isOutOfStock) : ?>
                                    <span class="cart-drawer-item__stock-status">
                                        <?= $isRomanian
                                            ? 'STOC EPUIZAT'
                                            : 'НЕТ В НАЛИЧИИ' ?>
                                    </span>
                                <?php elseif (!$isGift && $discountAmount > 0) : ?>
                                    <span class="cart-drawer-item__discount">
                                        <?= $hasMatryoshkaDiscount
                                            ? ($isRomanian ? 'Reducere progresivă' : 'Матрёшка')
                                            : ($isRomanian ? 'Reducere' : 'Скидка') ?>

                                        <?= mdl_format($discountAmount) ?>

                                        <?= MDL ?>
                                    </span>
                                <?php endif; ?>

                                <?php if (!$isOutOfStock) : ?>
                                <div class="cart-drawer-item__price-row">
                                    <?php if (!$isGift && $oldPrice > 0) : ?>
                                        <span class="cart-drawer-item__old-price">
                                            <?= mdl_format($oldPrice * (int) $item['qty']) ?>
                                            <?= MDL ?>
                                        </span>
                                    <?php endif; ?>

                                    <strong class="cart-drawer-item__current-price">
                                        <?= mdl_format($displayPrice) ?>
                                        <?= MDL ?>
                                    </strong>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </article>

            <?php endforeach; ?>
        </div>
        <?php if ($boxRaffleTicket !== null) : ?>
            <?php
            $ticketDisplayNumber = $this->site_themes_model->getBoxRaffleDisplayNumber($boxRaffleTicket);
            $ticketRevealSecret = (string) config_item('box_raffle_ticket_secret');
            $ticketRevealProof = strlen($ticketRevealSecret) >= 32
                ? hash_hmac('sha256', 'ticket-reveal:' . $boxRaffleTicket, $ticketRevealSecret)
                : '';
            $ticketRevealUrl = '/' . $lclang . '/ticket-reveal/' . rawurlencode($boxRaffleTicket)
                . ($ticketRevealProof !== '' ? '-' . $ticketRevealProof : '');
            ?>
            <section class="cart-drawer-raffle-ticket">
                <h3><?= $isRomanian ? 'Tombolă pentru cutia cadou' : 'Розыгрыш бокса' ?></h3>
                <article class="cart-drawer-item cart-drawer-raffle-ticket__card">
                    <div class="cart-drawer-item__image">
                        <img src="/app/img/raffle/holiday-ticket-front.png" width="100" height="100" alt="" loading="lazy">
                        <button type="button" class="cart-drawer-image-action" data-cart-ticket-preview
                            aria-label="<?= $isRomanian ? 'Vezi biletul' : 'Посмотреть билет' ?>">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true">
                                <path d="M1 8s2.5-4.5 7-4.5S15 8 15 8s-2.5 4.5-7 4.5S1 8 1 8Z"/>
                                <circle cx="8" cy="8" r="2"/>
                            </svg>
                        </button>
                    </div>
                    <div>
                        <p class="cart-drawer-item__brand">VIZAJE NICA</p>
                        <p class="cart-drawer-item__name"><?= html_escape(($boxRaffle['title_' . $raffleLanguage] ?? '') ?: ($isRomanian ? 'Bilet la tombolă' : 'Билет на розыгрыш')) ?></p>
                        <?php if (!empty($boxRaffle['description_' . $raffleLanguage])) : ?>
                            <p class="cart-drawer-item__variant"><?= nl2br(html_escape($boxRaffle['description_' . $raffleLanguage])) ?></p>
                        <?php endif; ?>
                        <span class="cart-drawer-item__gift-badge">№ <?= html_escape($ticketDisplayNumber ?: $boxRaffleTicket) ?></span>
                    </div>
                </article>
                <dialog class="cart-drawer-ticket-preview" aria-label="<?= $isRomanian ? 'Bilet la tombolă' : 'Билет на розыгрыш' ?>">
                    <button type="button" class="cart-drawer-ticket-preview__close" data-cart-ticket-close
                        aria-label="<?= $isRomanian ? 'Închide biletul' : 'Закрыть билет' ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 5 19 19M19 5 5 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <div class="cart-drawer-ticket-preview__stage" data-cart-ticket-stage tabindex="0"
                        role="slider" aria-label="<?= $isRomanian ? 'Rotiți biletul' : 'Повернуть билет' ?> № <?= html_escape($ticketDisplayNumber ?: $boxRaffleTicket) ?>"
                        aria-valuemin="-180" aria-valuemax="180" aria-valuenow="0"
                        aria-valuetext="<?= $isRomanian ? 'Fața biletului' : 'Лицевая сторона билета' ?>"
                        data-front-label="<?= $isRomanian ? 'Fața biletului' : 'Лицевая сторона билета' ?>"
                        data-back-label="<?= $isRomanian ? 'Versoul biletului' : 'Обратная сторона билета' ?>">
                        <div class="cart-drawer-ticket-preview__arrival">
                            <div class="cart-drawer-ticket-preview__ticket" data-cart-ticket-rotator>
                                <div class="cart-drawer-ticket-preview__face cart-drawer-ticket-preview__face--front" aria-hidden="true">
                                    <div class="cart-drawer-ticket-preview__artboard cart-drawer-ticket-preview__artboard--front">
                                        <img class="cart-drawer-ticket-preview__artwork" src="/app/img/raffle/holiday-ticket-front.png" alt="">
                                        <span class="cart-drawer-ticket-preview__printed-number"><?= html_escape($ticketDisplayNumber) ?></span>
                                    </div>
                                </div>
                                <div class="cart-drawer-ticket-preview__face cart-drawer-ticket-preview__face--back" aria-hidden="true">
                                    <div class="cart-drawer-ticket-preview__artboard cart-drawer-ticket-preview__artboard--back">
                                        <img class="cart-drawer-ticket-preview__artwork" src="/app/img/raffle/holiday-ticket-back.png" alt="">
                                        <a class="cart-drawer-ticket-preview__secret-link" data-cart-ticket-reveal-link
                                            href="<?= html_escape($ticketRevealUrl) ?>"
                                            aria-label="<?= $isRomanian ? 'Deschide surpriza' : 'Открыть сюрприз' ?>">
                                            <img class="cart-drawer-ticket-preview__tap-hand" src="/app/img/raffle/pointer-hand.png" alt="" aria-hidden="true">
                                            <span class="cart-drawer-ticket-preview__barcode" aria-hidden="true"></span>
                                            <span class="cart-drawer-ticket-preview__qr-label"><?= $isRomanian ? 'DESCOPERĂ' : 'ОТКРЫТЬ' ?></span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <p class="cart-drawer-ticket-preview__controls">
                                <span class="cart-drawer-ticket-preview__controls-desktop">
                                    <?= $isRomanian ? '← → Rotiți biletul  ·  Esc Închideți' : '← → Вращать билет  ·  Esc Закрыть' ?>
                                </span>
                                <span class="cart-drawer-ticket-preview__controls-mobile">
                                    <?= $isRomanian ? 'Glisați la stânga sau la dreapta' : 'Проведите влево или вправо' ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </dialog>
            </section>
        <?php endif; ?>
       <section
            class="cart-drawer-promo"
            data-cart-promo
            data-cart-promo-status="<?= $promoApplied
                ? 'applied'
                : 'form' ?>"
        >
            <?php if ($rouletteApplied) : ?>
                <div class="cart-drawer-promo__applied cart-drawer-promo__applied--roulette">
                    <div class="cart-drawer-promo__applied-info">
                        <span class="cart-drawer-promo__label">
                            <?= $isRomanian ? 'Premiul ruletei este aplicat' : 'Приз рулетки применён' ?>
                        </span>
                        <strong><?= htmlspecialchars($selectedDiscountCode, ENT_QUOTES, 'UTF-8') ?></strong>
                        <?php if ($rouletteExpiresAt !== '') : ?>
                            <time
                                class="cart-drawer-promo__countdown"
                                data-roulette-cart-countdown
                                data-roulette-expires-at="<?= htmlspecialchars($rouletteExpiresAt, ENT_QUOTES, 'UTF-8') ?>"
                                aria-live="polite"
                            ></time>
                        <?php endif; ?>
                    </div>
                    <span class="cart-drawer-promo__discount">
                        <?= !empty($discountOptions['roulette']['gift_id'])
                            ? ($isRomanian ? 'Cadou' : 'Подарок')
                            : (!empty($discountOptions['roulette']['free_shipping'])
                                ? ($isRomanian ? 'Livrare gratuită' : 'Бесплатная доставка')
                                : '−' . mdl_format($selectedDiscount['discount']) . ' ' . MDL) ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if ($showDiscountChoice) : ?>
                <div class="cart-discount-choice" role="group" aria-label="<?= $isRomanian ? 'Alegeți reducerea' : 'Выберите скидку' ?>">
                    <p class="cart-discount-choice__title"><?= $isRomanian ? 'Alegeți o singură reducere' : 'Выберите одну скидку' ?></p>
                    <?php if ($promoChoiceAvailable) : ?>
                        <button type="button" class="cart-discount-choice__option<?= $discountChoice === 'promo' ? ' is-selected' : '' ?>" data-cart-discount-choice="promo">
                            <span><?= htmlspecialchars((string) $discountOptions['promo']['code'], ENT_QUOTES, 'UTF-8') ?></span>
                            <strong>−<?= mdl_format($discountOptions['promo']['discount']) ?> <?= MDL ?></strong>
                        </button>
                    <?php endif; ?>
                    <?php if ($rouletteChoiceAvailable) : ?>
                        <button type="button" class="cart-discount-choice__option<?= $discountChoice === 'roulette' ? ' is-selected' : '' ?>" data-cart-discount-choice="roulette">
                            <span><?= htmlspecialchars((string) $discountOptions['roulette']['title'], ENT_QUOTES, 'UTF-8') ?></span>
                            <strong><?= !empty($discountOptions['roulette']['free_shipping'])
                                ? ($isRomanian ? 'Livrare gratuită' : 'Бесплатная доставка')
                                : '−' . mdl_format($discountOptions['roulette']['discount']) . ' ' . MDL ?></strong>
                        </button>
                    <?php endif; ?>
                    <p class="cart-discount-choice__note"><?= $isRomanian ? 'Reducerile nu se cumulează.' : 'Скидки не суммируются.' ?></p>
                </div>
            <?php endif; ?>

            <?php if ($promoApplied) : ?>

                <div
                    class="cart-drawer-promo__applied"
                    data-cart-promo-applied
                >
                    <div class="cart-drawer-promo__applied-info">
                        <span class="cart-drawer-promo__label">
                            <?= $isRomanian
                                ? 'Cod promoțional'
                                : 'Промокод' ?>
                        </span>

                        <strong data-cart-promo-code>
                            <?= htmlspecialchars(
                                $promoCode,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </strong>
                    </div>

                    <div class="cart-drawer-promo__applied-side">
                        <span
                            class="cart-drawer-promo__discount"
                            data-cart-promo-discount
                        >
                            −<?= mdl_format($promoDiscountTotal) ?>
                            <?= MDL ?>
                        </span>

                        <button
                            type="button"
                            class="cart-drawer-promo__remove"
                            data-cart-promo-remove
                            aria-label="<?= $isRomanian
                                ? 'Elimină codul promoțional'
                                : 'Удалить промокод' ?>"
                        >
                            <svg
                                width="18"
                                height="18"
                                viewBox="0 0 24 24"
                                fill="none"
                                aria-hidden="true"
                            >
                                <path
                                    d="M7 7L17 17M17 7L7 17"
                                    stroke="currentColor"
                                    stroke-width="1.4"
                                    stroke-linecap="round"
                                />
                            </svg>
                        </button>
                    </div>
                </div>

                <p class="cart-drawer-promo__applied-note">
                    <?= $isRomanian ? 'Cod promoțional aplicat' : 'Промокод применён' ?>
                </p>
                
                <?php if (
                    !empty($promoExcludedBrandTitles)
                ) : ?>
                
                    <p class="cart-drawer-promo__notice">
                        <?php if (
                            count($promoExcludedBrandTitles) === 1
                        ) : ?>
                
                            <?= $isRomanian
                                ? 'Codul promoțional nu se aplică brandului '
                                : 'Промокод не действует на бренд ' ?>
                
                        <?php else : ?>
                
                            <?= $isRomanian
                                ? 'Codul promoțional nu se aplică brandurilor '
                                : 'Промокод не действует на бренды ' ?>
                
                        <?php endif; ?>
                
                        <strong>
                            <?= htmlspecialchars(
                                implode(
                                    ', ',
                                    $promoExcludedBrandTitles
                                ),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </strong>.
                    </p>
                
                <?php endif; ?>

            <?php else : ?>

                <form
                    class="cart-drawer-promo__form"
                    data-cart-promo-form
                >
                    <?php if (!empty($matryoshka)) : ?>
                        <label class="cart-drawer-promo__caption" for="cart-drawer-promo-code">
                            <?= $isRomanian ? 'Cod promoțional' : 'Промокод' ?>
                        </label>
                    <?php endif; ?>
                    <div class="cart-drawer-promo__field">
                        <input
                            id="cart-drawer-promo-code"
                            type="text"
                            name="code"
                            class="cart-drawer-promo__input"
                            data-cart-promo-input
                            value="<?= htmlspecialchars(
                                $promoCode,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            placeholder="<?= $isRomanian
                                ? 'INTRODUCEȚI CODUL PROMOȚIONAL'
                                : 'ВВЕСТИ ПРОМОКОД' ?>"
                            autocomplete="off"
                            maxlength="64"
                        >

                        <button
                            type="submit"
                            class="cart-drawer-promo__submit"
                            data-cart-promo-submit
                            aria-label="<?= $isRomanian
                                ? 'Aplică codul promoțional'
                                : 'Применить промокод' ?>"
                        >
                            <span aria-hidden="true">→</span>
                        </button>
                    </div>

                    <p
                        class="cart-drawer-promo__error"
                        data-cart-promo-error
                        <?= $promoErrorMessage === ''
                            ? 'hidden'
                            : '' ?>
                    >
                        <?= htmlspecialchars(
                            $promoErrorMessage,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>
                </form>

            <?php endif; ?>

            <?php if (!empty($welcome_offer_timer) && strtoupper($promoCode) !== 'WELCOME18') : ?>
                <button type="button" class="cart-drawer-promo__welcome" data-cart-welcome-promo>
                    <?= $isRomanian ? 'Aplică −18% la prima comandă' : 'Применить −18% на первый заказ' ?>
                </button>
                <?php if ($promoApplied) : ?>
                    <p class="cart-drawer-promo__error" data-cart-promo-error hidden></p>
                <?php endif; ?>
            <?php endif; ?>
            <?php
            $excludedMatryoshkaBrands = $matryoshka['excluded_brands'] ?? array();
            $showNextTier = !empty($matryoshka['next']);
            $showMatryoshka = !empty($matryoshka);
            ?>
            <?php if ($showMatryoshka) : ?>
                <div class="cart-drawer-promo__matryoshka-note">
                    <div class="cart-drawer-promo__matryoshka-heading">
                        <span aria-hidden="true">%</span>
                        <strong>
                            <?= $isRomanian ? 'Reducere progresivă' : 'Матрёшка' ?>
                            <?php if ($discountChoice === 'matryoshka') : ?>
                                · <?= $isRomanian ? 'reducere' : 'скидка' ?> <?= html_escape((string) $matryoshka['percent']) ?>%
                            <?php endif; ?>
                        </strong>
                    </div>
                    <?php if ($showNextTier) :
                        $remaining = $matryoshka['next']['quantity'] - $matryoshka['quantity'];
                        $percent = $matryoshka['next']['percent'];
                        if ($remaining === 1) {
                            $message = sprintf(
                                $isRomanian
                                    ? 'Mai adăugați 1 produs și obțineți o reducere de %s%%.'
                                    : 'Добавьте ещё 1 товар — получите скидку %s%%.',
                                $percent
                            );
                        } else {
                            $message = sprintf(
                                $isRomanian
                                    ? 'Mai adăugați %d buc. din promoție pentru o reducere de %s%%.'
                                    : 'Добавьте ещё %d шт. из акции — скидка вырастет до %s%%.',
                                $remaining,
                                $percent
                            );
                        }
                    ?>
                        <p><?= html_escape($message) ?></p>
                    <?php elseif ($discountChoice === 'matryoshka') : ?>
                        <p><?= html_escape(sprintf(
                            $isRomanian ? 'Reducerea maximă de %s%% a fost aplicată.' : 'Применена максимальная скидка %s%%.',
                            $matryoshka['percent']
                        )) ?></p>
                    <?php endif; ?>
                    <?php if (in_array($discountChoice, array('promo', 'roulette'), true)) : ?>
                        <p><?= $isRomanian
                            ? 'Pentru această comandă se aplică reducerea selectată.'
                            : 'В этом заказе действует выбранная скидка. Скидки не суммируются.' ?></p>
                    <?php elseif (!$showNextTier && $discountChoice !== 'matryoshka') : ?>
                        <p><?= $isRomanian ? 'Reducerea se aplică produselor eligibile la preț întreg.' : 'Скидка применяется к подходящим товарам по полной цене.' ?></p>
                    <?php endif; ?>
                    <?php if (!empty($matryoshka['tiers'])) : ?>
                        <ol class="cart-drawer-promo__matryoshka-tiers" aria-label="<?= $isRomanian ? 'Trepte de reducere' : 'Ступени скидки' ?>">
                            <?php foreach ($matryoshka['tiers'] as $index => $tier) :
                                $quantity = (int) $tier['quantity'];
                                $nextTier = $matryoshka['tiers'][$index + 1] ?? null;
                                $reached = $quantity <= $matryoshka['quantity'];
                                $current = $reached && (!$nextTier || $nextTier['quantity'] > $matryoshka['quantity']);
                                $lineFilled = $nextTier && $nextTier['quantity'] <= $matryoshka['quantity'];
                                $lastDigit = $quantity % 10;
                                $lastTwoDigits = $quantity % 100;
                                $unit = $isRomanian
                                    ? ($quantity === 1 ? 'produs' : 'produse')
                                    : (($lastTwoDigits >= 11 && $lastTwoDigits <= 14) ? 'товаров'
                                        : ($lastDigit === 1 ? 'товар' : ($lastDigit >= 2 && $lastDigit <= 4 ? 'товара' : 'товаров')));
                            ?>
                                <li class="<?= $reached ? 'is-reached ' : '' ?><?= $current ? 'is-current ' : '' ?><?= $lineFilled ? 'is-line-filled' : '' ?>" <?= $current ? 'aria-current="step"' : '' ?>>
                                    <span><?= html_escape((string) $tier['percent']) ?>%</span>
                                    <small><?= $quantity ?> <?= $unit ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                    <?php if ($excludedMatryoshkaBrands) : ?>
                        <div class="cart-drawer-promo__matryoshka-exclusions">
                            <?php foreach ($excludedMatryoshkaBrands as $brand) : ?>
                                <p><?= html_escape(sprintf(
                                    $isRomanian ? '%s nu participă la reducerea progresivă.' : '%s не участвует в «Матрёшке».',
                                    $brand
                                )) ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <span
                class="cart-drawer__halloween-bats"
                aria-hidden="true"
            ></span>
        </section>

        <section class="cart-drawer-summary">
            <h3 class="cart-drawer-summary__title">
                <?= $isRomanian
                    ? 'Suma comenzii'
                    : 'Сумма заказа' ?>
            </h3>

            <div class="cart-drawer-summary__rows">
                <div class="cart-drawer-summary__row">
                    <span>
                        <?= $isRomanian
                            ? 'Produse'
                            : 'Товары' ?>
                        ·
                        <span data-cart-summary-count>
                            <?= $totalItems ?>
                        </span>
                    </span>

                   <span data-cart-summary-products>
                    <?= mdl_format($productsTotal) ?>
                    <?= MDL ?>
                </span>
                </div>

                <?php if ($productDiscountTotal > 0) : ?>
                    <div
                        class="
                            cart-drawer-summary__row
                            cart-drawer-summary__row--discount
                        "
                    >
                        <span>
                            <?= $isRomanian
                                ? 'Reducere'
                                : 'Скидка' ?>
                        </span>

                        <span data-cart-summary-discount>
                            −<?= mdl_format($productDiscountTotal) ?>
                            <?= MDL ?>
                        </span>
                    </div>
                <?php endif; ?>

                <div
                    class="
                        cart-drawer-summary__row
                        cart-drawer-summary__row--promo
                    "
                    data-cart-summary-promo-wrap
                    <?= $promoDiscountTotal <= 0
                        ? 'hidden'
                        : '' ?>
                >
                    <span>
                        <?= htmlspecialchars($selectedDiscountLabel, ENT_QUOTES, 'UTF-8') ?>

                        <span data-cart-summary-promo-code>
                            <?= htmlspecialchars(
                                $selectedDiscountCode,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </span>
                    </span>

                    <span data-cart-summary-promo>
                        −<?= mdl_format($promoDiscountTotal) ?>
                        <?= MDL ?>
                    </span>
                </div>

                <div
                    class="cart-drawer-summary__row cart-drawer-summary__row--delivery"
                >
                    <span>
                        <?= $isRomanian
                            ? 'Livrare'
                            : 'Доставка' ?>
                    </span>

                    <span
                        class="cart-drawer__halloween-summary-cat"
                        aria-hidden="true"
                    ></span>

                    <span
                        data-cart-summary-delivery
                    >
                        <?php if (
                            $deliveryPrice > 0
                        ) : ?>
                            <?= mdl_format($deliveryPrice) ?>
                            <?= MDL ?>
                        <?php else : ?>
                            <?= $isRomanian
                                ? 'Gratuit'
                                : 'Бесплатно' ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>

            <div class="cart-drawer-summary__total">
                <span>
                    <?= $isRomanian
                        ? 'Total'
                        : 'Итого' ?>
                </span>

                <strong data-cart-summary-total>
                    <?= mdl_format($finalTotal) ?>
                    <?= MDL ?>
                </strong>
            </div>

            <?php if (
                !empty($client_info)
                && !$is_b2b
                && $bonus_total > 0
            ) : ?>

                <p class="cart-drawer-summary__bonus">
                    <?= $isRomanian
                        ? 'Veți primi'
                        : 'Будет начислено' ?>

                    +<?= number_format(
                        $bonus_total,
                        0,
                        '.',
                        ' '
                    ) ?>

                    <?= $isRomanian
                        ? 'bonusuri'
                        : 'бонусов' ?>
                </p>

            <?php endif; ?>

            <?php if (
                empty($client_info)
            ) : ?>
                <p class="cart-drawer-summary__login">
                    <?= $isRomanian
                        ? 'Autentificați-vă pentru a primi bonusuri.'
                        : 'Войдите в аккаунт, чтобы получать бонусы.' ?>
                </p>
            <?php endif; ?>

            <?php if ($boxRaffle) : ?>
                <section class="cart-drawer-raffle-rules" id="cart-drawer-raffle-rules"
                    data-cart-raffle-rules-panel aria-labelledby="cart-raffle-rules-title" hidden>
                    <button type="button" class="cart-drawer-raffle-rules__back" data-cart-raffle-rules-back>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M19 12H5m0 0 6-6m-6 6 6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <?= $isRomanian ? 'Înapoi' : 'Назад' ?>
                    </button>
                    <button type="button" class="cart-drawer-raffle-rules__close" data-cart-drawer-close
                        aria-label="<?= $isRomanian ? 'Închide coșul' : 'Закрыть корзину' ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 5 19 19M19 5 5 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <div class="cart-drawer-raffle-rules__content">
                        <h2 id="cart-raffle-rules-title"><?= $isRomanian ? 'Cum participați la tombolă' : 'Как участвовать в розыгрыше' ?></h2>
                        <p class="cart-drawer-raffle-rules__intro"><?= $isRomanian
                            ? 'Adăugați produse în coș în valoare de cel puțin ' . mdl_format($boxRaffle['min_total']) . ' MDL pentru a îndeplini condiția de participare la tombola pentru cutia cadou.'
                            : 'Соберите корзину на сумму от ' . mdl_format($boxRaffle['min_total']) . ' MDL, чтобы выполнить условие участия в розыгрыше подарочного бокса.' ?></p>

                        <div class="cart-drawer-raffle-rules__hero">
                            <span class="cart-drawer-raffle-rules__gift" aria-hidden="true">
                                <svg width="72" height="72" viewBox="0 0 32 32" fill="none">
                                    <path d="M5 14h22v14H5zM3 10h26v5H3z" fill="#111"/>
                                    <path d="M14 10h4v18h-4z" fill="#D41E3B"/>
                                    <path d="M16 10c-8 0-9-5-6-6 3-1 6 6 6 6Zm0 0c8 0 9-5 6-6-3-1-6 6-6 6Z" stroke="#111" stroke-width="2"/>
                                </svg>
                            </span>
                            <div>
                                <h3><?= $isRomanian ? 'Șansa de a câștiga o cutie cadou' : 'Шанс выиграть подарочный бокс' ?></h3>
                                <p><?= $isRomanian
                                    ? 'Îndepliniți condițiile campaniei și obțineți șansa de a participa la tombolă.'
                                    : 'Выполните условия акции и получите возможность участвовать в розыгрыше.' ?></p>
                            </div>
                        </div>

                        <ol class="cart-drawer-raffle-rules__steps">
                            <li><span aria-hidden="true">01</span><div><h3><?= $isRomanian ? 'Adăugați produse în coș' : 'Добавьте товары в корзину' ?></h3><p><?= $isRomanian ? 'Alegeți orice produse eligibile.' : 'Выбирайте любые подходящие товары.' ?></p></div></li>
                            <li><span aria-hidden="true">02</span><div><h3><?= $isRomanian ? 'Atingeți suma de ' : 'Достигните суммы ' ?><?= mdl_format($boxRaffle['min_total']) ?> MDL</h3><p><?= $isRomanian ? 'Urmăriți progresul în partea de sus a coșului.' : 'Следите за прогрессом в верхней части корзины.' ?></p></div></li>
                            <li><span aria-hidden="true">03</span><div><h3><?= $isRomanian ? 'Participați la tombolă' : 'Участвуйте в розыгрыше' ?></h3><p><?= $isRomanian
                                ? 'Câștigătorii sunt stabiliți conform regulamentului. Primirea cadoului nu este garantată.'
                                : 'Победителя определят по правилам акции. Получение подарка не гарантируется.' ?></p></div></li>
                        </ol>
                        <p class="cart-drawer-raffle-rules__note"><?= nl2br(html_escape($boxRaffle[$isRomanian ? 'rules_ro' : 'rules_ru'])) ?></p>
                    </div>
                </section>
            <?php endif; ?>

           <a
                href="/<?= $lclang ?>/<?= $menu['all'][19]->uri ?>"
                class="cart-drawer-summary__checkout"
                data-cart-checkout
            >
                <?= $isRomanian
                    ? 'Continuă spre finalizarea comenzii'
                    : 'Перейти к оформлению заказа' ?>
            </a>
        </section>

    </div>

<?php endif; ?>
