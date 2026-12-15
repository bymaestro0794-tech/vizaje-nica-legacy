<?php
defined('BASEPATH') or exit('No direct script access allowed');

function matryoshka_storefront_offer($product)
{
    if (!empty($_SESSION['isb2b']) || client_uses_wholesale_prices()) {
        return null;
    }
    $ci =& get_instance();
    $ci->load->model('matryoshka_model');
    return $ci->matryoshka_model->getStorefrontOffer(
        (int) ($product->id ?? 0),
        (int) ($product->brand_id ?? $product->storefront_brand_id ?? 0),
        (int) ($product->category_id ?? $product->storefront_category_id ?? 0)
    );
}

function matryoshka_card_preview($product, $price, $discountPrice, $inStock, $isB2B)
{
    if ($isB2B || !$inStock || ($discountPrice > 0 && ceil($discountPrice) < ceil($price))) {
        return null;
    }
    $settings = matryoshka_storefront_offer($product);
    if (!$settings) {
        return null;
    }
    $offer = Matryoshka_model::storefrontPreview($settings, $price, $discountPrice, $inStock);
    return $offer;
}

function matryoshka_card_offer($product, $price, $discountPrice, $inStock, $language, $isB2B)
{
    $offer = matryoshka_card_preview($product, $price, $discountPrice, $inStock, $isB2B);
    if (!$offer) {
        return;
    }
    $ro = $language === 'ro';
    ?>
    <div class="matryoshka-card-offer">
        <strong class="matryoshka-card-offer__badge"><?= $ro ? 'Matryoshka' : 'Матрёшка' ?> −<?= (float) $offer['percent'] ?>%</strong>
        <span class="matryoshka-card-offer__condition">
            <?= $ro ? 'de la ' : 'от ' ?><?= (int) $offer['quantity'] ?> <?= $ro ? 'buc.' : 'шт.' ?>
            <?php if ($offer['percent'] >= 20 || $offer['quantity'] === 1) : ?>
                · <?= $ro ? 'de la ' : 'от ' ?><b><?= mdl_format($offer['price']) ?> <?= MDL ?></b>
            <?php endif; ?>
        </span>
    </div>
    <?php
}

function matryoshka_card_price($offer, $price, $language)
{
    $condition = ($language === 'ro' ? 'de la ' : 'от ') . (int) $offer['minimum']['quantity'] . ($language === 'ro' ? ' buc.' : ' шт.');
    echo '<div class="price-product__prices matryoshka-conditional-price" title="' . html_escape($condition) . '">';
    echo '<span class="price-product__value">' . ($language === 'ro' ? 'de la ' : 'от ') . mdl_format($offer['minimum_price']) . ' ' . MDL . '</span>';
    echo '<del class="price-product__old">' . mdl_format($price) . ' ' . MDL . '</del></div>';
}

function matryoshka_min_condition($offer, $preview, $language)
{
    if (!$offer) {
        return;
    }
    $quantity = (int) $offer['minimum']['quantity'];
    ?>
    <small class="matryoshka-min-condition" data-matryoshka-min-condition <?= !$preview ? 'hidden' : '' ?>>
        <?= $language === 'ro' ? 'Cu Matryoshka, de la ' : 'С «Матрёшкой» от ' ?><?= $quantity ?><?= $language === 'ro' ? ' produse eligibile' : ' подходящих товаров' ?>
    </small>
    <?php
}

function matryoshka_product_banner($offer, $preview, $price, $language)
{
    if (!$offer) {
        return;
    }
    $ro = $language === 'ro';
    ?>
    <div class="matryoshka-product-offer" data-matryoshka-preview <?= !$preview ? 'hidden' : '' ?>>
        <strong><?= $ro ? 'Matryoshka' : 'Матрёшка' ?> −<?= (float) $offer['percent'] ?>%</strong>
        <span><?= $ro ? 'Reducerea maximă de la ' : 'Максимальная скидка от ' ?><?= (int) $offer['quantity'] ?><?= $ro ? ' produse eligibile' : ' подходящих товаров' ?></span>
        <?php if ($offer['percent'] >= 20 || $offer['quantity'] === 1) : ?>
            <span class="matryoshka-offer-prices">
                <?= $ro ? 'de la ' : 'от ' ?><b data-matryoshka-price><?= mdl_format($preview['price'] ?? 0) ?> <?= MDL ?></b>
            </span>
        <?php endif; ?>
    </div>
    <?php
}
