<?php
define('BASEPATH', __DIR__);
chdir(__DIR__ . '/..');
require 'application/helpers/mine_helper.php';
require 'application/helpers/seo_image_helper.php';

function check_product_image($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$fallback = '/app/img/no-image/product-no-image.png';
foreach (array('products', 'products_variable_img') as $directory) {
    check_product_image(newthumbs('', $directory) === $fallback, 'Empty product image');
    check_product_image(newthumbs('missing-test-image.jpg', $directory, 800, 800) === $fallback, 'Missing product image');
}
check_product_image(is_file(ltrim($fallback, '/')), 'Missing fallback asset');
check_product_image(getimagesize(ltrim($fallback, '/'))['mime'] === 'image/png', 'Invalid fallback asset');
check_product_image(vn_resolve_og_image($fallback)['path'] === '/app/img/vizaje-nica-og-hd-2400.jpg', 'Placeholder must not be used as OG image');
echo "Product fallback checks passed\n";
