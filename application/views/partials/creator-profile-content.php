<?php defined('BASEPATH') or exit('No direct script access allowed');
$ro = ($lclang ?? 'ru') === 'ro';
$catalogPath = $catalog_path ?? ($ro ? '/catalog' : '/ru/katalog');
?>
<header class="creator-storefront__header">
    <?php if ($public_creator['photo_url'] !== '') : ?>
        <img class="creator-storefront__avatar" src="<?= html_escape($public_creator['photo_url']) ?>" alt="" referrerpolicy="no-referrer">
    <?php endif; ?>
    <h1><?= html_escape($public_creator['display_name']) ?></h1>
    <?php if ($public_creator['description'] !== '') : ?><p><?= nl2br(html_escape($public_creator['description'])) ?></p><?php endif; ?>
    <?php if ($public_creator['instagram_url'] !== '') : ?>
        <a href="<?= html_escape($public_creator['instagram_url']) ?>" target="_blank" rel="noopener noreferrer">Instagram ↗</a>
    <?php endif; ?>
</header>
<section aria-labelledby="creator-picks-title">
    <h2 id="creator-picks-title"><?= $ro ? 'Produse din videoclipurile mele' : 'Товары из моих видео' ?></h2>
    <?php if (!$public_collections) : ?>
        <p><?= $ro ? 'Colecțiile vor apărea aici.' : 'Здесь появятся подборки.' ?></p>
    <?php endif; ?>
    <?php foreach ($public_collections as $collection) : ?>
        <details class="creator-storefront__collection" id="collection-<?= (int) $collection['id'] ?>" data-creator-collection-id="<?= (int) $collection['id'] ?>">
            <summary class="creator-storefront__collection-head">
                <?php if ($collection['cover_url'] !== '') : ?>
                    <img class="creator-storefront__cover" src="<?= html_escape($collection['cover_url']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer">
                <?php endif; ?>
                <div>
                    <?php if (!empty($collection['pinned'])) : ?><small><?= $ro ? 'Fixată' : 'Закреплено' ?></small><?php endif; ?>
                    <h3><?= html_escape($collection['title']) ?></h3>
                </div>
            </summary>
            <?php if ($collection['video_url'] !== '') : ?>
                <p><a href="<?= html_escape($collection['video_url']) ?>" target="_blank" rel="noopener noreferrer"><?= $ro ? 'Vezi videoclipul' : 'Смотреть ролик' ?> ↗</a></p>
            <?php endif; ?>
            <ul class="creator-storefront__products">
                <?php foreach (json_decode($collection['product_ids'], true) ?: array() as $productId) :
                    $product = $public_products[(int) $productId] ?? null;
                    if (!$product || !$product['category_uri'] || !$product['uri']) continue;
                    $url = $catalogPath . '/' . rawurlencode($product['category_uri']) . '/' . rawurlencode($product['uri']);
                    ?>
                    <li><a href="<?= html_escape($url) ?>" data-creator-product-id="<?= (int) $productId ?>">
                        <?php if ($product['img']) : ?><img src="<?= html_escape(newthumbs($product['img'], 'products', 400, 400, 'creator-profile-400', 0)) ?>" alt="" loading="lazy"><?php endif; ?>
                        <strong><?= html_escape($product['title']) ?></strong>
                        <?php $price = (float) ($product['discount_price'] ?: $product['price']); ?>
                        <?php if ($price > 0) : ?><span><?= html_escape(mdl_format($price)) ?> MDL</span><?php endif; ?>
                        <?php if ((int) $product['on_stock'] <= 0) : ?>
                            <small><?= $ro ? 'Stoc epuizat' : 'Нет в наличии' ?></small>
                        <?php endif; ?>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endforeach; ?>
</section>
