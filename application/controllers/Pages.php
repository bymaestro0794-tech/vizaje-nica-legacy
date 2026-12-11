<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Pages extends FrontEndController
{
    private $page_id;

    public function __construct()
    {
        parent::__construct();
        $this->page_id = 1;
    }

    private function _init_seo_data($page)
    {
        $this->data['page_title'] = (!empty($page->title)) ? $page->title : "";
        $this->data['page_name'] = $page->title;
        $this->data['text_for_layout'] = $page->text;
        $this->data['keywords_for_layout'] = (!empty($page->seo_keywords)) ? $page->seo_keywords : "";
        $this->data['description_for_layout'] = (!empty($page->seo_desc)) ? $page->seo_desc : "";
        $this->data['otitle'] = (!empty($page->seo_title)) ? $page->seo_title : "";
        foreach (language(true) as $lang) {
            $array = $lang . '_urls';
            $this->data['lang_urls'][$lang] = $this->{$array};
        }

        $this->data['breadcrumbs'] = $this->breadcrumbs;
    }

    private function loadOGImgData($page, $dir = 'menu')
    {
        if (!empty($page->img)) {
            $this->data['og_img'] = newthumbs($page->img, $dir, 500, 300, 'og500x300x1', 1);
            $this->data['og_img_width'] = 500;
            $this->data['og_img_height'] = 300;
        } else {
            $this->data['og_img'] = '/public/i/no_image_214_51_og214x51x1.jpg';
            $this->data['og_img_width'] = 214;
            $this->data['og_img_height'] = 51;
        }
    }



    public function index()
    {
        $page = $this->menu_model->get_page_data_by_id($this->clang, $this->page_id);
        if (empty($page)) throw_on_404();

        $bc_title = !empty($page->breadcrumb_title) ? $page->breadcrumb_title : $page->title;
        $this->breadcrumbs[] = $this->_generate_bc_data($bc_title, $page->uri);

        foreach (language(true) as $lang) {
            $array = $lang . '_urls';
            $uri = 'uri' . strtoupper($lang);
            $this->{$array}[] = $page->{$uri};
        }
        $this->load->model('sliders_model');
        $this->data['sliders'] = $this->sliders_model->get_sliders_home($this->clang);

        $this->load->model('banners_model');
        $this->data['banners'] = $this->banners_model->get_banners_home($this->clang);

        // $this->data['products_sale'] = $this->products_model->get_products_home_sale($this->clang);

        // $this->data['products_order'] = $this->products_model->get_products_home_order($this->clang);

        $this->load->model('home_categories_model');
        $this->data['home_categories'] =
            $this->home_categories_model
                ->get_front_items($this->clang);

        $this->load->model('articles_model');

        $this->load->model(
            'home_brand_sections_model'
        );

        $this->data['brand_sections_after_new'] =
            $this->home_brand_sections_model
                ->get_front_sections(
                    $this->clang,
                    'after_new'
                );

        $this->data['brand_sections_after_sale'] =
            $this->home_brand_sections_model
                ->get_front_sections(
                    $this->clang,
                    'after_sale'
                );

        $this->loadOGImgData($page);
        $this->_init_seo_data($page);

        $homepageHost = ENVIRONMENT === 'production' ? 'https://vizaje-nica.com' : $this->site_url;
        $this->data['hreflang_urls'] = array(
            'ro' => $homepageHost . '/',
            'ru' => $homepageHost . '/ru',
            'x-default' => $homepageHost . '/',
        );
        $this->data['canonical_url'] = $this->data['hreflang_urls'][$this->lclang === 'ru' ? 'ru' : 'ro'];

        $this->data['inner_view'] = 'pages/main/index';
        $this->data['page'] = $page;
        $this->data['body_class'] = 'home_page';

        $this->_render();
    }

    /** Public bilingual landing page linking applicants to the Partners application flow. */
    public function partners_redirect()
    {
        $query = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
        $this->output->set_status_header(301)
            ->set_header('Location: /ro/partners' . ($query !== '' ? '?' . $query : ''));
    }

    public function partners_program($language = '')
    {
        $language = strtolower((string) $language);
        if (!in_array($language, array('ro', 'ru'), true)) {
            $this->_render_not_found_page();
            return;
        }

        $this->lclang = $language;
        $this->clang = strtoupper($language);
        $uri = $language === 'ro' ? 'parteneri' : 'partners';
        $title = $language === 'ro'
            ? 'Programul de parteneriat Vizaje-Nica'
            : 'Партнёрская программа Vizaje-Nica';
        $description = $language === 'ro'
            ? 'Recomandă produsele Vizaje-Nica, creează linkuri personale și primește recompense pentru comenzile confirmate conform regulilor programului.'
            : 'Рекомендуйте товары Vizaje-Nica, создавайте персональные ссылки и получайте вознаграждение за подтверждённые заказы по правилам программы.';

        $this->data['lang_urls'] = array(
            'ru' => array('partners'),
            'ro' => array('parteneri'),
        );
        $this->data['page_title'] = $title;
        $this->data['page_name'] = $title;
        $this->data['description_for_layout'] = $description;
        $this->data['keywords_for_layout'] = $language === 'ro'
            ? 'parteneri Vizaje-Nica, program de afiliere'
            : 'партнёрская программа Vizaje-Nica, программа для креаторов';
        $this->data['otitle'] = $title;
        $this->data['og_img'] = '/app/img/fav_icon.png';
        $this->data['og_img_width'] = 512;
        $this->data['og_img_height'] = 512;
        $this->data['breadcrumbs'] = array($this->_generate_bc_data($title, $uri));
        $this->data['inner_view'] = 'pages/partners/index';
        $this->data['body_class'] = 'partners-landing-page';
        $this->data['partners_apply_url'] = $language === 'ro'
            ? '/ro/parteneri/apply'
            : '/ru/partners/apply';
        $accountUri = $this->data['menu']['all'][15]->uri ?? '';
        $this->data['partners_login_url'] = $accountUri !== ''
            ? '/' . $language . '/' . $accountUri . '?creator'
            : '/' . $language . '/' . ($language === 'ro' ? 'contul-meu' : 'lichnyiy-kabinet') . '?creator';
        $this->_render();
    }

    public function ticket_reveal($language = '', $ticketToken = '', $ticketSignature = '')
    {
        $language = strtolower((string) $language);
        if (!in_array($language, array('ro', 'ru'), true)) {
            $this->_render_not_found_page();
            return;
        }

        $ticket = strtoupper(trim((string) ($ticketToken ?: $this->input->get('ticket'))));
        if (!preg_match('/^[A-F0-9]{24}$/D', $ticket)) {
            $this->_render_not_found_page();
            return;
        }
        $proof = trim((string) ($ticketSignature ?: $this->input->get('proof')));
        if (!$this->hasTicketRevealAccess($ticket, $proof)) {
            $this->_render_not_found_page();
            return;
        }

        $this->lclang = $language;
        $this->clang = strtoupper($language);
        $this->output->set_header('Cache-Control: no-store, private');
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');

        $title = $language === 'ro' ? 'Biletul tău secret' : 'Твой секретный билет';
        $description = $language === 'ro'
            ? 'Răzuiește stratul protector și descoperă surpriza Vizaje-Nica.'
            : 'Сотри защитный слой и открой сюрприз Vizaje-Nica.';
        $this->data['lang_urls'] = array(
            'ru' => array('ticket-reveal'),
            'ro' => array('ticket-reveal'),
        );
        $this->data['page_title'] = $title;
        $this->data['page_name'] = $title;
        $this->data['description_for_layout'] = $description;
        $this->data['keywords_for_layout'] = '';
        $this->data['otitle'] = $title;
        $this->data['breadcrumbs'] = array();
        $this->data['inner_view'] = 'pages/raffle/ticket-reveal';
        $this->data['body_class'] = 'ticket-reveal-page';
        $this->data['ticket_reward_url'] = '/' . $language . '/ticket-reveal/reward';
        $this->data['ticket_number'] = $ticket;
        $this->data['ticket_proof'] = $proof;
        $this->_render();
    }

    public function ticket_reward($language = '')
    {
        $language = strtolower((string) $language);
        $this->output->set_content_type('application/json', 'utf-8');
        if (!in_array($language, array('ro', 'ru'), true) || $this->input->method(true) !== 'POST') {
            $this->output->set_status_header(405);
            $this->output->set_output(json_encode(array('ok' => false)));
            return;
        }

        $ticket = strtoupper(trim((string) $this->input->post('ticket')));
        $proof = trim((string) $this->input->post('proof'));
        if (!preg_match('/^[A-F0-9]{24}$/D', $ticket)) {
            $this->output->set_status_header(400);
            $this->output->set_output(json_encode(array('ok' => false)));
            return;
        }
        if (!$this->hasTicketRevealAccess($ticket, $proof)) {
            $this->output->set_status_header(404);
            $this->output->set_output(json_encode(array('ok' => false)));
            return;
        }

        $clientId = (int) ($this->data['client_info']->id ?? 0);
        $queueSave = $this->input->post('save_after_login') === '1' && $clientId <= 0;
        if ($queueSave) {
            $_SESSION['ticket_reward_save_until'] = time() + 1800;
        }
        $this->load->model('ticket_rewards_model');
        $reward = $clientId > 0 ? $this->ticket_rewards_model->getJanuaryPromo() : null;
        $saved = false;
        if ($clientId > 0 && $reward) {
            $saved = $this->ticket_rewards_model->saveForClient($clientId, $reward);
        }
        $this->output->set_header('Cache-Control: no-store, private');
        $this->output->set_output(json_encode(array(
            'ok' => true,
            'saved' => $saved,
            'queued' => $queueSave,
            'authenticated' => $clientId > 0,
            'code' => 'WISH15',
            'discount' => '−15%',
        ), JSON_UNESCAPED_UNICODE));
    }

    private function hasTicketRevealAccess($ticket, $proof = '')
    {
        $secret = (string) config_item('box_raffle_ticket_secret');
        if (strlen($secret) >= 32 && preg_match('/^[a-f0-9]{64}$/iD', $proof)) {
            $expected = hash_hmac('sha256', 'ticket-reveal:' . $ticket, $secret);
            if (hash_equals($expected, strtolower($proof))) {
                return true;
            }
        }

        // Keep previously issued, same-session ticket links working.
        if ($proof !== '') {
            return false;
        }
        $sessionTicket = strtoupper(trim((string) ($_SESSION['box_raffle_ticket'] ?? '')));
        if ($sessionTicket !== '' && hash_equals($sessionTicket, (string) $ticket)) {
            return true;
        }
        $clientId = (int) ($this->data['client_info']->id ?? 0);
        if ($clientId <= 0 || !$this->db->table_exists('orders') || !$this->db->field_exists('box_raffle_ticket', 'orders')) {
            return false;
        }
        return $this->db->where('box_raffle_ticket', (string) $ticket)
            ->where('client_id', $clientId)
            ->count_all_results('orders') > 0;
    }

    public function about()
    {
        $page = $this->menu_model->get_page_data_by_id($this->clang, 4);
        if (empty($page)) throw_on_404();

        $this->breadcrumbs[] = $this->_generate_bc_data($page->title, $page->uri);

        foreach (language(true) as $lang) {
            $array = $lang . '_urls';
            $uri = 'uri' . strtoupper($lang);
            $this->{$array}[] = $page->{$uri};
        }
        $this->loadOGImgData($page);
        $this->_init_seo_data($page);

        $this->data['inner_view'] = 'pages/main/about';
        $this->data['page'] = $page;

        $this->_render();
    }

    public function delivery()
    {
        $page = $this->menu_model->get_page_data_by_id($this->clang, 10);
        if (empty($page)) throw_on_404();

        $this->breadcrumbs[] = $this->_generate_bc_data($page->title, $page->uri);

        $this->load->model('delivery_model');
        $this->data['delivery'] = $this->delivery_model->get_info($this->clang);

        foreach (language(true) as $lang) {
            $array = $lang . '_urls';
            $uri = 'uri' . strtoupper($lang);
            $this->{$array}[] = $page->{$uri};
        }
        $this->loadOGImgData($page);
        $this->_init_seo_data($page);

        $this->data['inner_view'] = 'pages/main/delivery';
        $this->data['page'] = $page;

        $this->_render();
    }

    public function contacts()
    {
        $page = $this->menu_model->get_page_data_by_id($this->clang, 11);
        if (empty($page)) throw_on_404();

        $this->breadcrumbs[] = $this->_generate_bc_data($page->title, $page->uri);


        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index, true);
            }


            $tx = 'Name: '. $post['name'].'<br>';
            $tx .= 'Telefon: '. $post['phone'].'<br>';
            $tx .= 'E-mail: '. $post['email'].'<br>';
            $tx .= 'Mesaj: '. $post['comments'].'<br>';

            //            EMAIL TO SERVER
            $this->load->library('email');
            $config = config_smtp();
            $this->email->initialize($config);
            $this->email->from('noreply@' . $_SERVER['HTTP_HOST'], $_SERVER['HTTP_HOST']);
            $this->email->to(CONT_EMAIL1);
            $this->email->subject('Solicitare site '.$_SERVER['HTTP_HOST']);
            $this->email->message($tx);
            if ($this->email->send()) {
            } else {
//                echo '<pre>';
//                print_r($this->email->print_debugger());
//                echo '</pre>';
//                die();
            }


            $this->data['send_seccess'] = SEND_SUCCESS;

        }


        foreach (language(true) as $lang) {
            $array = $lang . '_urls';
            $uri = 'uri' . strtoupper($lang);
            $this->{$array}[] = $page->{$uri};
        }

        $stores = $this->stores_model->get_stores($this->clang);
        foreach ($stores as $key => $store) {
            $store->img = $this->db->where('stores_id', $store->id)->get('stores_img')->result();
            $stores[$key] = $store;
        }
        $this->data['stores'] = $stores;

        $this->loadOGImgData($page);
        $this->_init_seo_data($page);

        $this->data['inner_view'] = 'pages/main/contacts';
        $this->data['page'] = $page;

        $this->_render();
    }

    public function stores()
    {
        $page = $this->menu_model->get_page_data_by_id($this->clang, 7);
        if (empty($page)) throw_on_404();

        $this->breadcrumbs[] = $this->_generate_bc_data($page->title, $page->uri);

        foreach (language(true) as $lang) {
            $array = $lang . '_urls';
            $uri = 'uri' . strtoupper($lang);
            $this->{$array}[] = $page->{$uri};
        }

        $stores = $this->stores_model->get_stores($this->clang);
        foreach ($stores as $key => $store) {
            $store->img = $this->db->where('stores_id', $store->id)->get('stores_img')->result();
            $stores[$key] = $store;
        }
        $this->data['stores'] = $stores;

        $this->loadOGImgData($page);
        $this->_init_seo_data($page);

        $this->data['inner_view'] = 'pages/main/stores';
        $this->data['page'] = $page;

        $this->_render();
    }


    // public function text_pages()
    // {
    //     $page = $this->menu_model
    //         ->get_page_data(
    //             $this->clang,
    //             $this->uri2
    //         );
    
    //     if (empty($page)) {
    //         $this->not_found();
    //         return;
    //     }
    
    //     $this->breadcrumbs[] = $this->_generate_bc_data(
    //         $page->title,
    //         $page->uri
    //     );
    
    //     foreach (language(true) as $lang) {
    //         $array = $lang . '_urls';
    //         $uri = 'uri' . strtoupper($lang);
    
    //         $this->{$array}[] = $page->{$uri};
    //     }
    
    //     $this->loadOGImgData($page);
    //     $this->_init_seo_data($page);
    
    //     $this->data['inner_view'] = 'pages/main/text';
    //     $this->data['page'] = $page;
    
    //     $this->_render();
    // }
    public function text_pages()
    {
        $page =
            $this->menu_model
                ->get_page_data(
                    $this->clang,
                    $this->uri2
                );
    
        if (empty($page)) {
            $this->not_found();
    
            return;
        }
    
        $this->breadcrumbs[] =
            $this->_generate_bc_data(
                $page->title,
                $page->uri
            );
    
        foreach (
            language(true) as $lang
        ) {
            $array =
                $lang . '_urls';
    
            $uri =
                'uri'
                . strtoupper($lang);
    
            $this->{$array}[] =
                $page->{$uri};
        }
    
        $this->loadOGImgData(
            $page
        );
    
        $this->_init_seo_data(
            $page
        );

        $privacyPageUri = strtolower(trim((string) $page->uri, '/'));
        $privacyPageTitle = strtolower((string) $page->title);
        $this->data['is_privacy_policy_page'] = (
            strpos($privacyPageUri, 'polit') !== false
            && strpos($privacyPageUri, 'cookie') !== false
        ) || strpos($privacyPageTitle, 'конфиденциаль') !== false
            || strpos($privacyPageTitle, 'confiden') !== false;
        $this->data['is_legal_document_page'] = $this->data['is_privacy_policy_page']
            || in_array((int) $page->id, [10, 22, 32], true)
            || strpos($privacyPageUri, 'informatsiya-dlya-potrebiteley') !== false
            || strpos($privacyPageUri, 'informatii-pentru-consumatori') !== false
            || $privacyPageUri === 'informatie-pentru-consumatori'
            || strpos($privacyPageUri, 'usloviya-i-polojeniya') !== false
            || strpos($privacyPageUri, 'termeni-si-conditii') !== false
            || in_array($privacyPageUri, ['sertifikatyi', 'certificate'], true);
        if ($this->data['is_legal_document_page']) {
            $this->data['body_class'] = trim(
                trim((string) ($this->data['body_class'] ?? '')) . ' page-legal-document'
            );
        }
    
        if (in_array($privacyPageUri, array(
            'informatsiya-dlya-potrebiteley',
            'informatii-pentru-consumatori',
            'informatie-pentru-consumatori',
        ), true)) {
            $this->data['inner_view'] = 'pages/legal/consumer-information';
        } elseif (in_array($privacyPageUri, array(
            'usloviya-i-polojeniya',
            'termeni-si-conditii',
        ), true)) {
            $this->data['inner_view'] = 'pages/legal/terms-and-conditions';
        } elseif (
            $page->uri === 'pravila-primeneniya-promokoda'
            || $page->uri === 'reguli-aplicare-promocod'
        ) {
            $this->data['inner_view'] =
                'pages/main/promo_rules';
        } else {
            $this->data['inner_view'] =
                'pages/main/text';
    }
    
        $this->data['page'] =
            $page;

        if (in_array($this->data['inner_view'], ['pages/legal/consumer-information', 'pages/legal/terms-and-conditions'], true)) {
            $this->data['is_compact_legal_page'] = true;
            $this->data['body_class'] = trim($this->data['body_class'] . ' page-legal-compact');
        }
    
        $this->_render();
    }
    
    public function sitemapGenerator()
    {
       siteMapGenerator(); 
    }
    public function not_found()
    {
        $this->_render_not_found_page();
    }
}
