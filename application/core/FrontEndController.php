<?php
defined('BASEPATH') or exit('No direct script access allowed');

class FrontEndController extends CI_Controller
{
    protected $uri1;
    protected $uri2;
    protected $uri3;
    protected $uri4;
    protected $uri5;
    protected $uri6;
    protected $uri7;
    protected $data;
    protected $layout_path;
    protected $langs;
    protected $lclang;
    protected $clang;
    protected $site_url;
    protected $without_get_url;
    protected $full_url;
    protected $breadcrumbs;

    private $frontendCacheLoaded = false;

    private const FRONTEND_NAV_CACHE_TTL = 300;
    private const FRONTEND_PROMO_CACHE_TTL = 60;
    private const FRONTEND_HEADER_PROMO_CACHE_TTL = 300;

    private function _define_constants()
    {
        $this->load->model('constants_model');
        $constants = $this->constants_model->find();
        $lang = get_language(TRUE);
        foreach ($constants as $constant) {
            if (!defined($constant->name)) {
                define($constant->name, $constant->$lang);
            }
        }
    }

    /**
     * Читает cookie `cookie_consent` (JSON {functional, analytics, marketing, referral})
     * и отдаёт категории для PHP-условий, которыми в index.php гейтятся
     * GTM/Clarity/Meta Pixel/Jivo. necessary отдельно не хранится — всегда true.
     */
    private function _read_cookie_consent()
    {
        $consent = array(
            'given' => false,
            'necessary' => true,
            'functional' => false,
            'analytics' => false,
            'marketing' => false,
            'referral' => false,
        );

        $raw = get_cookie('cookie_consent');

        if (empty($raw)) {
            return $consent;
        }

        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            return $consent;
        }

        $consent['given'] = true;
        $consent['functional'] = !empty($decoded['functional']);
        $consent['analytics'] = !empty($decoded['analytics']);
        $consent['marketing'] = !empty($decoded['marketing']);
        $consent['referral'] = !empty($decoded['referral']);

        return $consent;
    }

    /**
     * Reads a small amount of shared frontend data from the file cache.
     *
     * The file adapter is available in every CodeIgniter installation and the
     * dummy backup keeps the request safe when application/cache is not
     * writable. A cache miss simply falls back to the original resolver.
     */
    private function _frontend_cached($key, $ttl, $resolver)
    {
        if (!$this->frontendCacheLoaded) {
            $this->load->driver('cache', array(
                'adapter' => 'file',
                'backup' => 'dummy',
                'key_prefix' => 'vn_frontend_',
            ));
            $this->frontendCacheLoaded = true;
        }

        $cached = $this->cache->get($key);
        if ($cached !== false) {
            return $cached;
        }

        $value = call_user_func($resolver);

        if ($value !== false && $value !== null) {
            $this->cache->save($key, $value, (int) $ttl);
        }

        return $value;
    }

    protected function _generate_bc_data($title = '', $url = false)
    {
        $result['title'] = $title;
        if (!empty($url)) {
            $result['url'] = $url;
        }
        return $result;
    }

    public function __construct()
    {
        parent::__construct();

        // Anonymous read-only storefront visits do not need a PHP session.
        // Existing sessions and state-changing form requests still start one.
        $sessionCookieNames = array_unique(array_filter(array(
            session_name(),
            (string) config_item('sess_cookie_name'),
        )));
        $hasSessionCookie = false;
        foreach ($sessionCookieNames as $sessionCookieName) {
            if (isset($_COOKIE[$sessionCookieName]) && is_string($_COOKIE[$sessionCookieName])
                && $_COOKIE[$sessionCookieName] !== '') {
                $hasSessionCookie = true;
                break;
            }
        }
        $requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $sessionStarted = false;
        $sessionStartAttempted = $hasSessionCookie
            || !in_array($requestMethod, array('GET', 'HEAD', 'OPTIONS'), true);
        if ($sessionStartAttempted) {
            $sessionStarted = @session_start();
            log_storefront_session_event(
                'page',
                $sessionStarted ? 'session_started_empty' : 'session_start_failed'
            );
        }
        $this->_consumePartnersAttributionHandoff();
        $this->load->helper('cookie');
        $this->load->library(['cart', 'user_agent']);

        date_default_timezone_set('Europe/Bucharest');
        header('Content-type: text/html; charset=utf-8');
        header('X-XSS-Protection: 1; mode=block');
        header('X-Content-Type-Options: nosniff');
        header('Strict-Transport-Security: max-age=31536000');
        header('X-Frame-Options: deny');
        header("Cache-Control: max-age=31536000");
        header("Referrer-Policy: same-origin");
        header("Feature-Policy: microphone 'none'; geolocation 'none';");

        $this->uri1 = uri(1);
        $this->uri2 = uri(2);
        $this->uri3 = uri(3);
        $this->uri4 = uri(4);
        $this->uri5 = uri(5);
        $this->uri6 = uri(6);
        $this->uri7 = uri(7);

        if (empty($_SESSION['lang'])) get_prefered_language();

        assign_language($this->uri1);

        $this->_define_constants();

        // Seasonal atmosphere is a predefined, optional layer. Missing SQL
        // patch intentionally falls back to the unchanged default theme.
        $this->load->model('site_themes_model');
        $siteThemeSettings = $this->site_themes_model->getThemeSettings();
        $this->data['site_theme_key'] = $this->site_themes_model->getActiveThemeKey($siteThemeSettings);
        $this->data['black_friday_campaign'] = $this->site_themes_model->getActiveBlackFridayCampaign($siteThemeSettings);
        $this->load->model('site_support_model');
        $this->data['telegram_support'] = $this->site_support_model->getSettings();

        $this->load->model('menu_model');
        $this->load->model('clients_model');
        $this->load->helper('mine_helper');

        $this->_is_logged_in();
        $this->_prepareCreatorCsrfToken();
        sync_cart();

        $this->output->set_header('X-XSS-Protection: 1; mode=block');
        $this->output->set_header('X-Content-Type-Options: nosniff');

        $this->layout_path = 'pages/index';
        $this->langs = array_map('strtoupper', language(true));
        $this->lclang = get_language(FALSE);
        $this->clang = get_language(TRUE);
        $configuredBaseUrl = trim((string) $this->config->item('base_url'));
        if ($configuredBaseUrl !== '') {
            $this->site_url = rtrim($configuredBaseUrl, '/');
        } else {
            $https = strtolower(trim((string) ($_SERVER['HTTPS'] ?? '')));
            $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
            $scheme = in_array($https, array('on', '1', 'https'), true) || $forwardedProto === 'https' ? 'https' : 'http';
            $this->site_url = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }
        $this->without_get_url = $this->site_url . parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
        $this->full_url = $this->site_url . $_SERVER['REQUEST_URI'];
        $this->breadcrumbs = array();

        $this->prepareHomepageStructuredData();

        $menu = $this->_frontend_cached(
            'menu_' . strtolower($this->clang),
            self::FRONTEND_NAV_CACHE_TTL,
            function () {
                return $this->menu_model->get_menu($this->clang);
            }
        );

        $home_bc_title = (!empty($menu['all'][1]->breadcrumbTitle)) ? $menu['all'][1]->breadcrumbTitle : $menu['all'][1]->title;
        $this->data['home_bc_title'] = $home_bc_title;

        $this->categories_nav();
        $this->brands_nav();

        if (
            empty($this->uri2)
            && (
                empty($this->uri1)
                || in_array(strtolower((string) $this->uri1), array('ru', 'ro'), true)
            )
        ) {
            $this->home_products();
        } else {
            // Keep the shared view data predictable without running the three
            // homepage product queries on catalog, product and account pages.
            $this->data['products_new'] = array();
            $this->data['products_order'] = array();
            $this->data['products_sale'] = array();
        }

        $this->ilab_info();
        $this->onBottom_stores();

        $this->load->library('user_agent');
        $this->data['is_mobile'] = $this->agent->is_mobile();

        $this->data['uri1'] = $this->uri1;
        $this->data['uri2'] = $this->uri2;
        $this->data['uri3'] = $this->uri3;
        $this->data['uri4'] = $this->uri4;
        $this->data['uri5'] = $this->uri5;
        $this->data['uri6'] = $this->uri6;
        $this->data['uri7'] = $this->uri7;
        $this->data['langs'] = $this->langs;
        $this->data['lclang'] = $this->lclang;
        $this->data['clang'] = $this->clang;
        $this->data['site_url'] = $this->site_url;
        $this->data['without_get_url'] = $this->without_get_url;
        $this->data['full_url'] = $this->full_url;
        $this->data['menu'] = $menu;

        //      wishlist
        $this->data['w_count'] = 0;
        $response['result'] = get_cookie('produse_wishlust');
        $response['status'] = 'ok';
        $wishlist = explode(',', $response['result']);

        $this->data['wishlist'] = $wishlist;
        if (!empty($wishlist) && !empty($wishlist[0])) {
            $this->data['count_wishlist'] = count($wishlist);
        } else {
            $this->data['count_wishlist'] = 0;
        }
        if (!empty($response['result'])) {
            $w_count = count($wishlist);
            $this->data['w_count'] = $w_count;
        }

        if(getRealIpAddr() == '89.28.84.71') {
            // $this->output->enable_profiler(true);
        }

        $this->data['consent'] = $this->_read_cookie_consent();

//        cart
        $this->data['total_items_cart'] = $this->cart->total_items();
        $this->data['total_price_cart'] = $this->cart->total();
        $this->data['cart_items'] = $this->cart->contents();

    }

    /** Consume and remove the one-time Partners token before rendering any storefront page. */
    private function _consumePartnersAttributionHandoff()
    {
        if (!array_key_exists('vp_attribution', $_GET)) {
            return;
        }

        $requestUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
        $parts = parse_url($requestUri);
        $path = is_array($parts) && isset($parts['path']) ? (string) $parts['path'] : '/';
        if ($path === '' || $path[0] !== '/' || strpos($path, '//') === 0
            || strpos($path, "\r") !== false || strpos($path, "\n") !== false || strpos($path, "\\") !== false) {
            $path = '/';
        }

        $queryParts = array();
        if (is_array($parts) && isset($parts['query']) && $parts['query'] !== '') {
            foreach (explode('&', (string) $parts['query']) as $queryPart) {
                $rawKey = explode('=', $queryPart, 2)[0];
                if (urldecode($rawKey) !== 'vp_attribution') {
                    $queryParts[] = $queryPart;
                }
            }
        }
        $cleanLocation = $path . (empty($queryParts) ? '' : '?' . implode('&', $queryParts));

        $handoffToken = $_GET['vp_attribution'];
        if (is_string($handoffToken)) {
            try {
                $this->load->model(
                    'Partners_referral_analytics_model',
                    'partners_referral_analytics_model'
                );
                $this->partners_referral_analytics_model->exchangeAttributionHandoff($handoffToken);
            } catch (Throwable $exception) {
                // A failed or disabled attribution exchange must not affect storefront access.
                if (function_exists('log_message')) {
                    log_message('error', 'Partners referral handoff: HANDOFF_UNEXPECTED_FAILURE');
                }
            }
        } elseif (function_exists('log_message')) {
            // A query array is malformed input; log only a fixed category, never its value.
            log_message('error', 'Partners referral handoff: HANDOFF_TOKEN_INVALID');
        }

        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Referrer-Policy: no-referrer');
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Location: ' . $cleanLocation, true, 302);
        exit;
    }

    protected function _render()
    {
        $this->completePendingTicketRewardSave();
        $currentView = trim((string) ($this->data['inner_view'] ?? ''), '/');
        $this->data['has_blog_articles'] = false;
        try {
            if (!isset($this->articles_model)) {
                $this->load->model('articles_model');
            }
            $this->data['has_blog_articles'] = $this->articles_model->get_blog_article_count() > 0;
        } catch (Throwable $exception) {
            // An unavailable blog must never prevent the storefront shell from rendering.
            if (function_exists('log_message')) {
                log_message('error', 'Frontend footer blog availability check failed.');
            }
        }

        $headerPromoExcludedViews = array(
            'pages/cart/checkout',
            'pages/cart/success',
            'pages/cart/error',
            'pages/account/login',
            'pages/account/registration',
            'pages/account/reset_password',
        );

        if (
            empty($this->data['checkout_on'])
            && !in_array($currentView, $headerPromoExcludedViews, true)
        ) {
            $this->load->model('products_model');
            $cacheKey = 'header_discount_v2_' . strtolower($this->clang)
                . (client_uses_wholesale_prices() ? '_wholesale' : '_retail');

            $this->data['header_discount_products'] = $this->_frontend_cached(
                $cacheKey,
                self::FRONTEND_HEADER_PROMO_CACHE_TTL,
                function () {
                    return $this->products_model->get_header_discount_products($this->clang, 18);
                }
            );
        } else {
            $this->data['header_discount_products'] = array();
        }

        $dialogExcludedViews = array(
            'pages/cart/checkout',
            'pages/cart/success',
            'pages/cart/error',
            'pages/account/login',
            'pages/account/registration',
            'pages/account/reset_password',
        );
        $this->data['site_dialogs'] = array();
        if (empty($this->data['checkout_on']) && empty($this->data['minimal_page'])
            && !in_array($currentView, $dialogExcludedViews, true)) {
            $this->load->model('site_dialogs_model');
            $this->data['site_dialogs'] = $this->site_dialogs_model->getActiveForDisplay(
                $this->lclang,
                !empty($this->data['client_info']->id)
            );
        }

        $this->load->vars($this->data);
        $this->load->view($this->layout_path);
    }

    private function completePendingTicketRewardSave()
    {
        $expiresAt = (int) ($_SESSION['ticket_reward_save_until'] ?? 0);
        if (!$expiresAt) {
            return;
        }
        if ($expiresAt < time()) {
            unset($_SESSION['ticket_reward_save_until']);
            return;
        }

        $clientId = (int) ($this->data['client_info']->id ?? 0);
        if ($clientId <= 0) {
            return;
        }

        unset($_SESSION['ticket_reward_save_until']);
        $this->load->model('ticket_rewards_model');
        $promo = $this->ticket_rewards_model->getJanuaryPromo();
        $saved = $promo && $this->ticket_rewards_model->saveForClient($clientId, $promo);
        $this->output->set_header('Cache-Control: no-store, private');
        $this->data['ticket_reward_save_notice'] = $saved ? 'saved' : 'unavailable';

        if ($saved && isset($this->data['saved_ticket_rewards'])) {
            $this->data['saved_ticket_rewards'] = $this->ticket_rewards_model->listForClient($clientId);
        }
    }

    protected function _render_not_found_page()
    {
        $this->output->set_status_header(404);

        $isRomanian = $this->lclang === 'ro';
        $pageTitle = $isRomanian
            ? 'Pagina nu a fost găsită'
            : 'Страница не найдена';

        $this->data['page_title'] = $pageTitle;
        $this->data['page_name'] = $pageTitle;
        $this->data['description_for_layout'] = $isRomanian
            ? 'Pagina solicitată nu există sau a fost mutată.'
            : 'Запрошенная страница не существует или была перемещена.';
        $this->data['keywords_for_layout'] = '';
        $this->data['otitle'] = $pageTitle;
        $this->data['og_img'] = '/app/img/fav_icon.png';
        $this->data['og_img_width'] = 512;
        $this->data['og_img_height'] = 512;
        $this->data['breadcrumbs'] = [];
        $this->data['lang_urls'] = [
            'ru' => ['ru'],
            'ro' => ['ro'],
        ];
        $this->data['inner_view'] = 'pages/errors/404';
        $this->data['body_class'] = 'page-404';

        $this->_render();
    }

    /**
     * Хранит фактический выбор клиента по маркетинговым каналам.
     * Таблица создаётся отдельным SQL-патчем, поэтому старые окружения
     * продолжают работать до его применения.
     */
    protected function record_consent_event($clientId, $channel, $value, $source, $content, $email = '', $phone = '')
    {
        if (!$this->db->table_exists('consent_events')) {
            return;
        }

        $this->db->insert('consent_events', array(
            'client_id' => !empty($clientId) ? (int) $clientId : null,
            'channel' => substr((string) $channel, 0, 40),
            'consent_value' => !empty($value) ? 1 : 0,
            'source' => substr((string) $source, 0, 40),
            'content' => (string) $content,
            'email' => trim((string) $email) !== '' ? trim((string) $email) : null,
            'phone' => trim((string) $phone) !== '' ? trim((string) $phone) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    private function ilab_info()
    {
        if ($this->clang == 'RU') {
            $ilab = 'Разработка сайта - ilab.md';
            $ilab_linc = 'https://ilab.md/ru/portfolio/mobilnoe-prilojenie-vizaje-nica-dlya-programmyi-loyalnosti';
        } elseif ($this->clang == 'EN') {
            $ilab = 'Site development - ilab.md';
            $ilab_linc = 'https://ilab.md/en/portfolio/vizaje-nica-mobile-app-for-the-loyalty-program';
        } else {
            $ilab = 'Elaborarea siteului - ilab.md';
            $ilab_linc = 'https://ilab.md/ro/portfolio/aplicatia-mobila-vizaje-nica-pentru-programul-de-loialitate';
        }
        $this->data['ilab'] = $ilab;
        $this->data['ilab_linc'] = $ilab_linc;
    }

    /**
     * Finish the browser-side checkout cleanup after Paynet's server callback.
     *
     * Paynet calls the callback without the customer's PHP session, so the
     * callback cannot clear this browser's cart. Keep the session intact on
     * pending/failed payments and clear it only after pay_success=1.
     */
    private function _clearConfirmedOnlineCheckoutSession()
    {
        $pendingOrderId = !empty($_SESSION['pending_online_order_id'])
            ? (int) $_SESSION['pending_online_order_id']
            : 0;

        if ($pendingOrderId <= 0) {
            return;
        }

        $order = $this->db
            ->select('payment, pay_success')
            ->where('id', $pendingOrderId)
            ->get('orders')
            ->row();

        if (empty($order)) {
            unset($_SESSION['pending_online_order_id'], $_SESSION['pending_online_payment']);
            return;
        }

        if ((int) $order->payment !== 2 || (int) $order->pay_success !== 1) {
            return;
        }

        $_SESSION['confirmed_online_order_id'] = $pendingOrderId;
        unset(
            $_SESSION['cart_promo'],
            $_SESSION['cart_discount_choice'],
            $_SESSION['pending_online_order_id'],
            $_SESSION['pending_online_payment']
        );
        $this->cart->destroy();
    }

    private function _is_logged_in()
    {
        $this->_clearConfirmedOnlineCheckoutSession();

        $user_id = @$_SESSION['user_id'];
        $user_login = @$_SESSION['user_login'];
        $usr_key = @$_SESSION['usr_key'];
        $isb2b = @$_SESSION['isb2b'];

        if (empty($user_id) || empty($user_login) || empty($usr_key) || !isset($isb2b)) {
            log_storefront_session_event('page', 'auth_incomplete');
            unset($_SESSION['user_id']);
            unset($_SESSION['user_login']);
            unset($_SESSION['usr_key']);
            unset($_SESSION['isb2b']);
            unset($_SESSION['is_creator']);
            unset($_SESSION['creator_widget_enabled'], $_SESSION['creator_b2c_mode']);
        } else {
            $client_info = $this->clients_model->get_client_login($user_id);
            if (empty($client_info)) {
                log_storefront_session_event('page', 'client_lookup_empty');
                unset($_SESSION['user_id']);
                unset($_SESSION['user_login']);
                unset($_SESSION['usr_key']);
                unset($_SESSION['isb2b']);
                unset($_SESSION['is_creator']);
                unset($_SESSION['creator_widget_enabled'], $_SESSION['creator_b2c_mode']);
            } else {
                $this->data['client_info'] = $client_info;
                if (empty($_SESSION['isb2b']) && !empty($client_info->phone)) {
                    $this->load->library('workapp_loyalty');
                    $loyaltySync = $this->workapp_loyalty->syncClientIfDue(
                        (int) $client_info->id,
                        (string) $client_info->phone
                    );
                    if (!empty($loyaltySync['updated'])) {
                        $refreshedClient = $this->clients_model->get_client_login($user_id);
                        if (!empty($refreshedClient)) {
                            $client_info = $refreshedClient;
                            $this->data['client_info'] = $refreshedClient;
                        }
                    }
                }
                sync_creator_session_preferences($client_info);
                if (!isset($this->data['client_info']->discount) || !is_numeric($this->data['client_info']->discount)) {
                    $this->data['client_info']->discount = 0;
                }
            }
        }

        $this->load->model('promocodes_model');
        $welcomePromo = $this->_frontend_cached(
            'welcome_promo_18',
            self::FRONTEND_PROMO_CACHE_TTL,
            function () {
                return $this->promocodes_model->findByCode('WELCOME18');
            }
        );
        $offerConfigured = $this->promocodes_model->isWelcomeOfferConfigured($welcomePromo);

        $this->data['welcome_offer_prompt_enabled'] =
            $offerConfigured && empty($this->data['client_info']);
        $this->data['welcome_offer_timer'] = null;

        if (!$offerConfigured || empty($this->data['client_info'])) {
            return;
        }

        $client = $this->data['client_info'];
        $startedAt = !empty($client->welcome_offer_started_at)
            ? strtotime($client->welcome_offer_started_at)
            : false;
        $expiresAt = !empty($client->welcome_offer_expires_at)
            ? strtotime($client->welcome_offer_expires_at)
            : false;
        $welcomeOfferUsed =
            $this->promocodes_model->countClientUsages(
                $welcomePromo->id,
                $client->id
            ) > 0;

        if ($welcomeOfferUsed
            && !empty($_SESSION['cart_promo']['code'])
            && strtoupper(trim((string) $_SESSION['cart_promo']['code'])) === 'WELCOME18'
        ) {
            unset($_SESSION['cart_promo']);
            if (
                !empty($_SESSION['cart_discount_choice'])
                && $_SESSION['cart_discount_choice'] === 'promo'
            ) {
                unset($_SESSION['cart_discount_choice']);
            }
        }

        if (
            !$startedAt
            || !$expiresAt
            || $startedAt > time()
            || $expiresAt <= time()
            || $welcomeOfferUsed
            || $this->promocodes_model->countClientWelcomeOfferBlockingOrders($client->id) > 0
        ) {
            return;
        }

        $this->data['welcome_offer_timer'] = array(
            'expires_at' => $expiresAt,
            'code' => 'WELCOME18',
        );

        if (
            empty($_SESSION['cart_promo']['code'])
            && empty($_SESSION['welcome_offer_removed'])
        ) {
            $_SESSION['cart_promo'] = array('code' => 'WELCOME18');
            $_SESSION['cart_discount_choice'] = 'promo';
        }
    }

    /** Creates a session-bound CSRF token for same-origin creator actions. */
    private function _prepareCreatorCsrfToken()
    {
        $client = $this->data['client_info'] ?? null;
        if (!is_object($client) || empty($client->id)
            || session_status() !== PHP_SESSION_ACTIVE) {
            unset($_SESSION['creator_partner_csrf'], $_SESSION['creator_partner_csrf_client_id']);
            return;
        }

        $clientId = (string) (int) $client->id;
        if ((string) ($_SESSION['creator_partner_csrf_client_id'] ?? '') !== $clientId
            || !is_string($_SESSION['creator_partner_csrf'] ?? null)
            || strlen($_SESSION['creator_partner_csrf']) !== 64) {
            try {
                $_SESSION['creator_partner_csrf'] = bin2hex(random_bytes(32));
                $_SESSION['creator_partner_csrf_client_id'] = $clientId;
            } catch (Throwable $error) {
                unset($_SESSION['creator_partner_csrf'], $_SESSION['creator_partner_csrf_client_id']);
                return;
            }
        }

        $this->data['creator_csrf_token'] = $_SESSION['creator_partner_csrf'];
    }

    private function categories_nav()
    {
        $this->load->model('categories_model');
//        $this->load->driver('cache', array('adapter' => 'apc', 'backup' => 'file'));
//        if(!$categories = $this->cache->get('categories'.$this->clang)) {
//            $categories = $this->categories_model->get_category_menu($this->clang);
//            $this->cache->save('categories'.$this->clang, $categories, 60 * 60 * 6);
//        }
        $categories = $this->_frontend_cached(
            'categories_' . strtolower($this->clang),
            self::FRONTEND_NAV_CACHE_TTL,
            function () {
                return $this->categories_model->get_category_menu($this->clang);
            }
        );
        $this->data['categories'] = $categories;
    }

    private function brands_nav()
    {
        $this->load->model('brands_model');
//        $this->load->driver('cache', array('adapter' => 'apc', 'backup' => 'file'));
//        if(!$categories = $this->cache->get('categories'.$this->clang)) {
//            $categories = $this->categories_model->get_category_menu($this->clang);
//            $this->cache->save('categories'.$this->clang, $categories, 60 * 60 * 6);
//        }
        $brands_nav = $this->_frontend_cached(
            'brands_' . strtolower($this->clang),
            self::FRONTEND_NAV_CACHE_TTL,
            function () {
                return $this->brands_model->get_brands_menu($this->clang);
            }
        );
        $this->data['brands_nav'] = $brands_nav;
    }

    // private function products_new()
    // {
    //     $this->load->model('products_model');
    //     $products_new = $this->products_model->get_products_home_new($this->clang);
    //    $this->load->driver('cache', array('adapter' => 'apc', 'backup' => 'file'));
    //    if(!$categories = $this->cache->get('categories'.$this->clang)) {
    //        $categories = $this->categories_model->get_category_menu($this->clang);
    //        $this->cache->save('categories'.$this->clang, $categories, 60 * 60 * 6);
    //    }
    //     $this->data['products_new'] = $products_new;
    // }

    private function home_products()
{
	$this->load->model('products_model');
	$this->load->model('home_product_items_model');

	$dynamicNew = $this->products_model->get_products_home_new($this->clang, 20);

	$manualHits =
		$this->home_product_items_model
			->get_products_home_section(
				$this->clang,
				'hits',
				30
			);

	$dynamicSale = $this->products_model->get_products_home_sale($this->clang, 20);

	$this->data['products_new'] =
		is_array($dynamicNew) ? $dynamicNew : array();

	$this->data['products_order'] =
		$manualHits;

	$this->data['products_sale'] =
		is_array($dynamicSale) ? $dynamicSale : array();

	log_message(
		'error',
		'HOME PRODUCTS: new='
		. count($this->data['products_new'])
		. ', hits='
		. count($manualHits)
		. ', sale='
		. count($this->data['products_sale'])
	);
}

    private function onBottom_stores()
    {
        $this->load->model('stores_model');

//        $this->load->driver('cache', array('adapter' => 'apc', 'backup' => 'file'));
//        if(!$categories = $this->cache->get('stores'.$this->clang)) {
//            $stores = $this->stores_model->get_stores_onBottom($this->clang);
//            $this->cache->save('stores'.$this->clang, $stores, 60 * 60 * 6);
//        }

        $stores = $this->_frontend_cached(
            'stores_' . strtolower($this->clang),
            self::FRONTEND_NAV_CACHE_TTL,
            function () {
                return $this->stores_model->get_stores_onBottom($this->clang);
            }
        );
        $this->data['onBottom_stores'] = $stores;

    }

    private function buildOrganizationSchema()
{
    return array(
        '@context' =>
            'https://schema.org',

        '@type' =>
            'OnlineStore',

        '@id' =>
            $this->site_url
            . '/#organization',

        'name' =>
            'Vizaje-Nica',

        'alternateName' =>
            'Vizaje Nica',

        'url' =>
            $this->site_url
            . '/',

        'logo' =>
            array(
                '@type' =>
                    'ImageObject',

                'url' =>
                    $this->site_url
                    . '/app/img/logo_v.png',

                'contentUrl' =>
                    $this->site_url
                    . '/app/img/logo_v.png',
            ),

        'email' =>
            'marketing@vizaje-nica.com',

        'address' =>
            array(
                '@type' =>
                    'PostalAddress',

                'streetAddress' =>
                    'str. Albișoara 42/2, of. 3',

                'addressLocality' =>
                    'Chișinău',

                'addressCountry' =>
                    'MD',
            ),

        'sameAs' =>
            array(
                'https://www.facebook.com/VizajeNicaMD',
                'https://www.instagram.com/vizaje_nica/',
                'https://www.tiktok.com/@vizajenica',
            ),
    );
}

private function buildWebsiteSchema()
{
    return array(
        '@context' =>
            'https://schema.org',

        '@type' =>
            'WebSite',

        '@id' =>
            $this->site_url
            . '/#website',

        'url' =>
            $this->site_url
            . '/',

        'name' =>
            'Vizaje-Nica',

        'alternateName' =>
            'Vizaje Nica',

        'publisher' =>
            array(
                '@id' =>
                    $this->site_url
                    . '/#organization',
            ),
    );
}

private function prepareHomepageStructuredData()
{
    /*
    |--------------------------------------------------------------------------
    | Site-level structured data
    |--------------------------------------------------------------------------
    |
    | Google рекомендует WebSite размещать только на domain-level homepage.
    |
    | У Vizaje-Nica:
    |
    | /     -> главная страница на румынском
    | /ru   -> языковая версия
    | /ro   -> языковая версия
    |
    | Поэтому WebSite и OnlineStore выводим только на /.
    |
    */

    if (!empty($this->uri1)) {
        return;
    }

    $this->data['organization_schema'] =
        $this->buildOrganizationSchema();

    $this->data['website_schema'] =
        $this->buildWebsiteSchema();
}

}

