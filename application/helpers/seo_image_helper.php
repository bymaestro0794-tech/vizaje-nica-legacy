<?php
defined('BASEPATH') or exit('No direct script access allowed');

if (!function_exists('vn_resolve_og_image')) {
    function vn_resolve_og_image($image, $width = null, $height = null)
    {
        $image = trim((string) $image);
        $path = $image === '' ? '' : (string) parse_url($image, PHP_URL_PATH);
        $basename = strtolower(basename($path));
        $legacyDefault = $image === ''
            || in_array(strtolower($path), array(
                '/app/img/fav_icon.png',
                '/app/img/no-image/no_image-og.webp',
                '/app/img/no-image/product-no-image.png',
                '/public/i/no_image_214_51_og214x51x1.jpg',
            ), true)
            || (strpos(strtolower($path), '/public/i/') === 0
                && (preg_match('/^no_image_[a-z0-9_]+\.jpe?g$/i', $basename)
                    || $basename === 'og_img.png'));

        if ($legacyDefault) {
            return array('path' => '/app/img/vizaje-nica-og-hd-2400.jpg', 'width' => 2400, 'height' => 1260);
        }

        return array('path' => $image, 'width' => $width, 'height' => $height);
    }
}
