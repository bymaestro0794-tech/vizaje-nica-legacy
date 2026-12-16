<?php
$socialConfirmRequested = ($_GET['social_confirm'] ?? '') === '1';
if ($socialConfirmRequested) {
    $this->output->set_header('Cache-Control: no-store, private');
    $this->output->set_header('X-Robots-Tag: noindex');
}
?>
<!DOCTYPE html>
<html lang="<?= $lclang ?>">

<head>
<style>
    [data-vn-modal][hidden],
    [data-vn-modal-content][hidden] { display: none !important; }
    /* Keep closed storefront overlays out of the first paint while their CSS loads. */
    :where(
        [data-auth-drawer],
        [data-cart-drawer],
        [data-cart-action-sheet],
        [data-product-quick-view],
        [data-cookie-panel],
        #vnCartAdded,
        #vnRemoveModal
    ):not(.is-open) {
        position: fixed;
        visibility: hidden;
        pointer-events: none;
    }
</style>
<?php
$escapeMeta = static function ($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
};

$metaTitle =
    !empty($meta_title)
        ? trim((string) $meta_title)
        : (!empty($page_title)
            ? trim((string) $page_title)
            : 'Vizaje-Nica');

$metaDescription =
    !empty($description_for_layout)
        ? trim(
            (string) $description_for_layout
        )
        : '';

$metaKeywords =
    !empty($keywords_for_layout)
        ? trim(
            (string) $keywords_for_layout
        )
        : '';

$metaOgTitle =
    !empty($otitle)
        ? trim((string) $otitle)
        : $metaTitle;

$metaOgType =
    !empty($og_type)
        ? (string) $og_type
        : 'website';

$metaOgUrl =
    !empty($og_url)
        ? (string) $og_url
        : (
            !empty($canonical_url)
                ? (string) $canonical_url
                : (string) $without_get_url
        );

$this->load->helper('seo_image');
$ogImage = vn_resolve_og_image($og_img ?? null, $og_img_width ?? null, $og_img_height ?? null);
$og_img = $ogImage['path'];
$og_img_width = $ogImage['width'];
$og_img_height = $ogImage['height'];
$metaOgImage = '';

if (!empty($og_img)) {
    $metaOgImage =
        preg_match(
            '#^https?://#i',
            $og_img
        )
            ? $og_img
            : $site_url
                . '/'
                . ltrim(
                    $og_img,
                    '/'
                );
}

$metaOgImageType = 'image/jpeg';

if ($metaOgImage !== '') {
    $ogImagePath =
        parse_url(
            $metaOgImage,
            PHP_URL_PATH
        );

    $ogImageExtension =
        strtolower(
            pathinfo(
                $ogImagePath,
                PATHINFO_EXTENSION
            )
        );

    switch ($ogImageExtension) {
        case 'webp':
            $metaOgImageType =
                'image/webp';
            break;

        case 'png':
            $metaOgImageType =
                'image/png';
            break;

        case 'jpg':
        case 'jpeg':
        default:
            $metaOgImageType =
                'image/jpeg';
            break;
    }
}
?>

    <meta charset="utf-8">

    <?php if (!empty($meta_robots)) : ?>
        <meta name="robots" content="<?= $escapeMeta($meta_robots) ?>">
    <?php endif; ?>

    <title><?= $escapeMeta(
        $metaTitle
    ) ?></title>

    <?php if (
        $metaDescription !== ''
    ) : ?>
        <meta
            name="description"
            content="<?= $escapeMeta(
                $metaDescription
            ) ?>"
        >
    <?php endif; ?>

    <?php if (
        $metaKeywords !== ''
    ) : ?>
        <meta
            name="keywords"
            content="<?= $escapeMeta(
                $metaKeywords
            ) ?>"
        >
    <?php endif; ?>

    <!-- Canonical -->

    <?php if (
        !empty($canonical_url)
    ) : ?>
        <link
            rel="canonical"
            href="<?= $escapeMeta(
                $canonical_url
            ) ?>"
        >
    <?php endif; ?>

    <!-- Alternate languages -->

    <?php if (
        !empty($hreflang_urls)
        && is_array($hreflang_urls)
    ) : ?>

        <?php foreach (
            $hreflang_urls
            as $hreflang => $hreflangUrl
        ) : ?>

            <link
                rel="alternate"
                hreflang="<?= $escapeMeta(
                    $hreflang
                ) ?>"
                href="<?= $escapeMeta(
                    $hreflangUrl
                ) ?>"
            >

        <?php endforeach; ?>

    <?php endif; ?>

    <!-- Open Graph -->
    
    <meta
        property="og:type"
        content="<?= $escapeMeta(
            $metaOgType
        ) ?>"
    >

    <meta
        property="og:title"
        content="<?= $escapeMeta(
            $metaOgTitle
        ) ?>"
    >

    <?php if (
        $metaDescription !== ''
    ) : ?>
        <meta
            property="og:description"
            content="<?= $escapeMeta(
                $metaDescription
            ) ?>"
        >
    <?php endif; ?>

    <meta
        property="og:url"
        content="<?= $escapeMeta(
            $metaOgUrl
        ) ?>"
    >

    <?php if (
        $metaOgImage !== ''
    ) : ?>

        <meta
            property="og:image"
            content="<?= $escapeMeta(
                $metaOgImage
            ) ?>"
        >

        <meta
            property="og:image:secure_url"
            content="<?= $escapeMeta(
                $metaOgImage
            ) ?>"
        >

        <meta
            property="og:image:type"
            content="<?= $escapeMeta(
                $metaOgImageType
            ) ?>"
        >

        <?php if (
            !empty($og_img_width)
        ) : ?>
            <meta
                property="og:image:width"
                content="<?= (int) $og_img_width ?>"
            >
        <?php endif; ?>

        <?php if (
            !empty($og_img_height)
        ) : ?>
            <meta
                property="og:image:height"
                content="<?= (int) $og_img_height ?>"
            >
        <?php endif; ?>

    <?php endif; ?>

    <?php if (
        !empty($breadcrumb_schema)
        && is_array($breadcrumb_schema)
    ) : ?>
        <script type="application/ld+json">
<?= json_encode(
    $breadcrumb_schema,
    JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES
    | JSON_PRETTY_PRINT
    | JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT
) ?>
        </script>
    <?php endif; ?>

    <?php if (
    !empty($product_schema_graph)
    && is_array($product_schema_graph)
) : ?>

    <script type="application/ld+json">
<?= json_encode(
    $product_schema_graph,
    JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES
    | JSON_PRETTY_PRINT
    | JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT
) ?>
    </script>

<?php endif; ?>

    <?php if (
    !empty($organization_schema)
    && is_array($organization_schema)
) : ?>

    <script type="application/ld+json">
<?= json_encode(
    $organization_schema,
    JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES
    | JSON_PRETTY_PRINT
    | JSON_HEX_TAG
) ?>
    </script>

<?php endif; ?>


<?php if (
    !empty($website_schema)
    && is_array($website_schema)
) : ?>

    <script type="application/ld+json">
<?= json_encode(
    $website_schema,
    JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES
    | JSON_PRETTY_PRINT
    | JSON_HEX_TAG
) ?>
    </script>

<?php endif; ?>

    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
<link
    rel="apple-touch-icon"
    sizes="180x180"
    href="/apple-touch-icon.png"
>

<link
    rel="icon"
    type="image/png"
    sizes="32x32"
    href="/favicon-32x32.png"
>

<link
    rel="icon"
    type="image/png"
    sizes="16x16"
    href="/favicon-16x16.png"
>

<link
    rel="manifest"
    href="/site.webmanifest"
>

<link
    rel="shortcut icon"
    href="/favicon.ico"
>

<?php

if (!function_exists('asset_url')) {
    function asset_url(string $path): string
    {
        $path = ltrim($path, '/');
        $assetPath = parse_url($path, PHP_URL_PATH);
        $assetPath = ltrim(
            is_string($assetPath) && $assetPath !== ''
                ? $assetPath
                : $path,
            '/'
        );
        $path = $assetPath;
        $absolutePath = FCPATH . $assetPath;

        /*
         * Версия меняется только после физического изменения файла.
         * Благодаря этому браузер и Cloudflare не отдают старый CSS/JS.
         */
        $version = file_exists($absolutePath)
            ? filemtime($absolutePath)
            : 'missing';

        return '/' . $path . '?v=' . $version;
    }
}

/*
 * CSS, необходимый на каждой странице.
 */
$criticalCss = [
    'app/css/style/01-base.css',
    'app/css/style/31-product-card-options.css',
    'app/css/style/02-cookie.css',
    'app/css/style/03-header.css?v=20261201-language-toggle',
    'static/assets/global/plugins/simple-line-icons/simple-line-icons.min.css',
    'app/css/style/04-footer.css',
    'app/css/style/41-footer-layout.css',
    'app/css/style/05-breadcrumbs.css',
    'app/css/style/16-legacy-overrides.css',
    'app/css/style/17-interactions.css',
    'app/css/style/18-loader.css',
    'app/css/style/37-seasonal-themes.css',
    'app/css/style/40-modal-shell.css',
];

/*
 * Стили скрытых drawer/modal/widget-компонентов не должны блокировать
 * первый рендер. Они всё равно загружаются до взаимодействия пользователя.
 */
$deferredCss = [
    'app/css/style/02-overlays-auth-map.css',
    'app/css/style/23-notifications.css',
    'app/css/style/24-cart-drawer.css',
    'app/css/style/25-auth-drawer.css',
    'app/css/style/26-cookie-consent-panel.css',
    'app/css/style/27-quick-view.css',
    'app/css/style/32-welcome-offer.css',
    'app/css/style/33-chat-widget.css',
    'app/css/style/34-roulette-wheel.css',
    'app/css/style/35-telegram-support.css',
    'app/css/style/36-site-dialogs.css',
];
if (!empty($client_info->id)) {
    $deferredCss[] = 'app/css/style/38-creator-widget.css';
}

/*
 * CSS конкретной страницы.
 */
$pageCss = [];

/* Shared public B2C component layer. Admin and B2B use other layouts. */
$b2cCss = [
    'app/css/b2c/tokens.css',
    'app/css/b2c/components.css',
    'app/css/b2c/product-card.css',
];

$currentView = trim((string) ($inner_view ?? ''), '/');
$isCreatorApplicationPage = $currentView === 'pages/creator_program/application';
$isOrderSuccessPage = in_array($currentView, ['pages/cart/success', 'pages/creator_program/success'], true);
$isTicketRevealPage = $currentView === 'pages/raffle/ticket-reveal';
$rouletteExcludedViews = array(
    'pages/cart/checkout',
    'pages/cart/success',
    'pages/creator_program/success',
    'pages/cart/error',
    'pages/account/login',
    'pages/account/registration',
    'pages/account/reset_password',
);
$rouletteShouldRender = !empty($client_info->id)
    && !in_array($currentView, $rouletteExcludedViews, true)
    && !$isCreatorApplicationPage;

switch ($currentView) {
    case 'pages/creator_program/application':
        $pageCss[] = 'app/css/pages/creator-application.css';
        break;
    case 'pages/creator_program/profile':
        $pageCss[] = 'app/css/pages/creator-profile.css';
        break;
    case 'pages/main/index':
	$pageCss[] = '/app/css/pages/home/home.css?v=20261201-hero-dots';
	$pageCss[] = '/app/css/pages/home/catalog-slider-card.css?v=20261022-catalog-cards';
        break;
    case 'pages/beauty_selections/index':
    case 'pages/beauty_selections/item':
        $pageCss[] = 'app/css/style/19-articles.css';
        $pageCss[] = '/app/css/pages/beauty-selections.css?v=20261023-5';
        break;
    case 'pages/main/contacts':
        $pageCss[] = 'app/css/style/22-contactpage.css';
        break;
    case 'pages/articles/index':
	    $pageCss[] = 'app/css/style/19-articles.css';
	    break;
    case 'pages/articles/items':
	    $pageCss[] = 'app/css/style/19-articles.css';
	    break;
	case 'pages/articles/blog_item':
	    $pageCss[] = 'app/css/style/19-articles.css';
	    break;

    case 'pages/cart/index':
        $pageCss[] = 'app/css/style/08-cart.css';
        break;

    case 'pages/cart/checkout':
        $pageCss[] = 'app/css/style/09-checkout.css';
        $pageCss[] = 'app/css/style/28-pickup.css';
        break;

    case 'pages/catalog/item':
        $pageCss[] = '/app/css/pages/home/product-card.css';
        $pageCss[] = '/app/css/pages/home/products.css';
        $pageCss[] = '/app/css/pages/home/product-tabs.css';
        $pageCss[] = 'app/css/style/07-product-page.css';
        break;
    
    case 'pages/certificates/index':
        $pageCss[] = 'app/css/pages/01-certificates.css';
        break;
    
    case 'pages/certificat/index':
        $pageCss[] = 'app/css/pages/certificate-builder.css';
        break;

    case 'pages/gift_card/index':
        $pageCss[] = 'app/css/pages/gift-card.css';
        break;
    
    case 'pages/errors/404':
        $pageCss[] = 'app/css/pages/02-notfound.css';
        break; 

    case 'pages/catalog/wishlist':
        $pageCss[] = 'app/css/style/26-wishlist.css';

        break;

    case 'pages/catalog/index':
    case 'pages/catalog/mobile_categories':
    case 'pages/catalog/category':
    case 'pages/catalog/best_sellers':
    case 'pages/catalog/hits':
    case 'pages/catalog/new_products':
    case 'pages/catalog/search':
    case 'pages/catalog/brand':
        if ($currentView === 'pages/catalog/best_sellers') {
            $pageCss[] = '/app/css/pages/catalog/discount-cards.css?v=20261022-discount-cards';
        }
        $pageCss[] = 'app/css/style/05-home.css';
        $pageCss[] = 'app/css/style/06-catalog.css?v=20261026-category-scroll';
        $pageCss[] = 'app/css/style/15-nouislider.css';
        break;

    case 'pages/cart/success':
    case 'pages/creator_program/success':
        $pageCss[] = 'app/css/style/20-success.css?v=20261204-order-success';
        break;
    case 'pages/cart/error':
        $pageCss[] = 'app/css/style/21-error.css';
        break;
    case 'pages/main/stores':
        $pageCss[] = 'app/css/style/13-stores.css';
        break;
    case 'pages/main/promo_rules':
        $pageCss[] = 'app/css/style/30-promo-rules.css';
        break;
    case 'pages/partners/index':
        $pageCss[] = 'app/css/style/39-partners-landing.css';
        break;
    case 'pages/raffle/ticket-reveal':
        $pageCss[] = 'app/css/pages/ticket-reveal.css';
        break;

}

if (strpos($currentView, 'pages/account/') === 0) {
    $pageCss[] = 'app/css/style/10-account.css';
}

if (strpos($currentView, 'pages/brands/') === 0) {
    $pageCss[] = 'app/css/style/11-brands.css';
}

if (strpos($currentView, 'pages/offers/') === 0) {
    $pageCss[] = 'app/css/style/12-promotions.css';
    $pageCss[] = 'app/css/style/19-articles.css';

    if ($currentView === 'pages/offers/items') {
        $pageCss[] = 'app/css/style/05-home.css';
        $pageCss[] = 'app/css/style/06-catalog.css?v=20261026-category-scroll';
        $pageCss[] = '/app/css/pages/catalog/discount-cards.css?v=20261022-discount-cards';
    }
}

if (!empty($is_legal_document_page)) {
    $pageCss[] = 'app/css/style/36-privacy-policy.css';
}

?>
<!-- Критические глобальные стили -->
<?php foreach ($criticalCss as $cssFile) { ?>
    <link
        rel="stylesheet"
        href="<?= asset_url($cssFile) ?>"
    >
<?php } ?>

<!-- Некритические стили drawer/modal/widget-компонентов -->
<?php foreach ($deferredCss as $cssFile) { ?>
    <?php $cssUrl = asset_url($cssFile); ?>
    <link
        rel="stylesheet"
        href="<?= $cssUrl ?>"
        media="print"
        onload="this.onload=null;this.media='all'"
    >
    <noscript>
        <link rel="stylesheet" href="<?= $cssUrl ?>">
    </noscript>
<?php } ?>

<!-- Стили текущей страницы -->
<?php foreach ($pageCss as $cssFile) { ?>
    <link
        rel="stylesheet"
        href="<?= asset_url($cssFile) ?>"
    >
<?php } ?>

<link
    rel="stylesheet"
    href="<?= asset_url('app/css/media.css') ?>"
>

<!-- Shared B2C component foundation. Not used by admin or B2B layouts. -->
<?php foreach ($b2cCss as $cssFile) { ?>
    <link
        rel="stylesheet"
        href="<?= asset_url($cssFile) ?>"
    >
<?php } ?>

<link rel="stylesheet" href="<?= asset_url('app/css/pages/matryoshka-offer.css') ?>">

<?php if ($currentView === 'pages/cart/checkout') { ?>
    <link rel="stylesheet" href="<?= asset_url('app/css/style/29-checkout-v2.css') ?>">
<?php } ?>

    <script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>

    <!--
        Google Consent Mode v2 (default). Должен выполниться до GTM/gtag,
        поэтому стоит первым и не зависит от того, дано ли согласие —
        отражает ТЕКУЩЕЕ состояние cookie_consent на каждой загрузке
        страницы (после смены выбора страница перезагружается).
    -->
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('consent', 'default', {
            'analytics_storage': '<?= !empty($consent['analytics']) ? 'granted' : 'denied' ?>',
            'ad_storage': '<?= !empty($consent['marketing']) ? 'granted' : 'denied' ?>',
            'ad_user_data': '<?= !empty($consent['marketing']) ? 'granted' : 'denied' ?>',
            'ad_personalization': '<?= !empty($consent['marketing']) ? 'granted' : 'denied' ?>'
        });
    </script>

<?php if (!empty($consent['marketing'])) : ?>
    <!-- Meta Pixel Code -->
    <script>
        ! function(f, b, e, v, n, t, s) {
            if (f.fbq) return;
            n = f.fbq = function() {
                n.callMethod ?
                    n.callMethod.apply(n, arguments) : n.queue.push(arguments)
            };
            if (!f._fbq) f._fbq = n;
            n.push = n;
            n.loaded = !0;
            n.version = '2.0';
            n.queue = [];
            t = b.createElement(e);
            t.async = !0;
            t.src = v;
            s = b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(t, s)
        }(window, document, 'script',
            'https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '1534298674427845');
        fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none"
            src="https://www.facebook.com/tr?id=1534298674427845&ev=PageView&noscript=1" /></noscript>
    <!-- End Meta Pixel Code -->
<?php endif; ?>
<?php if (!$isCreatorApplicationPage && !$isOrderSuccessPage && !$isTicketRevealPage && $currentView !== 'pages/cart/checkout' && !empty($consent['functional'])) : ?>

    <!-- Jivo temporarily disabled; kept here for a quick rollback.
    <script src="//code.jivo.ru/widget/NdUaPxVHnN" async></script>
    -->

    <?php
    $chatIsRomanian = isset($lclang) && strtolower((string) $lclang) === 'ro';
    $chatPrivacyUri = isset($menu['all'][23]->uri)
        ? trim((string) $menu['all'][23]->uri, '/')
        : '';
    $chatPrivacyUrl = $chatPrivacyUri !== ''
        ? rtrim((string) ($site_url ?? ''), '/')
            . '/'
            . trim((string) $lclang, '/')
            . '/'
            . $chatPrivacyUri
        : '';
    $chatTitle = $chatIsRomanian
        ? 'Suport Vizaje-Nica'
        : 'Поддержка Vizaje-Nica';
    $chatAgent = $chatIsRomanian ? 'Suport' : 'Поддержка';
    $chatGreeting = $chatIsRomanian
        ? 'Bună! Cu ce vă putem ajuta?'
        : 'Здравствуйте! Чем мы можем помочь?';
    $chatSubtitle = $chatIsRomanian
        ? 'Echipa noastră vă poate ajuta'
        : 'Поможем с товарами и заказом';
    $chatQuickReplies = $chatIsRomanian
        ? 'Disponibilitatea produselor,Termenele de livrare,Cum plasez o comandă'
        : 'Наличие товара,Сроки доставки,Как оформить заказ';
    $chatPrivacyText = $chatIsRomanian
        ? 'Politica de confidențialitate'
        : 'Политикой конфиденциальности';
    ?>
    <script
        src="https://chat.vizaje-nica.com/widget.js"
        data-api="https://chat.vizaje-nica.com"
        data-theme="light"
        data-title="<?= $escapeMeta($chatTitle) ?>"
        data-agent="<?= $escapeMeta($chatAgent) ?>"
        data-lang="<?= $chatIsRomanian ? 'ro-RO' : 'ru-RU' ?>"
        data-greeting="<?= $escapeMeta($chatGreeting) ?>"
        data-subtitle="<?= $escapeMeta($chatSubtitle) ?>"
        data-quick-replies="<?= $escapeMeta($chatQuickReplies) ?>"
        data-privacy-url="<?= $escapeMeta($chatPrivacyUrl) ?>"
        data-privacy-text="<?= $escapeMeta($chatPrivacyText) ?>"
        async
    ></script>

<?php endif; ?>

<?php if (!empty($consent['analytics'])) : ?>
    <script type="text/javascript">
        (function(c, l, a, r, i, t, y) {
            c[a] = c[a] || function() {
                (c[a].q = c[a].q || []).push(arguments)
            };
            t = l.createElement(r);
            t.async = 1;
            t.src = "https://www.clarity.ms/tag/" + i;
            y = l.getElementsByTagName(r)[0];
            y.parentNode.insertBefore(t, y);
        })(window, document, "clarity", "script", "wx2dsgfmr6");
    </script>

    <!-- Google Tag Manager -->
    <script>
        (function(w, d, s, l, i) {
            w[l] = w[l] || [];
            w[l].push({
                'gtm.start': new Date().getTime(),
                event: 'gtm.js'
            });
            var f = d.getElementsByTagName(s)[0],
                j = d.createElement(s),
                dl = l != 'dataLayer' ? '&l=' + l : '';
            j.async = true;
            j.src =
                'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
            f.parentNode.insertBefore(j, f);
        })(window, document, 'script', 'dataLayer', 'GTM-N4P57D64');
    </script>
    <!-- End Google Tag Manager -->

    
<?php endif; ?>
<!-- inner_view: <?= htmlspecialchars($inner_view ?? '') ?> -->
<?php if (!empty($consent['analytics'])) : ?>
    <script src="https://analytics.ahrefs.com/analytics.js" data-key="nvlPHNwm72VusIwFpEwPKA" async></script>
<?php endif; ?>
 <script
    src="<?= asset_url('app/js/components/loader.js') ?>"
    defer
></script>
</head>

<body
    class="_webp <?= $isTicketRevealPage ? 'ticket-reveal-loader' : '' ?> <?= $isCreatorApplicationPage ? 'creator-application-page' : ($isOrderSuccessPage ? '' : 'is-loading') ?> <?= $isOrderSuccessPage ? 'order-success-page' : '' ?> <?= !empty($body_class) ? $body_class : '' ?>"
    data-site-theme="<?= htmlspecialchars((string) ($site_theme_key ?? 'default'), ENT_QUOTES, 'UTF-8') ?>"
>
<?php if ($currentView === 'pages/main/index') : ?>
    <script>
        if (document.referrer) {
            const previousPage = new URL(document.referrer);
            if (previousPage.origin === location.origin
                && /^\/(?:(?:ro|ru)\/)?(?:oformlenie-zakaza|checkout)\/?$/.test(previousPage.pathname)) {
                document.body.classList.remove('is-loading');
                document.body.classList.add('skip-app-loader');
            }
        }
    </script>
<?php endif; ?>
<?php if (!$isOrderSuccessPage && ($site_theme_key ?? 'default') === 'new_year') : ?>
    <div class="vn-new-year-snow" aria-hidden="true"></div>
<?php endif; ?>

        <!-- App Loader -->
<?php if ($isTicketRevealPage) : ?>
    <div class="app-loader app-loader--star" id="appLoader">
        <div class="app-loader__light" aria-hidden="true"></div>
        <div class="app-loader__star-shell" aria-hidden="true">
            <img
                class="app-loader__flare"
                src="<?= asset_url('app/img/preloader/north-star-flare.png') ?>"
                alt=""
                width="640"
                height="640"
                fetchpriority="high"
            >
        </div>
    </div>
<?php else : ?>
    <div class="app-loader" id="appLoader">
        <div class="app-loader__logo">
            <img class="app-loader__img" src="<?= ($site_theme_key ?? 'default') === 'halloween' ? '/app/img/hollow.svg' : ((($site_theme_key ?? 'default') === 'new_year') ? '/app/img/themes/new-year/logo-mark.png' : '/app/img/icons-2/logo-2.svg') ?>" alt="Vizaje-Nica">
        </div>

        <div class="app-loader__line"></div>
    </div>
<?php endif; ?>

<?php if (!empty($consent['analytics'])) : ?>
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-N4P57D64"
            height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->
<?php endif; ?>
    <div class="wrapper" id="storefront-top">
        
        <!-- <script>
            (function(d) {
                var s = d.createElement('script');
                s.defer = true;
                s.src = 'https://plugin.multisearch.io/plugin/12771?lang=<?= $lclang ?>&key=649da4562679f466726c7df38fcda0ad';
                if (d.head) d.head.appendChild(s);
            })(document);
        </script> -->
        <?php if ($isCreatorApplicationPage || $isOrderSuccessPage || $isTicketRevealPage) {
            // These flows use a focused, standalone layout without the storefront header.
        } elseif ($currentView === 'pages/certificat/index') {
            $this->load->view('/layouts/pages/certificate_builder_header');
        } elseif (!empty($minimal_page)) {
            $this->load->view('/layouts/pages/gift_card_header');
        } elseif (!empty($checkout_on)) {
            $this->load->view('/layouts/pages/header_checkout');
        } else {
            $this->load->view('/layouts/pages/header');
        } ?>
        <?php if (!$isCreatorApplicationPage && !$isOrderSuccessPage && !$isTicketRevealPage && !empty($welcome_offer_timer)) { ?>
            <?php $this->load->view('layouts/pages/welcome-offer-countdown'); ?>
        <?php } ?>
        <?php $this->load->view($inner_view); ?>
        <?php if ($isCreatorApplicationPage || $isOrderSuccessPage || $isTicketRevealPage) {
            // Keep standalone flows free of the storefront footer.
        } elseif (!empty($minimal_page)) {
            $this->load->view('/layouts/pages/gift_card_footer');
        } elseif (!in_array($currentView, ['pages/cart/checkout', 'pages/account/addresses'], true) && !($currentView === 'pages/account/index' && isset($_GET['personal-data']))) {
            $this->load->view('/layouts/pages/footer');
        } ?>
    </div>

    <?php if (!$isCreatorApplicationPage && !$isOrderSuccessPage && !$isTicketRevealPage) { ?>
    <?php
    $this->load->view(
        '/layouts/pages/cart/drawer',
        array('site_theme_key' => $site_theme_key ?? 'default')
    );
    ?>

    <?php
    $this->load->view(
        'layouts/pages/product/quick-view-shell'
    );
    ?>

    <?php
    $showLoyaltyLinkDrawer = !empty($client_info)
        && $currentView === 'pages/account/index'
        && !isset($_GET['personal-data'])
        && !isset($_GET['bonus'])
        && !isset($_GET['orders'])
        && !isset($_GET['favorite'])
        && !isset($_GET['notifications'])
        && !(!empty($client_info->is_creator) && isset($_GET['creator']))
        && empty($client_info->workapp_customer_code);
    ?>
    <?php if (empty($client_info) || $showLoyaltyLinkDrawer) { ?>
        <?php $this->load->view('/layouts/pages/auth/drawer'); ?>

    <?php } ?>
    <?php $this->load->view('layouts/pages/modal-shell'); ?>
    <?php if (!$socialConfirmRequested && !empty($welcome_offer_prompt_enabled) && empty($client_info)) { ?>
        <?php $this->load->view('layouts/pages/welcome-offer-modal'); ?>
    <?php } ?>
    <?php if (!empty($site_dialogs)) { ?>
        <?php $this->load->view('layouts/pages/site-dialogs'); ?>
    <?php } ?>
    <?php if ($rouletteShouldRender) { ?>
        <?php $this->load->view('layouts/pages/roulette-modal'); ?>
    <?php } ?>
    <?php if (!empty($client_info->is_creator)) { ?>
        <?php $this->load->view('partials/creator-link-widget'); ?>
    <?php } ?>
    <?php } ?>
    <?php if ($isTicketRevealPage && empty($client_info)) : ?>
        <?php $this->load->view('/layouts/pages/auth/drawer'); ?>
    <?php endif; ?>
    <?php if ($isTicketRevealPage || !empty($ticket_reward_save_notice)) : ?>
        <?php $this->load->view('/layouts/pages/ticket-reward-notice'); ?>
    <?php endif; ?>
    <div class="select_variation d_none">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M9 16.1698L4.83 11.9998L3.41 13.4098L9 18.9998L21 6.99984L19.59 5.58984L9 16.1698Z" fill="red" />
        </svg>
        <span>
            <?= TXT_SELECT_OPTION ?>
        </span>
    </div>
     
    <?php $this->load->view('/layouts/pages/notification'); ?>

    <?php if (empty($consent['given'])) { ?>
        <div class="cookie_on" data-cookie-banner>
            <div class="wrapper">
                <div class="cookie_content">
                    <div class="cookie_text">
                        <strong class="cookie_text__title"><?= $lclang === 'ro' ? 'Confidențialitatea ta contează' : 'Мы ценим вашу конфиденциальность' ?></strong>
                        <span class="cookie_text__description"><?= COOKIE_TEXT ?>
                        <a href="/<?= $lclang ?>/<?= $menu['all'][23]->uri ?>"><?= $menu['all'][23]->title ?></a>
                        </span>
                    </div>
                    <div class="cookie_actions">
                        <button type="button" class="cookie_actions__button cookie_actions__button--secondary" data-cookie-action="reject"><?= COOKIE_REJECT ?></button>
                        <button type="button" class="cookie_actions__settings" data-cookie-action="settings" aria-label="<?= COOKIE_SETTINGS ?>" title="<?= COOKIE_SETTINGS ?>">
                            <span class="icon-equalizer" aria-hidden="true"></span>
                        </button>
                        <button type="button" class="cookie_actions__button cookie_actions__button--primary" data-cookie-action="accept"><?= COOKIE_OK ?></button>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>

    <?php $this->load->view('layouts/pages/cookie/panel'); ?>

    <?php if (empty($_SESSION['isb2b'])) : ?>
        <?php
        /*
         * Public B2C cart snapshot. It lets product cards render their
         * quantity control immediately, before the first cart AJAX request.
         * Gifts are intentionally excluded because their quantity is not
         * customer-editable.
         */
        $b2cCartState = array();

        foreach ((array) ($cart_items ?? array()) as $cartItem) {
            $cartOptions = $cartItem['options'] ?? null;
            $isCartGift = is_array($cartOptions)
                && (
                    !empty($cartOptions['gift_promotion_id'])
                    || !empty($cartOptions['roulette_gift_id'])
                );

            if ($isCartGift) {
                continue;
            }

            $cartProductId = (int) ($cartItem['id'] ?? 0);
            $cartRowId = trim((string) ($cartItem['rowid'] ?? ''));

            if ($cartProductId <= 0 || $cartRowId === '') {
                continue;
            }

            if (is_array($cartOptions)) {
                $cartVariantId = !empty($cartOptions['sku_id'])
                    ? (int) $cartOptions['sku_id']
                    : (!empty($cartOptions['variant_id'])
                        ? (int) $cartOptions['variant_id']
                        : 0);
            } else {
                $cartVariantId = (int) $cartOptions;
            }

            $cartKey = $cartProductId . ':' . $cartVariantId;

            $b2cCartState[$cartKey] = array(
                'productId' => $cartProductId,
                'variantId' => $cartVariantId,
                'rowId' => $cartRowId,
                'quantity' => max(1, (int) ($cartItem['qty'] ?? 1)),
            );
        }
        ?>
        <script>
            window.VNProductCartState = <?= json_encode(
                array(
                    'totalItems' => (int) ($total_items_cart ?? 0),
                    'items' => $b2cCartState,
                ),
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
                    | JSON_HEX_TAG
                    | JSON_HEX_AMP
                    | JSON_HEX_APOS
                    | JSON_HEX_QUOT
            ) ?>;
        </script>
        <script
            src="<?= asset_url('app/js/components/b2c-product-cart.js?v=20261028-cart-stepper') ?>"
            defer
        ></script>
    <?php endif; ?>

     <script
        src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"
    ></script>
    <?php if (!$isOrderSuccessPage && ($site_theme_key ?? 'default') === 'new_year') : ?>
        <script src="<?= asset_url('app/js/components/settling-snow.js') ?>" defer></script>
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
    <script src="/app/js/vendors.min.js"></script>
    <script src="/app/js/components/brands.js?v=3" defer></script>
    <script src="/app/js/analytics/ga4-ecommerce.js" defer></script>
    <script>
        window.VN_ANALYTICS_CONSENT =
            <?= !empty($consent['analytics']) ? 'true' : 'false' ?>;
    </script>

    <script src="/app/js/analytics/site-analytics.js?v=5" defer></script>
    <script src="/app/js/analytics/site-analytics-events.js?v=2" defer></script>
    <script src="<?= asset_url('app/js/components/auth-drawer.js') ?>" defer></script>
    <script src="<?= asset_url('app/js/components/modal-shell.js') ?>" defer></script>
    <script src="<?= asset_url('app/js/components/site-dialog-manager.js?v=20261113-1') ?>" defer></script>
    <script src="<?= asset_url('app/js/components/welcome-offer.js') ?>" defer></script>
    <?php if (!empty($site_dialogs)) { ?><script src="<?= asset_url('app/js/components/site-dialogs.js?v=20261113-1') ?>" defer></script><?php } ?>
    <script src="<?= asset_url('app/js/components/header-promo-slider.js') ?>" defer></script>
    <script src="<?= asset_url('app/js/components/black-friday-timer.js') ?>" defer></script>
    <?php if ($rouletteShouldRender) { ?><script src="<?= asset_url('app/js/components/roulette-wheel.js') ?>" defer></script><?php } ?>
<?php if (!empty($client_info->id)) { ?><script src="<?= asset_url('app/js/components/qrcode.min.js') ?>" defer></script><script src="<?= asset_url('app/js/components/creator-link-widget.js') ?>" defer></script><?php } ?>
<?php if ($currentView === 'pages/raffle/ticket-reveal') { ?><script src="<?= asset_url('app/js/components/ticket-scratch.js') ?>" defer></script><?php } ?>
<?php if ($currentView === 'pages/account/index' && !empty($client_info->id)) { ?><script src="<?= asset_url('app/js/components/account-avatar-picker.js?v=20261204-avatar-picker') ?>" defer></script><?php } ?>
    <!-- APP JS START HERE -->
     <?php if ($currentView === 'pages/main/index') { ?>
         <script type="module" src="/app/js/pages/home/home.js?v=20261201-hero-dots"></script>
     <?php } ?>
     <?php if ($currentView === 'pages/catalog/item') { ?>
         <script type="module" src="/app/js/pages/home/products-slider.js?v=20261026-product-recommendations"></script>
     <?php } ?>
     <script src="/app/js/app/01-dynamic-adapt.js" defer></script>
     <script src="/app/js/app/02-sliders.js" defer></script>
     <script src="<?= asset_url('app/js/app/03-header-menu.js') ?>" defer></script>
     <script src="/app/js/app/04-browser-detection.js" defer></script>
     <script src="/app/js/app/05-ui-core.js?v=20261007-account-profile" defer></script>
     <script src="/app/js/app/06-forms.js" defer></script>
     <script src="<?= asset_url('app/js/app/07-selects.js') ?>" defer></script>
     <script src="/app/js/app/08-inputs.js" defer></script>
     <script src="/app/js/app/09-quantity-range.js" defer></script>
     <script src="/app/js/app/10-scroll-navigation.js" defer></script>
     <script src="/app/js/app/11-catalog-filters.js?v=20261026-category-scroll" defer></script>
    <?php if (in_array($currentView, array('pages/catalog/category', 'pages/catalog/brand', 'pages/catalog/best_sellers', 'pages/catalog/search'), true)) { ?><script src="/app/js/app/12-category-filter-drawer.js?v=20261030-search-filters" defer></script><?php } ?>
    <?php if (in_array($currentView, array('pages/catalog/category', 'pages/catalog/brand', 'pages/catalog/best_sellers'), true)) { ?><script src="/app/js/app/14-catalog-lazy.js?v=20261026-catalog-lazy" defer></script><?php } ?>
    <?php if ($currentView === 'pages/catalog/mobile_categories') { ?><script src="<?= asset_url('app/js/app/13-collections-carousel.js') ?>" defer></script><?php } ?>

    <!-- APP JS END HERE -->
    <script
        src="<?= asset_url('app/js/components/cart-drawer.js') ?>"
        defer
    ></script>
    <script
        src="<?= asset_url('app/js/components/quick-view.js') ?>"
        defer
    ></script>
    <script
        src="<?= asset_url('app/js/components/gift-promotions.js') ?>"
        defer
    ></script>
    <script
        src="<?= asset_url('app/js/components/notifications.js') ?>"
        defer
    ></script>
    <?php if ($currentView === 'pages/main/index') { ?>
        <script
            src="<?= asset_url('app/js/components/home-brand-showcase.js') ?>"
            defer
        ></script>
    <?php } ?>
<?php if ($currentView === 'pages/cart/checkout') : ?>
	<script
        type="module"
		src="<?= asset_url(
			'app/js/components/checkout/checkout.js?v=20261022-phone'
		) ?>"
		defer
	></script>

<?php endif; ?>

    <?php if ($currentView === 'pages/catalog/item') { ?>
        <script
            src="<?= asset_url('app/js/components/product.js') ?>"
            defer
        ></script>
        <script
            src="<?= asset_url('app/js/components/product-promotion.js') ?>"
            defer
        ></script>
    <?php } ?>
    <script
        src="<?= asset_url('app/js/components/catalog-hover-gallery.js?v=20261013') ?>"
        defer
    ></script>
    <!-- MAIN JS START HERE -->
    <script src="/app/js/main/01-catalog.js" defer></script>
    <script src="/app/js/main/02-subscription.js" defer></script>
    <script src="/app/js/main/03-wishlist.js" defer></script>
    <script
        src="<?= asset_url('app/js/main/04-cart.js') ?>"
        defer
    ></script> 
    <script src="/app/js/main/05-checkout.js" defer></script>
    <script src="/app/js/main/06-auth.js?v=20261116-single-submit" defer></script>
    
    <script src="<?= asset_url('app/js/main/07-cookies.js?v=3') ?>" defer></script>
    <script
    src="<?= asset_url(
        'app/js/main/08-recently-viewed.js'
    ) ?>"
    defer
></script>
    <!-- MAIN JS END HERE -->
    <script src="/app/js/jquery.countdown.js" defer></script>
<?php if ($currentView === 'pages/main/stores') : ?>

	<script
		src="<?= asset_url(
			'app/js/pages/stores.js'
		) ?>"
		defer
	></script>

<?php endif; ?>

<?php if ($currentView === 'pages/certificat/index') : ?>

    <script
        src="<?= asset_url(
            'app/js/pages/certificate-builder.js'
        ) ?>"
        defer
    ></script>

<?php endif; ?>

<?php if ($currentView === 'pages/gift_card/index') : ?>

    <script
        src="<?= asset_url(
            'app/js/pages/gift-card.js'
        ) ?>"
        defer
    ></script>

<?php endif; ?>
   
    <script
        src="<?= asset_url('app/js/components/header.js') ?>"
        defer
    ></script>

    <?php if ($currentView === 'pages/articles/blog_item') { ?>
        <script src="<?= asset_url('app/js/pages/article-detail.js') ?>" defer></script>
    <?php } ?>
    


<!-- SEARCH PLUGIN -->

<?php if (!config_item('meilisearch_frontend_enabled')) : ?>
<script>
(function (document) {
	'use strict';

	function loadMultisearch() {
		var searchInput = document.getElementById('head_search');

		if (!searchInput) {
			console.warn(
				'Multisearch: #head_search не найден'
			);

			return;
		}

		if (
			document.querySelector(
				'script[data-multisearch-script]'
			)
		) {
			return;
		}

		var script = document.createElement('script');

		script.src =
			'https://plugin.multisearch.io/plugin/12771'
			+ '?lang=<?= htmlspecialchars(
				$lclang,
				ENT_QUOTES,
				'UTF-8'
			) ?>'
			+ '&key=649da4562679f466726c7df38fcda0ad';

		script.async = false;

		script.setAttribute(
			'data-multisearch-script',
			'true'
		);

		script.onload = function () {
			console.info(
				'Multisearch загружен после #head_search'
			);
		};

		script.onerror = function () {
			console.error(
				'Ошибка загрузки Multisearch'
			);
		};

		document.body.appendChild(script);
	}

	if (document.readyState === 'loading') {
		document.addEventListener(
			'DOMContentLoaded',
			loadMultisearch,
			{
				once: true
			}
		);
	} else {
		loadMultisearch();
	}
})(document);
</script>
<?php endif; ?>

</body>

</html>

