<?php
require_once APPPATH . 'helpers/matryoshka_storefront_helper.php';
$productTitle = preg_replace(
    '/\s+/u',
    ' ',
    trim(
        html_entity_decode(
            $item->title,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        )
    )
);

$productImage = newthumbs($item->img, 'products', 800, 800, 'home-800', 0);

if (client_uses_wholesale_prices()) {
    $productPrice = mdl_format($item->priceWH) . ' ' . MDL;
} elseif (!empty($item->discount_price)) {
    $productPrice = mdl_format($item->discount_price) . ' ' . MDL;
} else {
    $productPrice = mdl_format($item->price) . ' ' . MDL;
}
?>

<?php if (client_uses_wholesale_prices()) { ?>
<div
    class="products-colection__product
        <?php if (empty($item->stockWH)) { ?>stock_off<?php } ?>"
    data-prod_id="<?= (int) $item->id ?>"
    data-product-image="<?= htmlspecialchars(
        $productImage,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    data-product-brand="<?= htmlspecialchars(
        $item->brand_title,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    data-product-name="<?= htmlspecialchars(
        $productTitle,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    data-product-variant=""
    data-product-price="<?= htmlspecialchars(
        $productPrice,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
>
        <a
            href="/<?= $lclang ?>/<?= $menu['all'][3]->uri ?>/<?= $item->cat_uri ?>/<?= $item->uri ?>"
            class="products-colection__image"
        >
            <picture>
                <source
                    srcset="<?= $productImage ?>"
                    type="image/webp"
                >

                <img
                    src="<?= $productImage ?>"
                    alt="<?= htmlspecialchars(
                        $productTitle,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    loading="lazy"
                    decoding="async"
                >
            </picture>
        </a>
        <div class="products-colection__body">
            <div class="products-colection__info">
                <div class="products-colection__head">
                    <p class="products-colection__brand"><?= $item->brand_title ?></p>
                    <div class="products-colection__modification">
                        <?php if (!empty($item->is_new)) { ?>
                            <p class="products-colection__modification_new"><?= PRODUCTS_NEW ?></p>
                        <?php } ?>
                        <?php if (!empty($item->best_selling)) { ?>
                            <p class="products-colection__modification_hit"><?= PRODUCTS_HIT ?></p>
                        <?php } ?>
                    </div>
                </div>
                <a href="/<?= $lclang ?>/<?= $menu['all'][3]->uri ?>/<?= $item->cat_uri ?>/<?= $item->uri ?>" class="products-colection__name"><?= $item->title ?></a>

                <div class="products-colection__price price-products-colection">
                    <span class="price-products-colection__value"><?= mdl_format($item->priceWH) ?> <?= MDL ?></span>
                </div>
            </div>
        </div>
    </div>
<?php }else{ ?>
<div
    class="products-colection__product
        b2c-product-card
        <?php if (empty($item->stock)) { ?>stock_off<?php } ?>"
    data-prod_id="<?= (int) $item->id ?>"
    data-product-image="<?= htmlspecialchars(
        $productImage,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    data-product-brand="<?= htmlspecialchars(
        $item->brand_title,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    data-product-name="<?= htmlspecialchars(
        $productTitle,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    data-product-variant=""
    data-product-price="<?= htmlspecialchars(
        $productPrice,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
>
    <a
        href="/<?= $lclang ?>/<?= $menu['all'][3]->uri ?>/<?= $item->cat_uri ?>/<?= $item->uri ?>"
        class="products-colection__image"
    >
        <picture>
            <source
                srcset="<?= $productImage ?>"
                type="image/webp"
            >

            <img
                src="<?= $productImage ?>"
                alt="<?= htmlspecialchars(
                    $productTitle,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                loading="lazy"
                decoding="async"
            >
        </picture>
    </a>
    <div class="products-colection__body">
        <div class="products-colection__info">
            <div class="products-colection__head">
                <p class="products-colection__brand"><?= $item->brand_title ?></p>
                <div class="products-colection__modification">
                    <?php if (!empty($item->is_new)) { ?>
                        <p class="products-colection__modification_new"><?= PRODUCTS_NEW ?></p>
                    <?php } ?>
                    <?php if (!empty($item->discount_price)) { ?>
                        <p class="products-colection__modification_sale"><?= PRODUCTS_SALE ?></p>
                    <?php } ?>
                    <?php if (!empty($item->best_selling)) { ?>
                        <p class="products-colection__modification_hit"><?= PRODUCTS_HIT ?></p>
                    <?php } ?>
                </div>
            </div>
            <a href="/<?= $lclang ?>/<?= $menu['all'][3]->uri ?>/<?= $item->cat_uri ?>/<?= $item->uri ?>"
               class="products-colection__name"><?= $item->title ?></a>

            <?php $matryoshkaCard = matryoshka_card_preview($item, (float) ($item->price ?? 0), (float) ($item->discount_price ?? 0), !empty($item->stock), client_uses_wholesale_prices()); ?>
            <?php if ($matryoshkaCard) { ?>
                <?php matryoshka_card_price($matryoshkaCard, $item->price, $lclang); ?>
            <?php } elseif (!empty($item->discount_price)) { ?>
                <div class="products-colection__price price-products-colection">
                    <span class="price-products-colection__value"><?= mdl_format($item->discount_price) ?> <?= MDL ?></span>
                    <span class="price-products-colection__old"><?= mdl_format($item->price) ?> <?= MDL ?></span>
                </div>
            <?php } else { ?>
                <div class="products-colection__price price-products-colection">
                    <span class="price-products-colection__value"><?= mdl_format($item->price) ?> <?= MDL ?></span>
                </div>
            <?php } ?>
            <?php matryoshka_card_offer($item, (float) ($item->price ?? 0), (float) ($item->discount_price ?? 0), !empty($item->stock), $lclang, client_uses_wholesale_prices()); ?>
        </div>
    </div>
</div>
<?php } ?>
