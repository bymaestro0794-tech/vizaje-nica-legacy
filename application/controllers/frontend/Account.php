<?php
defined('BASEPATH') or exit('No direct script access allowed');
use JasonGrimes\Paginator;

class Account extends FrontEndController
{
    private $page_id;

    public function __construct()
    {
        parent::__construct();
        $this->page_id = 15;
        $this->per_page = 25;
        $this->load->model('products_model');
        $this->load->model('orders_model');
    }

    private function _init_seo_data($page)
    {
        $this->data['page_title'] = (!empty($page->seo_title)) ? $page->seo_title : "";
        $this->data['page_name'] = $page->title;
        $this->data['text_for_layout'] = $page->text;
        $this->data['keywords_for_layout'] = (!empty($page->seo_keywords)) ? $page->seo_keywords : "";
        $this->data['description_for_layout'] = (!empty($page->seo_desc)) ? $page->seo_desc : "";
        $this->data['otitle'] = $page->seo_title;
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

        if (empty($this->data['client_info'])) {
            header('Cache-Control: private, no-store');
            $this->data['inner_view'] = 'pages/account/sign_in_required';
            $this->data['meta_robots'] = 'noindex, follow';
            $this->data['lang_urls'] = array('ro' => $page->uriRO, 'ru' => $page->uriRU);
            $this->_init_seo_data($page);
            $this->_render();
            return;
        }

        if ($this->input->method() === 'post' && $this->input->post('account_avatar_csrf') !== null) {
            $this->saveAccountAvatar($page);
            return;
        }

        if (empty($_SESSION['account_avatar_csrf'])) {
            $_SESSION['account_avatar_csrf'] = bin2hex(random_bytes(32));
        }
        $this->data['account_avatar_csrf'] = $_SESSION['account_avatar_csrf'];
        $this->data['account_avatar_notice'] = (string) ($_SESSION['account_avatar_notice'] ?? '');
        $this->data['account_avatar_notice_error'] = !empty($_SESSION['account_avatar_notice_error']);
        unset($_SESSION['account_avatar_notice']);
        unset($_SESSION['account_avatar_notice_error']);

        if ($this->input->get('addresses') !== null) {
            $this->renderAccountAddresses($page);
            return;
        }

        if ($this->input->get('profile') !== null) {
            if (empty($_SESSION['account_profile_csrf'])) $_SESSION['account_profile_csrf'] = bin2hex(random_bytes(32));
            $this->data['profile_form_csrf'] = $_SESSION['account_profile_csrf'];
            $this->data['profile_form_notice'] = $_SESSION['account_profile_notice'] ?? '';
            unset($_SESSION['account_profile_notice']);
            if ($this->input->method() === 'post' && $this->input->post('profile_form_csrf') !== null) {
                $this->savePersonalProfile($page);
                return;
            }
        }

        if ($this->input->get('notifications') !== null) {
            if (empty($_SESSION['account_notifications_csrf'])) {
                $_SESSION['account_notifications_csrf'] = bin2hex(random_bytes(32));
            }
            $this->data['account_notifications_csrf'] = $_SESSION['account_notifications_csrf'];
            if ($this->input->method() === 'post') {
                $this->saveAccountNotifications($page);
                return;
            }
            $this->data['account_notifications_saved'] = !empty($_SESSION['account_notifications_saved']);
            unset($_SESSION['account_notifications_saved']);
        }

        if (isset($_SESSION['creator_application_return_locale'])) {
            $returnLocale = $_SESSION['creator_application_return_locale'] === 'ro' ? 'ro' : 'ru';
            unset($_SESSION['creator_application_return_locale']);
            redirect($returnLocale === 'ro' ? '/ro/parteneri/apply' : '/ru/partners/apply');
            return;
        }

        $this->load->model('creator_program_model');
        $this->data['creator_program_available'] = $this->creator_program_model->isAvailable()
            && $this->db->field_exists('is_creator', 'clients');
        $this->data['creator_program_application'] = $this->creator_program_model->getForClient($this->data['client_info']->id);
        $this->data['creator_application_submitted_notice'] = (string) $this->input->get('creator-application', true) === 'submitted';

        $this->data['creator_payout_requests'] = array();
        $this->data['creator_referral_orders'] = array();
        $this->data['creator_referral_orders_available'] = false;
        $this->data['creator_payout_available'] = false;
        $this->data['creator_payout_available_balance'] = 0;
        $this->data['creator_payout_csrf'] = '';
        $this->data['creator_payout_notice'] = '';
        $this->data['creator_feedback_csrf'] = '';
        $this->data['creator_feedback_notice'] = '';
        if (!empty($this->data['client_info']->is_creator)) {
            $this->load->model('legacy_creator_attribution_model');
            $this->data['creator_referral_orders_available'] = $this->legacy_creator_attribution_model->isAvailable();
            if ($this->data['creator_referral_orders_available']) {
                $this->data['creator_referral_orders'] = $this->legacy_creator_attribution_model
                    ->finishedOrdersForCreator((int) $this->data['client_info']->id, 100);
            }
            $this->load->model('creator_payouts_model');
            $this->data['creator_payout_available'] = $this->creator_payouts_model->isAvailable();
            if ($this->data['creator_payout_available']) {
                $this->data['creator_payout_requests'] = $this->creator_payouts_model->listForClient($this->data['client_info']->id);
                $this->data['creator_payout_available_balance'] = $this->creator_payouts_model->balanceForClient((int) $this->data['client_info']->id);
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                if (empty($_SESSION['creator_payout_csrf'])) $_SESSION['creator_payout_csrf'] = bin2hex(random_bytes(32));
                $this->data['creator_payout_csrf'] = $_SESSION['creator_payout_csrf'];
                if (empty($_SESSION['creator_feedback_csrf'])) $_SESSION['creator_feedback_csrf'] = bin2hex(random_bytes(32));
                $this->data['creator_feedback_csrf'] = $_SESSION['creator_feedback_csrf'];
            }
            $payoutNotice = (string) $this->input->get('payout', true);
            $allowedPayoutNotices = array('created', 'pending_exists', 'not_creator', 'unavailable', 'error', 'invalid', 'insufficient_balance');
            if (in_array($payoutNotice, $allowedPayoutNotices, true)) $this->data['creator_payout_notice'] = $payoutNotice;
            $feedbackNotice = (string) $this->input->get('creator_feedback', true);
            $allowedFeedbackNotices = array('sent', 'unavailable', 'invalid', 'error');
            if (in_array($feedbackNotice, $allowedFeedbackNotices, true)) $this->data['creator_feedback_notice'] = $feedbackNotice;
        }

        $orders = $this->orders_model->get_client_orders($this->data['client_info']->id, $this->clang);
        $this->data['orders'] = $orders;

        if ($this->input->get('personal-data') !== null) {
            if (empty($_SESSION['personal_data_csrf'])) $_SESSION['personal_data_csrf'] = bin2hex(random_bytes(32));
            $this->data['personal_data_csrf'] = $_SESSION['personal_data_csrf'];
        }
        $this->data['privacy_request_success'] = false;
        $this->data['privacy_request_error'] = '';

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $post = array();
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index);
            }

            if (!empty($post['creator_feedback_submit'])) {
                $feedbackType = trim((string) ($post['creator_feedback_type'] ?? ''));
                $feedbackMessage = trim((string) ($post['creator_feedback_message'] ?? ''));
                $expectedCsrf = (string) ($_SESSION['creator_feedback_csrf'] ?? '');
                $actualCsrf = (string) $this->input->post('creator_feedback_csrf', false);
                $validFeedbackTypes = array('links', 'orders', 'commission', 'payout', 'account', 'other');
                if (empty($this->data['client_info']->is_creator)
                    || $expectedCsrf === '' || $actualCsrf === '' || !hash_equals($expectedCsrf, $actualCsrf)) {
                    show_error('Invalid request token', 403);
                } elseif (!in_array($feedbackType, $validFeedbackTypes, true)
                    || $feedbackMessage === '' || mb_strlen($feedbackMessage, 'UTF-8') > 4000) {
                    $this->data['creator_feedback_notice'] = 'invalid';
                } else {
                    $this->load->model('creator_feedback_model');
                    $feedbackResult = $this->creator_feedback_model->submit($this->data['client_info'], $feedbackType, $feedbackMessage, $this->lclang);
                    $this->data['creator_feedback_notice'] = $feedbackResult === 'created'
                        ? 'sent'
                        : ($feedbackResult === 'unavailable' ? 'unavailable' : 'error');
                }
                $accountUri = $this->data['menu']['all'][15]->uri ?? ($this->lclang === 'ro' ? 'contul-meu' : 'lichnyiy-kabinet');
                redirect('/' . $this->lclang . '/' . $accountUri . '?creator&creator_feedback=' . rawurlencode($this->data['creator_feedback_notice'] ?: 'error'));
                return;
            } elseif (!empty($post['personal_data_request'])) {
                if ($this->input->get('personal-data') === null
                    || !hash_equals($_SESSION['personal_data_csrf'], (string) ($post['personal_data_csrf'] ?? ''))) {
                    show_error('Invalid request.', 403);
                }
                $requestType = trim((string) ($post['request_type'] ?? ''));
                $requestDetails = trim((string) ($post['request_details'] ?? ''));
                $allowedRequestTypes = array('access', 'correction', 'erasure', 'restriction', 'objection');

                if (!in_array($requestType, $allowedRequestTypes, true)) {
                    $this->data['privacy_request_error'] = $this->lclang === 'ro'
                        ? 'Selectați tipul solicitării.'
                        : 'Выберите тип запроса.';
                } elseif (mb_strlen($requestDetails, 'UTF-8') > 4000) {
                    $this->data['privacy_request_error'] = $this->lclang === 'ro'
                        ? 'Descrieți solicitarea în maximum 4000 de caractere.'
                        : 'Опишите запрос не более чем в 4000 символах.';
                } else {
                    $typeLabels = array(
                        'access' => $this->lclang === 'ro' ? 'Copie a datelor' : 'Копия данных',
                        'correction' => $this->lclang === 'ro' ? 'Corectarea datelor' : 'Исправление данных',
                        'erasure' => $this->lclang === 'ro' ? 'Ștergerea datelor' : 'Удаление данных',
                        'restriction' => $this->lclang === 'ro' ? 'Limitarea prelucrării' : 'Ограничение обработки',
                        'objection' => $this->lclang === 'ro' ? 'Opoziție față de marketing' : 'Возражение против маркетинга',
                    );
                    $requestSaved = false;
                    $feedbackSaved = false;

                    if ($this->db->table_exists('personal_data_requests')) {
                        $requestSaved = $this->db->insert('personal_data_requests', array(
                            'client_id' => (int) $this->data['client_info']->id,
                            'request_type' => $requestType,
                            'details' => $requestDetails,
                            'source' => 'account',
                            'status' => 'new',
                            'identity_verified' => 1,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ));
                    }

                    if ($this->db->table_exists('site_feedback')) {
                        $this->load->model('site_feedback_model');
                        $feedbackMessage = ($this->lclang === 'ro'
                            ? "Solicitare din contul personal\n"
                            : "Запрос из личного кабинета\n")
                            . "Client ID: " . (int) $this->data['client_info']->id . "\n"
                            . "Email: " . (string) $this->data['client_info']->email . "\n"
                            . "Telefon: " . (string) $this->data['client_info']->phone . "\n"
                            . "Tip: " . $typeLabels[$requestType] . "\n\n"
                            . $requestDetails;

                        $feedbackSaved = $this->site_feedback_model->insert_feedback(array(
                            'feedback_type' => 'question',
                            'message' => mb_substr($feedbackMessage, 0, 5000, 'UTF-8'),
                            'page_path' => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
                            'locale' => strtolower((string) $this->lclang),
                            'status' => 'new',
                            'created_at' => date('Y-m-d H:i:s'),
                        ));

                        if (!$feedbackSaved) {
                            log_message('error', 'Privacy request could not be copied to site feedback: ' . json_encode($this->db->error()));
                        }
                    }

                    $this->load->library('email');
                    $emailConfig = config_smtp();
                    $this->email->initialize($emailConfig);
                    $this->email->from('noreply@' . $_SERVER['HTTP_HOST'], $_SERVER['HTTP_HOST']);
                    $privacyRequestEmail = defined('PERSONAL_DATA_REQUEST_EMAIL')
                        ? trim((string) PERSONAL_DATA_REQUEST_EMAIL)
                        : '';
                    if ($privacyRequestEmail !== '') {
                        $this->email->to($privacyRequestEmail);
                    }
                    $this->email->subject(
                        $this->lclang === 'ro'
                            ? 'Solicitare privind datele personale'
                            : 'Запрос по персональным данным'
                    );
                    $this->email->message(
                        "Client ID: " . (int) $this->data['client_info']->id . "\n"
                        . "Email: " . (string) $this->data['client_info']->email . "\n"
                        . "Telefon: " . (string) $this->data['client_info']->phone . "\n"
                        . "Tip: " . $typeLabels[$requestType] . "\n\n"
                        . $requestDetails
                    );
                    $emailSent = $privacyRequestEmail !== ''
                        && $this->email->send();

                    if ($requestSaved || $emailSent || $feedbackSaved) {
                        $this->data['privacy_request_success'] = true;
                    } else {
                        $this->data['privacy_request_error'] = $this->lclang === 'ro'
                            ? 'Solicitarea nu a putut fi trimisă. Încercați din nou sau scrieți-ne la adresa de contact.'
                            : 'Не удалось отправить запрос. Попробуйте ещё раз или напишите нам по контактному адресу.';
                    }
                }
            } elseif (!empty($post['password'])) {
                $user = $this->clients_model->login($this->data['client_info']->phone, sha1($post["password"]));

                if (!empty($user)) {

                    $data = array(
                        'password' => sha1($post['password_new']),
                    );

                    $this->clients_model->update($data, $this->data['client_info']->id);

                    $this->data['client_info'] = $this->clients_model->get_client($this->data['client_info']->id);

                    $this->clearReferralAttributionOnAccountChange($this->data['client_info']->id);
                    $_SESSION['user_id'] = $this->data['client_info']->id;
                    $_SESSION['user_login'] = $this->data['client_info']->email;
                    $_SESSION['usr_key'] = hash('sha512', $this->data['client_info']->email . $this->data['client_info']->password);
                    $_SESSION['isb2b'] = $user->isb2b == 1 ? true : false;
                    sync_creator_session_preferences($user);
                }
            } else {
                if (empty($post['sms_subscribe'])) $post['sms_subscribe'] = 0;
                if (empty($post['mail_subscribe'])) $post['mail_subscribe'] = 0;
                $this->clients_model->update($post, $this->data['client_info']->id);
                $this->workappPost($post);

                $consentText = $this->lclang === 'ro'
                    ? 'Preferința pentru comunicări comerciale selectată în cont.'
                    : 'Настройка маркетинговых коммуникаций, выбранная в личном кабинете.';
                $this->record_consent_event(
                    $this->data['client_info']->id,
                    'sms_marketing',
                    !empty($post['sms_subscribe']),
                    'account',
                    $consentText,
                    $this->data['client_info']->email,
                    $this->data['client_info']->phone
                );
                $this->record_consent_event(
                    $this->data['client_info']->id,
                    'email_marketing',
                    !empty($post['mail_subscribe']),
                    'account',
                    $consentText,
                    $this->data['client_info']->email,
                    $this->data['client_info']->phone
                );
            }
        }


        $this->data['client_info'] = $this->clients_model->get_client($this->data['client_info']->id);

        if (!empty($this->data['client_info']->is_creator)) {
            $this->load->model('creator_profiles_model');
            if ($this->creator_profiles_model->available()) {
                $publicProfile = $this->creator_profiles_model->profile((int) $this->data['client_info']->id);
                if (!empty($publicProfile['published']) && !empty($publicProfile['referral_link_id'])) {
                    $this->data['creator_public_share_url'] = rtrim((string) $this->config->item('base_url'), '/')
                        . '/creators/' . $publicProfile['slug'];
                }
            }
        }

        $this->load->model('ticket_rewards_model');
        $this->data['saved_ticket_rewards'] = $this->ticket_rewards_model->listForClient((int) $this->data['client_info']->id);
        $ticketOrder = $this->orders_model->get_latest_client_ticket_order((int) $this->data['client_info']->id);
        if ($ticketOrder) {
            $this->load->model('site_themes_model');
            $this->data['latest_ticket_order'] = $ticketOrder;
            $this->data['latest_ticket_number'] = $this->site_themes_model->getBoxRaffleDisplayNumber($ticketOrder->box_raffle_ticket);
        }
        $this->data['inner_view'] = !empty($this->data['creator_application_submitted_notice'])
            && !empty($this->data['creator_program_application'])
            ? 'pages/creator_program/success'
            : 'pages/account/index';
        $this->data['class_page'] = '';
        $this->data['body_class'] = trim(
            (string) ($this->data['body_class'] ?? '') . ' account-page'
        );
        $query = explode('?', $_SERVER['REQUEST_URI']);
        $this->data['lang_urls'] = array(
            'ru' => '' . $page->uriRU . '?' . $query[1],
            'ro' => '' . $page->uriRO . '?' . $query[1]
        );


        // favorite
        $pagination_nr = @$_GET['page'];
        if (empty($pagination_nr) || $pagination_nr < 1) $pagination_nr = 1;
        $perPage = isset($_GET['favorite']) ? 16 : $this->per_page;
        $start = ($pagination_nr - 1) * $perPage;

        $product_all = $this->products_model->get_wishlist_products($this->data['wishlist']);
        $products = isset($_GET['favorite'])
            ? $this->products_model->get_products_wishlist($this->clang, $this->data['wishlist'], $start, $perPage)
            : [];
        $count = count($product_all);
        if (!isset($_GET['favorite'])) {
            $availableIds = array_map('intval', array_column($product_all, 'id'));
            $wishlistIds = array_reverse(array_map('intval', $this->data['wishlist']));
            $recentIds = array_slice(array_unique(array_intersect($wishlistIds, $availableIds)), 0, 3);
            $this->data['recent_favorites'] = [];
            if ($recentIds) {
                $recentProducts = $this->products_model->get_products_wishlist($this->clang, $recentIds, 0, 3);
                $productsById = array_column($recentProducts, null, 'id');
                foreach ($recentIds as $id) {
                    if (isset($productsById[$id])) {
                        $this->data['recent_favorites'][] = $productsById[$id];
                    }
                }
            }
        }

        $uri_parts = explode('?', $_SERVER['REQUEST_URI'], 2);
        $string = '';

        $urlPattern = $uri_parts[0] . '?favorite&' . $string . 'page=(:num)';
        $paginator = new Paginator(
            $count,
            $perPage,
            $pagination_nr,
            $urlPattern
        );
        $paginator->setMaxPagesToShow(5);
        $this->data['page_url'] = '/' . $this->uri1 . '/' . $this->uri2;
        $this->data['paginator'] = $paginator;

        $this->data['products'] = $products;
        $this->data['products_count'] = $count;

        $this->loadOGImgData($page);
        $this->_init_seo_data($page);

        $this->_render();
    }

    public function order()
    {
        $page = $this->menu_model->get_page_data_by_id($this->clang, 16);
        if (empty($page)) throw_on_404();

        if (empty($this->data['client_info'])) {
            redirect('/' . $this->lclang . '/' . $this->data['menu']['all'][9]->uri);
        }
        $this->data['client_info'] = $this->clients_model->get_client($this->data['client_info']->id);


        $orders = $this->orders_model->get_client_orders($this->data['client_info']->id, $this->clang);
        $this->data['orders'] = $orders;

        $this->data['inner_view'] = 'pages/account/order';
        $this->data['class_page'] = '';
        $this->data['body_class'] = trim((string) ($this->data['body_class'] ?? '') . ' account-page');
        $this->data['lang_urls'] = array(
            'ru' => '' . $page->uriRU,
            'ro' => '' . $page->uriRO,
            'en' => '' . $page->uriEN,
        );

        $this->loadOGImgData($page);
        $this->_init_seo_data($page);

        $this->_render();
    }

    public function order_item()
    {
        $page = $this->menu_model->get_page_data_by_id($this->clang, 16);
        if (empty($page)) throw_on_404();

        if (empty($this->data['client_info'])) {
            redirect('/' . $this->lclang . '/' . $this->data['menu']['all'][9]->uri);
        }
        $this->data['client_info'] = $this->clients_model->get_client($this->data['client_info']->id);


        $order = $this->orders_model->get_client_order_by_id($this->data['client_info']->id, $this->uri3, $this->clang);
        if (empty($order)) throw_on_404();
        $this->data['order'] = $order;


        $this->data['inner_view'] = 'pages/account/order_item';
        if (!empty($this->data['order']->box_raffle_ticket)) {
            $this->load->model('site_themes_model');
            $this->data['orderTicketNumber'] = $this->site_themes_model
                ->getBoxRaffleDisplayNumber($this->data['order']->box_raffle_ticket);
        }
        $this->data['class_page'] = '';
        $this->data['body_class'] = trim((string) ($this->data['body_class'] ?? '') . ' account-page');
        $this->data['lang_urls'] = array(
            'ro' => '' . $page->uriRO,
            'ru' => '' . $page->uriRU,
        );

        $this->loadOGImgData($page);
        $this->_init_seo_data($page);

        $this->_render();
    }

    public function edit_contact_info()
    {
        check_if_POST();
        if (!empty($this->data['client_info'])) {
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index, TRUE);
            }
            $post['id'] = $this->data['client_info']->id;
            if (!$this->clients_model->update($post, $post['id'])) {
                $return['info'] = ERROR_EDIT_CONTACT_INFO;
            } else {
                $return['info'] = SUCCESS_EDIT_CONTACT_INFO;
            }
        } else {
            $return['info'] = ERROR_EDIT_CONTACT_INFO;
        }
        echo json_encode($return);
    }

    public function edit_contact_pass()
    {
        check_if_POST();
        if (!empty($this->data['client_info'])) {
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index, TRUE);
            }
            $post['id'] = $this->data['client_info']->id;

            if (!empty($post['password']) && !empty($post['password_new']) && !empty($post['password_ch'])) {
                $post["password"] = sha1($post["password"]);
                $user = $this->clients_model->login($this->data['client_info']->email, $post["password"]);

                if (!empty($user)) {
                    if ($post['password_new'] == $post['password_ch']) {
                        $post['password_new'] = sha1($post["password_new"]);
                        if (!$this->clients_model->update(array('password' => $post['password_new']), $post['id'])) {
                            $return['info'] = ERROR_EDIT_CONTACT_INFO;
                        } else {
                            $this->clearReferralAttributionOnAccountChange($user->id);
                            $_SESSION['user_id'] = $user->id;
                            $_SESSION['user_login'] = $user->email;
                            $_SESSION['usr_key'] = hash('sha512', $user->email . $post['password_new']);
                            $_SESSION['isb2b'] = $user->isb2b == 1 ? true : false;
                            sync_creator_session_preferences($user);
                            $return['info'] = SUCCESS_EDIT_CONTACT_INFO;
                        }
                    } else {
                        $return['info'] = ERROR_EDIT_CONTACT_INFO;
                    }
                } else {
                    $return['info'] = ERROR_EDIT_CONTACT_INFO;
                }
            } else {
                $return['info'] = ERROR_EDIT_CONTACT_INFO;
            }
        } else {
            $return['info'] = ERROR_EDIT_CONTACT_INFO;
        }
        echo json_encode($return);
    }

    public function order_history()
    {
        $page = $this->menu_model->get_page_data_by_id(24, $this->clang);
        if (empty($page)) throw_on_404();

        if (empty($this->data['client_info'])) {
            redirect('/' . $this->lclang . '/login');
        }

        $this->data['client_info'] = $this->clients_model->get_client($this->data['client_info']->id);

        $orders = $this->orders_model->get_client_orders($this->data['client_info']->id, $this->clang);
        $this->data['orders'] = $orders;

        //        Просмотренные товары
        $produse_views = get_cookie('produse_views');

        if (!empty($produse_views)) {
            $produse_views = explode(',', $produse_views);
            if (!empty($produse_views[0])) {
                $produse_views = array_reverse($produse_views);
                $this->data['products_views'] = $this->products_model->get_products_views($this->clang, $produse_views);
            }
        }
        //        Просмотренные товары END


        $this->data['inner_view'] = 'pages/account/order_history';
        $this->loadOGImgData($page);
        $this->_load_main_page($page);

        $this->_render();
    }

    private function renderAccountAddresses($page)
    {
        header('Cache-Control: private, no-store');
        $clientId = (int) $this->data['client_info']->id;
        $this->load->model('client_addresses_model');
        $available = $this->client_addresses_model->available();
        $adding = $this->input->get('addresses') === 'add';
        $fields = ['city' => 100, 'street' => 150, 'house' => 32, 'entrance' => 32, 'apartment' => 32, 'floor' => 32];
        $values = array_fill_keys(array_keys($fields), '');
        $errors = [];
        if (empty($_SESSION['account_address_csrf'])) {
            $_SESSION['account_address_csrf'] = bin2hex(random_bytes(32));
        }
        $uri = $this->lclang === 'ro' ? $page->uriRO : $page->uriRU;
        $accountUrl = '/' . $this->lclang . '/' . $uri;
        if ($this->input->method() === 'post') {
            if (!$available || !hash_equals($_SESSION['account_address_csrf'], (string) $this->input->post('address_csrf'))) {
                show_error('Invalid address request.', 403);
            }
            if (!$adding && $this->input->post('address_action') === 'delete') {
                $addressId = filter_var($this->input->post('address_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if (!$addressId) show_error('Invalid address.', 400);
                if (!$this->client_addresses_model->remove($clientId, $addressId)) show_error('Unable to remove address.', 500);
                redirect($accountUrl . '?addresses');
                return;
            }
            if (!$adding) show_error('Invalid address request.', 400);
            foreach ($fields as $field => $limit) {
                $raw = $this->input->post($field);
                $value = is_string($raw) ? trim($raw) : '';
                $values[$field] = mb_substr($value, 0, $limit);
                if (mb_strlen($value) > $limit || ($value === '' && in_array($field, ['city', 'street', 'house'], true))) {
                    $errors[$field] = true;
                }
            }
            if (!$errors) {
                if ($this->client_addresses_model->add($clientId, $values)) {
                    $_SESSION['account_address_csrf'] = bin2hex(random_bytes(32));
                    redirect($accountUrl . '?addresses');
                    return;
                }
                $errors['save'] = true;
            }
        }

        $this->data['inner_view'] = 'pages/account/addresses';
        $this->data['accountUri'] = $accountUrl;
        $this->data['isCreatorClient'] = !empty($this->data['client_info']->is_creator);
        $this->data['addresses_available'] = $available;
        $this->data['addresses_adding'] = $adding;
        $this->data['addresses_values'] = $values;
        $this->data['addresses_errors'] = $errors;
        $this->data['address_csrf'] = $_SESSION['account_address_csrf'];
        $this->data['account_addresses'] = $adding ? [] : $this->client_addresses_model->forClient($clientId);
        $this->data['lang_urls'] = [
            'ru' => $page->uriRU . ($adding ? '?addresses=add' : '?addresses'),
            'ro' => $page->uriRO . ($adding ? '?addresses=add' : '?addresses'),
        ];
        $this->_init_seo_data($page);
        $this->data['meta_robots'] = 'noindex, follow';
        $this->_render();
    }

    private function saveAccountAvatar($page)
    {
        $token = (string) $this->input->post('account_avatar_csrf');
        $sessionToken = (string) ($_SESSION['account_avatar_csrf'] ?? '');
        if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
            show_error('Invalid request.', 403);
        }

        $avatarId = filter_var($this->input->post('avatar_id'), FILTER_VALIDATE_INT);
        $saved = $avatarId !== false
            && $avatarId >= 1
            && $avatarId <= 5
            && $this->db->field_exists('avatar_id', 'clients')
            && $this->clients_model->update(['avatar_id' => $avatarId], $this->data['client_info']->id);

        $_SESSION['account_avatar_notice'] = $saved
            ? ($this->lclang === 'ro' ? 'Avatarul a fost salvat.' : 'Аватар сохранён.')
            : ($this->db->field_exists('avatar_id', 'clients')
                ? ($this->lclang === 'ro' ? 'Nu s-a putut salva avatarul.' : 'Не удалось сохранить аватар.')
                : ($this->lclang === 'ro' ? 'Actualizează baza de date pentru a salva avatarul.' : 'Примените SQL-патч, чтобы сохранять аватар.'));
        $_SESSION['account_avatar_notice_error'] = !$saved;

        redirect('/' . $this->lclang . '/' . ($this->lclang === 'ro' ? $page->uriRO : $page->uriRU));
    }

    private function savePersonalProfile($page)
    {
        if (!hash_equals($_SESSION['account_profile_csrf'], (string) $this->input->post('profile_form_csrf'))) {
            show_error('Invalid request.', 403);
        }
        $client = $this->data['client_info'];
        $read = function ($field, $limit) {
            $value = $this->input->post($field);
            return is_string($value) ? mb_substr(trim(strip_tags($value)), 0, $limit) : '';
        };
        $birthday = $read('birthday', 16);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birthday);
        if (!$date || $date->format('Y-m-d') !== $birthday) {
            $date = DateTimeImmutable::createFromFormat('!d.m.Y', $birthday);
            if ($date && $date->format('d.m.Y') !== $birthday) $date = false;
        }
        $update = ['name' => $read('name', 100), 'surname' => $read('surname', 100), 'email' => $read('email', 254)];
        $sex = $this->input->post('sex');
        if (in_array($sex, ['1', '2'], true)) $update['sex'] = (int) $sex;
        if ($this->db->field_exists('profile_city', 'clients')) {
            $update['profile_city'] = $read('profile_city', 100);
        }
        $ok = $update['name'] !== '' && $update['surname'] !== '' && filter_var($update['email'], FILTER_VALIDATE_EMAIL)
            && $date && $date <= new DateTimeImmutable('today')
            && !$this->db->where('id !=', $client->id)->where('email', $update['email'])->count_all_results('clients');
        if ($ok) {
            $update['birthday'] = $date->format('Y-m-d');
            $ok = $this->clients_model->update($update, $client->id);
            if ($ok) $_SESSION['user_login'] = $update['email'];
        }
        $_SESSION['account_profile_notice'] = $ok
            ? ($this->lclang === 'ro' ? 'Profilul a fost salvat.' : 'Профиль сохранён.')
            : ($this->lclang === 'ro' ? 'Verifică datele introduse.' : 'Проверьте введённые данные.');
        redirect('/' . $this->lclang . '/' . ($this->lclang === 'ro' ? $page->uriRO : $page->uriRU) . '?profile');
    }

    private function saveAccountNotifications($page)
    {
        $token = (string) $this->input->post('notifications_csrf');
        if (!hash_equals($_SESSION['account_notifications_csrf'], $token)) show_error('Invalid request.', 403);
        $client = $this->data['client_info'];
        $field = $this->input->post('notification');
        $events = ['sms_subscribe' => 'sms_marketing', 'mail_subscribe' => 'email_marketing'];
        $value = $this->input->post('enabled');
        if (!is_string($field) || !isset($events[$field]) || !in_array($value, ['0', '1'], true)) {
            show_error('Invalid notification preference.', 400);
        }
        $update = [$field => (int) $value];
        if (!$this->clients_model->update($update, $client->id)) show_error('Unable to save notification preference.', 500);
        $text = $this->lclang === 'ro'
            ? 'Preferința pentru comunicări comerciale selectată în cont.'
            : 'Настройка маркетинговых коммуникаций, выбранная в личном кабинете.';
        $this->record_consent_event($client->id, $events[$field], $value === '1', 'account', $text, $client->email, $client->phone);
        $_SESSION['account_notifications_saved'] = true;
        redirect('/' . $this->lclang . '/' . ($this->lclang === 'ro' ? $page->uriRO : $page->uriRU) . '?notifications');
    }

    public function login()
    {
        $page = $this->menu_model->get_page_data_by_id($this->clang, 12);
        if (empty($page)) throw_on_404();

        if (!empty($this->data['client_info'])) {
            redirect('/' . $this->lclang . '/' . $this->data['menu']['all'][$this->page_id]->uri);
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index);
            }
            if (!empty($post['email']) && !empty($post['password'])) {
                $post["password"] = sha1($post["password"]);
                $user = $this->clients_model->login($post['email'], $post["password"]);
                if (!empty($user)) {
                    if ($user->active == 1) {
                        $this->clearReferralAttributionOnAccountChange($user->id);
                        $_SESSION['user_id'] = $user->id;
                        $_SESSION['user_login'] = $user->email;
                        $_SESSION['usr_key'] = hash('sha512', $user->email . $user->password);
                        $_SESSION['isb2b'] = $user->isb2b == 1 ? true : false;
                        sync_creator_session_preferences($user);
                        if (!empty($_GET['checkout'])) {
                            redirect('/' . $this->lclang . '/' . $this->data['menu']['all'][4]->uri);
                        } else {
                            redirect('/' . $this->lclang . '/' . $this->data['menu']['all'][$this->page_id]->uri);
                        }
                    } else {
                        $this->data['error'] = LOGIN_ERROR_ACTIVE;
                    }
                } else {
                    $this->data['post'] = $post;
                    $this->data['error'] = LOGIN_ERROR_DATE;
                }
            }
        }


        $this->data['inner_view'] = 'pages/account/login';
        $this->data['class_page'] = '';

        $this->data['page'] = $page;

        $this->data['lang_urls'] = array(
            'ro' => '' . $page->uriRO,
            'ru' => '' . $page->uriRU,
        );

        $this->loadOGImgData($page);
        $this->_init_seo_data($page);

        $this->_render();
    }

    public function login_form()
    {

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $response = array();
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index);
            }
            if (!empty($post['number']) && !empty($post['password'])) {
                $post['number'] = str_replace(" ", '', $post['number']);
                $post['number'] = '+373' . substr($post['number'], -8);

                //                dump($post['number']);

                $post["password"] = sha1($post["password"]);
                $user = $this->clients_model->login($post['number'], $post["password"]);

                if (!empty($user)) {
                    if ($user->active == 1) {
                        $this->clearReferralAttributionOnAccountChange($user->id);
                        $_SESSION['user_id'] = $user->id;
                        $_SESSION['user_login'] = $user->email;
                        $_SESSION['usr_key'] = hash('sha512', $user->email . $user->password);
                        $_SESSION['isb2b'] = $user->isb2b == 1 ? true : false;
                        sync_creator_session_preferences($user);
                        $response['success'] = 1;

                        $this->workappGet($user);
                    } else {
                        $response['error'] = LOGIN_ERROR_ACTIVE;
                    }
                } else {
                    $response['post'] = $post;
                    $response['error'] = LOGIN_ERROR_DATE;
                }
            } elseif (!empty($post['number_off'])) {
                $post['number'] = str_replace(" ", '', $post['number']);
                $post['number'] = '+373' . substr($post['number'], -8);
                $user_number = $this->clients_model->check_number($post['number']);
                if (!empty($user_number)) {
                    $password = rand(100000, 999999);
                    $number = substr($post['number'], -8);
                    $this->db->where('id', $user_number->id)->update('clients', array('password' => $password));
                    $this->sendSMS($number, $password);
                    $response['code_auth'] = 1;
                    $response['number'] = $number;
                } else {
                    $response['error'] = LOGIN_ERROR_PHONE;
                }
            }
            echo json_encode($response);
        } else {
            throw_on_404();
        }
    }

    public function social_test()
    {
        redirect('/' . $this->lclang . '?login=1');
    }

    public function social_google_start()
    {
        $this->startSocialLogin('google');
    }

    public function social_telegram_start()
    {
        $this->startSocialLogin('telegram');
    }

    private function logSocialDiagnostic($provider, $stage, $reason, $detail = '')
    {
        $provider = in_array($provider, ['google', 'telegram'], true) ? $provider : 'unknown';
        $stage = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $stage);
        $reason = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $reason);
        $detail = preg_replace('/[^a-zA-Z0-9_=:.-]/', '', substr((string) $detail, 0, 180));
        log_message(
            'error',
            'Social login diagnostic: provider=' . $provider
                . ' stage=' . $stage
                . ' reason=' . $reason
                . ($detail !== '' ? ' detail=' . $detail : '')
        );
    }

    private function startSocialLogin($provider)
    {
        $this->load->library('storefront_social_login');
        if (!$this->storefront_social_login->enabled($provider)) {
            $this->logSocialDiagnostic($provider, 'start', 'provider_not_configured_or_runtime_missing');
            show_404();
        }
        if (!$this->socialLoginReady()) {
            $this->logSocialDiagnostic($provider, 'start', 'required_database_tables_missing');
            show_404();
        }
        unset($_SESSION['social_pending']);
        $flow = [
            'provider' => $provider,
            'state' => bin2hex(random_bytes(32)),
            'nonce' => bin2hex(random_bytes(32)),
            'verifier' => bin2hex(random_bytes(32)),
            'language' => $this->lclang,
            'expires_at' => time() + 600,
        ];
        $_SESSION['social_login_flow'] = $flow;
        redirect($this->storefront_social_login->authorizationUrl($flow));
    }

    public function social_google_callback()
    {
        $this->finishSocialCallback('google');
    }

    public function social_telegram_callback()
    {
        $this->finishSocialCallback('telegram');
    }

    private function finishSocialCallback($provider)
    {
        $this->load->library('storefront_social_login');
        $flow = $_SESSION['social_login_flow'] ?? null;
        $state = (string) $this->input->get('state');
        if (!$flow || $flow['provider'] !== $provider || !hash_equals($flow['state'], $state)) {
            $this->logSocialDiagnostic($provider, 'callback', 'flow_or_state_invalid');
            show_error('Invalid sign-in request.', 400);
        }
        unset($_SESSION['social_login_flow']);
        $language = $flow['language'];
        $code = (string) $this->input->get('code');
        if ($code === '' || $flow['expires_at'] <= time()) {
            $reason = $code === '' ? 'authorization_code_missing' : 'flow_expired';
            $providerError = preg_replace('/[^a-zA-Z0-9_.-]/', '', substr((string) $this->input->get('error'), 0, 80));
            $this->logSocialDiagnostic(
                $provider,
                'callback',
                $reason,
                $providerError !== '' ? 'provider_error=' . $providerError : ''
            );
            redirect('/' . $language . '?login=1&social_error=1');
        }
        if (!$this->storefront_social_login->enabled($provider)) {
            $this->logSocialDiagnostic($provider, 'callback', 'provider_not_configured_or_runtime_missing');
            show_404();
        }
        if (!$this->socialLoginReady()) {
            $this->logSocialDiagnostic($provider, 'callback', 'required_database_tables_missing');
            show_404();
        }
        $identity = $this->storefront_social_login->identity($code, $flow);
        if (!$identity) {
            $this->logSocialDiagnostic(
                $provider,
                'identity',
                'identity_verification_failed',
                $this->storefront_social_login->lastDiagnostic()
            );
            show_error('Sign-in could not be verified. Please try again.', 400);
        }

        $linked = $this->db->get_where('client_social_identities', [
            'provider' => $identity['provider'],
            'provider_subject' => $identity['subject'],
        ])->row();
        if ($linked) {
            $user = $this->clients_model->get_client($linked->client_id);
            if (!$user) {
                $this->logSocialDiagnostic($provider, 'account_lookup', 'linked_account_unavailable');
                show_error('This account is unavailable.', 403);
            }
            $this->completeSocialLogin($user, $language);
            return;
        }

        $_SESSION['social_pending'] = [
            'identity' => $identity,
            'token' => bin2hex(random_bytes(32)),
            'expires_at' => time() + 900,
        ];
        if (preg_match('/^\+?373([0-9]{8})$/D', $identity['phone'], $matches)) {
            $_SESSION['social_pending']['provider_phone'] = '+373' . $matches[1];
        }
        redirect('/' . $language . '/auth/social/phone');
    }

    private function socialLoginReady()
    {
        return $this->db->table_exists('client_social_identities') && $this->db->table_exists('sms_login_limits');
    }

    public function social_phone()
    {
        $pending = $_SESSION['social_pending'] ?? null;
        if (!$pending) {
            $this->logSocialDiagnostic('unknown', 'phone_step', 'pending_identity_missing');
            redirect('/' . $this->lclang . '?login=1');
        }
        $provider = $pending['identity']['provider'] ?? 'unknown';
        if (($pending['expires_at'] ?? 0) <= time()) {
            $this->logSocialDiagnostic($provider, 'phone_step', 'pending_identity_expired');
            unset($_SESSION['social_pending']);
            redirect('/' . $this->lclang . '?login=1');
        }
        if (empty($pending['sms_verified'])) unset($pending['verified_phone']);
        $this->output->set_header('Cache-Control: no-store, private');
        $this->output->set_header('X-Robots-Tag: noindex');
        $error = false;
        if ($this->input->method() === 'post') {
            if (!hash_equals($pending['token'], (string) $this->input->post('token'))) {
                $this->logSocialDiagnostic($provider, 'phone_step', 'request_token_invalid');
                show_error('Invalid request.', 400);
            }
            if ($this->input->post('action') === 'send') {
                $error = $this->sendSocialPhoneCode($pending);
            } elseif ($this->input->post('action') === 'verify') {
                $error = $this->verifySocialPhoneCode($pending);
            } elseif ($this->input->post('action') === 'link' && !empty($pending['verified_phone'])) {
                $error = $this->linkSocialIdentity($pending);
            }
            $pending['form_error'] = $error;
        }
        $pending['existing'] = !empty($pending['verified_phone'])
            && count($this->socialPhoneAccounts($pending['verified_phone'])) > 0;
        $_SESSION['social_pending'] = $pending;
        redirect('/' . $this->lclang . '?social_confirm=1', 'location', 303);
    }

    private function sendSocialPhoneCode(array &$pending)
    {
        if (!empty($pending['verified_phone'])) return true;
        $provider = $pending['identity']['provider'] ?? 'unknown';
        $phone = $pending['provider_phone'] ?? preg_replace('/\s+/', '', (string) $this->input->post('phone'));
        if (!preg_match('/^(?:\+373)?([0-9]{8})$/D', $phone, $matches)) {
            $this->logSocialDiagnostic($provider, 'phone_sms', 'phone_format_invalid');
            return true;
        }
        $cooldown = 60 - (time() - ($_SESSION['sms_login_sent_at'] ?? 0));
        if ($cooldown > 0) {
            $this->logSocialDiagnostic($provider, 'phone_sms', 'session_cooldown_active', 'retry_after_seconds=' . $cooldown);
            return true;
        }
        if (!$this->consumeSmsLoginQuota('ip:' . $this->input->ip_address(), 12, 3600)) {
            $this->logSocialDiagnostic($provider, 'phone_sms', 'ip_hourly_limit_reached_or_quota_storage_failed');
            return true;
        }
        if (!$this->consumeSmsLoginQuota('phone:' . $matches[1], 4, 3600)) {
            $this->logSocialDiagnostic($provider, 'phone_sms', 'phone_hourly_limit_reached_or_quota_storage_failed');
            return true;
        }
        $_SESSION['sms_login_sent_at'] = time();
        unset($pending['challenge']);
        $code = (string) random_int(100000, 999999);
        if (!$this->sendSMS($matches[1], $code, $provider)) {
            $this->logSocialDiagnostic($provider, 'phone_sms', 'sms_provider_delivery_failed');
            return true;
        }
        $pending['challenge'] = [
            'phone' => '+373' . $matches[1],
            'hash' => password_hash($code, PASSWORD_DEFAULT),
            'expires_at' => time() + 300,
            'attempts' => 0,
        ];
        return false;
    }

    private function verifySocialPhoneCode(array &$pending)
    {
        $provider = $pending['identity']['provider'] ?? 'unknown';
        $challenge = $pending['challenge'] ?? null;
        if (!$challenge) {
            $this->logSocialDiagnostic($provider, 'phone_verify', 'challenge_missing');
            unset($pending['challenge']);
            return true;
        }
        if ($challenge['expires_at'] <= time()) {
            $this->logSocialDiagnostic($provider, 'phone_verify', 'challenge_expired');
            unset($pending['challenge']);
            return true;
        }
        if ($challenge['attempts'] >= 5) {
            $this->logSocialDiagnostic($provider, 'phone_verify', 'attempt_limit_reached');
            unset($pending['challenge']);
            return true;
        }
        $pending['challenge']['attempts']++;
        $code = (string) $this->input->post('code');
        if (!preg_match('/^[0-9]{6}$/D', $code) || !password_verify($code, $challenge['hash'])) {
            $this->logSocialDiagnostic(
                $provider,
                'phone_verify',
                'code_invalid',
                'attempt=' . (int) $pending['challenge']['attempts']
            );
            return true;
        }
        $pending['verified_phone'] = $challenge['phone'];
        $pending['sms_verified'] = true;
        unset($pending['challenge']);
        return false;
    }

    private function socialPhoneAccounts($phone)
    {
        $normalized = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '')";
        $local = substr($phone, -8);
        return $this->db->query(
            "SELECT id, phone, active FROM clients WHERE $normalized IN (?, ?, ?) LIMIT 2",
            ['373' . $local, '0' . $local, $local]
        )->result();
    }

    private function linkSocialIdentity(array &$pending)
    {
        $identity = $pending['identity'] ?? [];
        $provider = $identity['provider'] ?? 'unknown';
        $fail = function ($reason) use ($provider) {
            $this->logSocialDiagnostic($provider, 'account_link', $reason);
            return true;
        };
        if (empty($pending['sms_verified'])) return $fail('sms_not_verified');
        $phone = $pending['verified_phone'];
        $accounts = $this->socialPhoneAccounts($phone);
        if (count($accounts) > 1) return $fail('multiple_accounts_for_phone');
        $user = null;
        if ($accounts) {
            if (empty($accounts[0]->active)) return $fail('account_inactive');
            $user = $this->clients_model->get_client($accounts[0]->id);
            if (!$user || (int) $user->id !== (int) $accounts[0]->id || empty($user->active)) return $fail('account_lookup_failed');
        } else {
            foreach (['name', 'surname', 'email'] as $field) {
                $value = trim((string) ($identity[$field] ?? ''));
                if ($value === '') {
                    $input = $this->input->post($field);
                    $value = is_string($input) ? trim($input) : '';
                    $limit = $field === 'email' ? 254 : 60;
                    $pending['registration_draft'][$field] = mb_substr($value, 0, $limit);
                    if ($value === '' || mb_strlen($value) > $limit || preg_match('/[\x00-\x1f\x7f]/', $value)) {
                        return $fail('registration_details_invalid');
                    }
                }
                $identity[$field] = $value;
            }
            if (strlen($identity['email']) > 254 || !filter_var($identity['email'], FILTER_VALIDATE_EMAIL)
                || $this->input->post('consent') !== '1') return $fail('registration_details_invalid');
        }

        $lock = 'vn_social_login_link';
        if ((int) $this->db->query('SELECT GET_LOCK(?, 3) AS acquired', [$lock])->row()->acquired !== 1) return $fail('link_lock_unavailable');
        $linkedId = null;
        try {
            $this->db->trans_begin();
            $currentAccounts = $this->socialPhoneAccounts($phone);
            $alreadyLinked = $this->db->get_where('client_social_identities', [
                'provider' => $identity['provider'],
                'provider_subject' => $identity['subject'],
            ])->row();
            $failureReason = $alreadyLinked ? 'identity_already_linked' : 'account_changed_or_unavailable';
            if (!$alreadyLinked && $user && count($currentAccounts) === 1
                && (int) $currentAccounts[0]->id === (int) $user->id && !empty($currentAccounts[0]->active)) {
                $sameProvider = $this->db->get_where('client_social_identities', [
                    'provider' => $identity['provider'], 'client_id' => $user->id,
                ])->row();
                if (!$sameProvider) $linkedId = (int) $user->id;
                else $failureReason = 'account_already_has_provider';
            } elseif (!$alreadyLinked && !$user && !$currentAccounts
                && !$this->db->where('email', $identity['email'])->count_all_results('clients')) {
                $created = $this->db->insert('clients', [
                    'name' => mb_substr($identity['name'], 0, 60),
                    'surname' => mb_substr($identity['surname'], 0, 60),
                    'email' => $identity['email'],
                    'phone' => $phone,
                    'active' => 1,
                    'code' => 1,
                    'password' => sha1(random_bytes(32)),
                ]);
                if ($created) $linkedId = (int) $this->db->insert_id();
                else $failureReason = 'account_insert_failed';
            }
            if (!$linkedId || !$this->db->insert('client_social_identities', [
                'provider' => $identity['provider'],
                'provider_subject' => $identity['subject'],
                'client_id' => $linkedId,
            ]) || !$this->db->trans_status()) {
                $this->db->trans_rollback();
                return $fail($linkedId ? 'identity_write_failed' : $failureReason);
            }
            if ($this->db->field_exists('phone_verified_at', 'clients')) {
                $this->db->where('id', $linkedId)->update('clients', [
                    'phone_verified_at' => date('Y-m-d H:i:s'),
                ]);
            }
            if (!$this->db->trans_status()) {
                $this->db->trans_rollback();
                return $fail('phone_verification_write_failed');
            }
            if (!$this->db->trans_commit()) return $fail('commit_failed');
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
        $user = $this->clients_model->get_client($linkedId);
        if (!$user) return $fail('linked_account_lookup_failed');
        $this->completeSocialLogin($user, $this->lclang);
        return false;
    }

    private function completeSocialLogin($user, $language)
    {
        if (empty($user->email) || !session_regenerate_id(true)) show_error('Unable to start account session.', 500);
        $this->clearReferralAttributionOnAccountChange($user->id);
        unset($_SESSION['social_pending']);
        $_SESSION['user_id'] = $user->id;
        $_SESSION['user_login'] = $user->email;
        $_SESSION['usr_key'] = hash('sha512', $user->email . $user->password);
        $_SESSION['isb2b'] = (bool) $user->isb2b;
        sync_creator_session_preferences($user);
        $this->workappGet($user);
        $accountUri = $language === $this->lclang ? ($this->data['menu']['all'][$this->page_id]->uri ?? '') : '';
        if ($accountUri === '') $accountUri = $language === 'ro' ? 'contul-meu' : 'lichnyiy-kabinet';
        redirect('/' . $language . '/' . $accountUri . '?cabinet');
    }

    private function consumeSmsLoginQuota($scope, $limit, $seconds)
    {
        $now = time();
        $bucket = hash('sha256', $scope . ':' . intdiv($now, $seconds));
        $written = $this->db->query('INSERT INTO sms_login_limits (bucket, hits, expires_at) VALUES (?, 1, ?)
            ON DUPLICATE KEY UPDATE hits = IF(hits < ?, hits + 1, hits)',
            [$bucket, $now + $seconds, $limit]);
        return $written && $this->db->affected_rows() > 0;
    }

    private function smsLoginResponse(array $payload)
    {
        $this->output->set_header('Cache-Control: no-store');
        $this->output->set_content_type('application/json')->set_output(json_encode($payload));
    }

    private function normalizeSmsLoginPhone($value)
    {
        $digits = preg_replace('/\D+/', '', (string) $value);
        if (substr($digits, 0, 3) === '373') {
            $digits = substr($digits, 3);
        } elseif (substr($digits, 0, 1) === '0') {
            $digits = substr($digits, 1);
        }

        return preg_match('/^[0-9]{8}$/D', $digits) ? '+373' . $digits : false;
    }

    private function storefrontAccountsByPhone($phone)
    {
        $local = substr(preg_replace('/\D+/', '', (string) $phone), -8);
        $normalized = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '')";

        return $this->db->query(
            "SELECT id, phone, active, code FROM clients WHERE $normalized IN (?, ?, ?) LIMIT 2",
            ['373' . $local, '0' . $local, $local]
        )->result();
    }

    private function markStorefrontPhoneVerified($clientId)
    {
        if (!$this->db->field_exists('phone_verified_at', 'clients')) {
            return false;
        }

        return $this->db->where('id', (int) $clientId)->update('clients', [
            'phone_verified_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function establishSmsLogin($user)
    {
        if (!$user || !session_regenerate_id(true)) {
            return false;
        }

        $this->clearReferralAttributionOnAccountChange($user->id);
        $_SESSION['user_id'] = (int) $user->id;
        $_SESSION['user_login'] = (string) $user->email;
        $_SESSION['usr_key'] = hash('sha512', $user->email . $user->password);
        $_SESSION['isb2b'] = !empty($user->isb2b);
        sync_creator_session_preferences($user);

        return true;
    }

    public function sms_login_request()
    {
        if ($this->input->method() !== 'post' || !$this->input->is_ajax_request()) show_404();
        $phone = $this->normalizeSmsLoginPhone($this->input->post('number'));
        if (!$phone) {
            return $this->smsLoginResponse(['error' => $this->lclang === 'ro' ? 'Verificați numărul de telefon.' : 'Проверьте номер телефона.']);
        }
        $number = substr($phone, -8);
        $purpose = $this->input->post('purpose') === 'link_card' ? 'link_card' : 'login';
        $client = null;

        if ($purpose === 'link_card') {
            $clientId = (int) ($_SESSION['user_id'] ?? 0);
            $client = $clientId ? $this->clients_model->get_client($clientId) : null;
            if (!$client || $this->normalizeSmsLoginPhone($client->phone ?? '') !== $phone) {
                return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                    ? 'Intrați în cont și folosiți numărul salvat în profil.'
                    : 'Войдите в аккаунт и подтвердите номер, указанный в профиле.']);
            }
        } else {
            $accounts = $this->storefrontAccountsByPhone($phone);
            if (count($accounts) > 1) {
                return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                    ? 'Pentru acest număr există mai multe conturi. Contactați serviciul de asistență.'
                    : 'Для этого номера найдено несколько аккаунтов. Обратитесь в поддержку.']);
            }
            if ($accounts) {
                if (empty($accounts[0]->active)) {
                    return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                        ? 'Contul este dezactivat. Contactați serviciul de asistență.'
                        : 'Аккаунт отключён. Обратитесь в поддержку.']);
                }
                $client = $this->clients_model->get_client($accounts[0]->id);
            }
        }

        if (!$this->db->table_exists('sms_login_limits')) {
            return $this->smsLoginResponse(['error' => $this->lclang === 'ro' ? 'Autentificarea prin SMS nu este disponibilă momentan.' : 'Вход по SMS пока недоступен.']);
        }
        $now = time();
        if (($now - ($_SESSION['sms_login_sent_at'] ?? 0)) < 45
            || !$this->consumeSmsLoginQuota('ip:' . $this->input->ip_address(), 12, 3600)
            || !$this->consumeSmsLoginQuota('phone:' . $number, 4, 3600)) {
            return $this->smsLoginResponse(['error' => $this->lclang === 'ro' ? 'Încercați din nou mai târziu.' : 'Попробуйте запросить код позже.']);
        }
        $this->db->where('expires_at <', $now)->delete('sms_login_limits');
        $code = (string) random_int(100000, 999999);
        $_SESSION['sms_login_sent_at'] = $now;
        $_SESSION['sms_login_challenge'] = [
            'client_id' => $client ? (int) $client->id : 0,
            'phone' => $phone,
            'purpose' => $purpose,
            'hash' => password_hash($code, PASSWORD_DEFAULT),
            'expires_at' => $now + 300,
            'attempts' => 0,
        ];
        if (!$this->sendSMS($number, $code)) {
            unset($_SESSION['sms_login_challenge']);
            return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                ? 'Nu am putut trimite SMS-ul. Încercați din nou mai târziu.'
                : 'Не удалось отправить SMS. Попробуйте позже.']);
        }
        return $this->smsLoginResponse(['code_auth' => 1, 'number' => $number, 'purpose' => $purpose]);
    }

    public function sms_login_verify()
    {
        if ($this->input->method() !== 'post' || !$this->input->is_ajax_request()) show_404();
        $challenge = $_SESSION['sms_login_challenge'] ?? null;
        $code = (string) $this->input->post('password');
        $error = $this->lclang === 'ro'
            ? 'Cod incorect sau expirat. Verificați codul ori solicitați unul nou.'
            : 'Неверный код или срок его действия истёк. Проверьте цифры или запросите новый код.';
        if (!$challenge || $challenge['expires_at'] <= time() || $challenge['attempts'] >= 5) {
            unset($_SESSION['sms_login_challenge']);
            return $this->smsLoginResponse(['error' => $error]);
        }
        $_SESSION['sms_login_challenge']['attempts']++;
        if (!preg_match('/^[0-9]{6}$/D', $code) || !password_verify($code, $challenge['hash'])) {
            return $this->smsLoginResponse(['error' => $error]);
        }
        unset($_SESSION['sms_login_challenge']);

        if (($challenge['purpose'] ?? 'login') === 'link_card') {
            $clientId = (int) ($_SESSION['user_id'] ?? 0);
            if (!$clientId || $clientId !== (int) $challenge['client_id']) {
                return $this->smsLoginResponse(['error' => $error]);
            }
            $user = $this->clients_model->get_client($clientId);
            if (!$user || $this->normalizeSmsLoginPhone($user->phone ?? '') !== $challenge['phone']
                || !$this->markStorefrontPhoneVerified($clientId)) {
                return $this->smsLoginResponse(['error' => $error]);
            }
            $loyalty = $this->workappGet($user);
            return $this->smsLoginResponse([
                'success' => 1,
                'card_linked' => !empty($loyalty['customer_code']),
                'message' => !empty($loyalty['customer_code'])
                    ? ($this->lclang === 'ro' ? 'Cardul de fidelitate a fost conectat.' : 'Карта лояльности привязана.')
                    : ($this->lclang === 'ro' ? 'Numărul a fost confirmat. Cardul nu a putut fi găsit acum.' : 'Номер подтверждён. Сейчас не удалось найти карту в 1С.'),
            ]);
        }

        $user = (int) $challenge['client_id'] > 0
            ? $this->clients_model->get_client($challenge['client_id'])
            : null;
        if ($user) {
            if (!$this->markStorefrontPhoneVerified($user->id) || !$this->establishSmsLogin($user)) {
                return $this->smsLoginResponse(['error' => $error]);
            }
            $this->workappGet($user);
            return $this->smsLoginResponse(['success' => 1]);
        }

        if (count($this->storefrontAccountsByPhone($challenge['phone'])) > 0) {
            return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                ? 'Contul s-a modificat. Solicitați un cod nou.'
                : 'Аккаунт изменился. Запросите новый код.']);
        }
        $profileToken = bin2hex(random_bytes(32));
        $_SESSION['sms_login_profile_pending'] = [
            'phone' => $challenge['phone'],
            'token' => $profileToken,
            'expires_at' => time() + 600,
        ];
        return $this->smsLoginResponse([
            'profile_required' => 1,
            'phone' => substr($challenge['phone'], -8),
            'token' => $profileToken,
        ]);
    }

    public function sms_login_complete_profile()
    {
        if ($this->input->method() !== 'post' || !$this->input->is_ajax_request()) show_404();
        $pending = $_SESSION['sms_login_profile_pending'] ?? null;
        $token = (string) $this->input->post('token');
        if (!$pending || ($pending['expires_at'] ?? 0) <= time()
            || !is_string($pending['token'] ?? null) || !hash_equals($pending['token'], $token)) {
            unset($_SESSION['sms_login_profile_pending']);
            return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                ? 'Verificarea a expirat. Solicitați un cod SMS nou.'
                : 'Срок подтверждения истёк. Запросите новый SMS-код.']);
        }
        if (!$this->db->field_exists('phone_verified_at', 'clients')) {
            return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                ? 'Înregistrarea prin SMS nu este disponibilă momentan.'
                : 'Создание аккаунта по SMS пока не настроено.']);
        }

        $name = trim((string) $this->input->post('name', true));
        $surname = trim((string) $this->input->post('surname', true));
        $email = strtolower(trim((string) $this->input->post('email', true)));
        if ($this->input->post('consent') !== '1'
            || $name === '' || $surname === '' || mb_strlen($name) > 60 || mb_strlen($surname) > 60
            || preg_match('/[\x00-\x1f\x7f]/', $name . $surname)
            || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                ? 'Completați corect datele și acordați consimțământul.'
                : 'Проверьте имя, фамилию, почту и согласие на обработку данных.']);
        }
        if ($this->db->where('email', $email)->count_all_results('clients') > 0) {
            return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                ? 'Acest e-mail este deja folosit.'
                : 'Этот e-mail уже используется.']);
        }

        $phone = $pending['phone'];
        $lockName = 'vn_sms_signup_' . substr(hash('sha256', $phone), 0, 32);
        if ((int) $this->db->query('SELECT GET_LOCK(?, 3) AS acquired', [$lockName])->row()->acquired !== 1) {
            return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                ? 'Încercați din nou.'
                : 'Попробуйте ещё раз.']);
        }

        $clientId = 0;
        try {
            $this->db->trans_begin();
            if ($this->storefrontAccountsByPhone($phone)
                || $this->db->where('email', $email)->count_all_results('clients') > 0) {
                $this->db->trans_rollback();
                unset($_SESSION['sms_login_profile_pending']);
                return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                    ? 'Contul există deja. Încercați să vă autentificați.'
                    : 'Аккаунт уже существует. Попробуйте войти.']);
            }
            $inserted = $this->db->insert('clients', [
                'name' => $name,
                'surname' => $surname,
                'email' => $email,
                'phone' => $phone,
                'password' => sha1(random_bytes(32)),
                'active' => 1,
                'code' => 1,
                'phone_verified_at' => date('Y-m-d H:i:s'),
            ]);
            if (!$inserted || !$this->db->trans_status()) {
                $this->db->trans_rollback();
                return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                    ? 'Contul nu a putut fi creat. Încercați din nou.'
                    : 'Не удалось создать аккаунт. Попробуйте ещё раз.']);
            }
            $clientId = (int) $this->db->insert_id();
            if (!$this->db->trans_commit()) {
                return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                    ? 'Contul nu a putut fi creat.'
                    : 'Не удалось создать аккаунт.']);
            }
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
        }

        $user = $this->clients_model->get_client($clientId);
        if (!$user || !$this->establishSmsLogin($user)) {
            return $this->smsLoginResponse(['error' => $this->lclang === 'ro'
                ? 'Contul a fost creat, dar autentificarea nu a pornit.'
                : 'Аккаунт создан, но войти не удалось.']);
        }
        $this->record_consent_event(
            $clientId,
            'personal_data_processing',
            true,
            'sms_registration',
            $this->lclang === 'ro'
                ? 'Consimțământ pentru prelucrarea datelor la înregistrarea prin SMS.'
                : 'Согласие на обработку данных при регистрации по SMS.',
            $email,
            $phone
        );
        unset($_SESSION['sms_login_profile_pending']);
        $this->workappGet($user);
        return $this->smsLoginResponse(['success' => 1]);
    }

    public function registration()
    {
        $page = $this->menu_model->get_page_data_by_id($this->clang, 10);
        if (empty($page)) throw_on_404();

        if (!empty($this->data['client_info'])) {
            redirect('/' . $this->lclang . '/' . $this->data['menu']['all'][$this->page_id]->uri);
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index, true);
            }

            function getCaptcha($SecretKey)
            {
                $Response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=6Lda72IeAAAAAPvU_i2gWFvLzsRoOVQNXFnSRa9z&response={$SecretKey}");
                $Return = json_decode($Response);
                return $Return;
            }

            if (!empty($post['email']) && !empty($post['password'])) {
                $all_users = $this->clients_model->check_email($post['email']);
                if (!empty($all_users)) {
                    $this->data['error'] = REGISTRATION_ERROR_EMAIL;
                } elseif ($post['password'] != $post['password_check']) {
                    $this->data['error'] = REGISTRATION_ERROR_PASS;
                } else {
                    $post["password"] = sha1($post["password"]);
                    unset($post['password_check']);
                    $post['mail_subscribe'] = !empty($post['register_newsletters']) ? 1 : 0;
                    unset($post['register_check'], $post['register_newsletters']);

                    if ($this->db->insert('clients', $post)) {
                        $registeredClientId = $this->db->insert_id();
                        $this->record_consent_event(
                            $registeredClientId,
                            'email_marketing',
                            !empty($post['mail_subscribe']),
                            'registration',
                            $this->lclang === 'ro'
                                ? 'Preferința pentru comunicări comerciale selectată la înregistrare.'
                                : 'Настройка маркетинговых коммуникаций, выбранная при регистрации.',
                            $post['email'],
                            $post['number']
                        );
                        $this->email_registration($post);
                        $this->workappPost(array(
                            'phone' => $post['number'],
                            'name' => !empty($post['name']) ? $post['name'] : '',
                            'surname' => !empty($post['surname']) ? $post['surname'] : '',
                            'birthday' => !empty($post['birthday']) ? $post['birthday'] : '',
                        ));
                        $this->data['success'] = REGISTRATION_EMAIL_ACTIVE;
                        redirect(
                        	'/'
                        	. $this->lclang
                        	. '/?registration=success'
                        );
                    } else {
                        $this->data['error'] = REGISTRATION_ERROR;
                    }
                }
            } else {
                $this->data['error'] = REGISTRATION_ERROR;
            }
        }

        $this->data['lang_urls'] = array(
            'ro' => '' . $page->uriRO,
            'ru' => '' . $page->uriRU,
        );
        $this->data['class_page'] = '';

        $this->data['inner_view'] = 'pages/account/registration';
        $this->data['page'] = $page;
        $this->loadOGImgData($page);
        $this->_init_seo_data($page);
        $this->_render();
    }

    public function registration_form()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index, true);
            }

            $response = array();

            function getCaptcha($SecretKey)
            {
                $Response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=6Lda72IeAAAAAPvU_i2gWFvLzsRoOVQNXFnSRa9z&response={$SecretKey}");
                $Return = json_decode($Response);
                return $Return;
            }

            if (!empty($post['email']) && !empty($post['number'])) {
                $user_email = $this->clients_model->check_email($post['email']);
                if (empty($user_email)) {
                    $post['number'] = str_replace(" ", '', $post['number']);
                    $post['number'] = '+373' . substr($post['number'], -8);
                    $user_number = $this->clients_model->check_number(str_replace(" ", '', $post['number']));

                    if (empty($user_number)) {
                        if (empty($post['password'])) {
                            $post['password'] = rand(100000, 999999);
                            $post['password_check'] = rand(100000, 999999);
                        }

                        if (!isset($post['password_check']) || $post['password'] === $post['password_check']) {
                            $code = rand(100000, 999999);
                            $data = array(
                                'name' => trim(
                                    mb_substr(trim((string) ($post['first_name'] ?? '')), 0, 60) . ' ' .
                                    mb_substr(trim((string) ($post['last_name'] ?? '')), 0, 60)
                                ),
                                'active' => 1,
                                'phone' => str_replace(" ", '', $post['number']),
                                'email' => $post['email'],
                                'password' => sha1($post["password"]),
                                'code' => $code,
                            );
                            $data['mail_subscribe'] = !empty($post['register_newsletters']) ? 1 : 0;
                            if ($this->db->insert('clients', $data)) {
                                $clientId = $this->db->insert_id();
                                $this->record_consent_event(
                                    $clientId,
                                    'email_marketing',
                                    !empty($data['mail_subscribe']),
                                    'registration',
                                    $this->lclang === 'ro'
                                        ? 'Preferința pentru comunicări comerciale selectată la înregistrare.'
                                        : 'Настройка маркетинговых коммуникаций, выбранная при регистрации.',
                                    $data['email'],
                                    $data['phone']
                                );
                                $number = substr($post['number'], -8);

                                $smsSent = $this->sendSMS(
                                    $number,
                                    $code
                                );

                                if ($smsSent) {
                                    $response['code_auth'] = 1;
                                    $response['number'] = $number;
                                    $_SESSION['pending_welcome_registration_id'] = (int) $clientId;
                                    $_SESSION['registration_code_sent_at'] = time();
                                } else {
                                    $this->db
                                        ->where('id', $clientId)
                                        ->delete('clients');

                                    $response['error'] = $this->lclang === 'ro'
                                        ? 'Codul SMS nu a putut fi trimis. Încercați din nou mai târziu.'
                                        : 'Не удалось отправить SMS-код. Попробуйте позже.';
                                }
                            } else {
                                $response['error'] = REGISTRATION_ERROR;
                            }
                        } else {
                            $response['error'] = PASSWORD_CHECK_ERROR;
                        }
                    } else {
                        $response['error'] = REGISTRATION_ERROR_PHONE;
                    }
                } else {
                    $response['error'] = REGISTRATION_ERROR_EMAIL;
                }
            } else {
                $response['error'] = REGISTRATION_ERROR;
            }
            echo json_encode($response);
        } else {
            throw_on_404();
        }
    }

    public function registration_code_resend()
    {
        if ($this->input->method() !== 'post' || !$this->input->is_ajax_request()) {
            show_404();
        }

        $clientId = (int) ($_SESSION['pending_welcome_registration_id'] ?? 0);
        $now = time();
        $error = $this->lclang === 'ro'
            ? 'Nu am putut retrimite codul. Încercați din nou mai târziu.'
            : 'Не удалось отправить код повторно. Попробуйте позже.';

        if (!$clientId) {
            return $this->smsLoginResponse(['error' => $error]);
        }
        if (($now - ($_SESSION['registration_code_sent_at'] ?? 0)) < 45) {
            return $this->smsLoginResponse(['error' => $error]);
        }
        if (!$this->db->table_exists('sms_login_limits')
            || !$this->consumeSmsLoginQuota('ip:' . $this->input->ip_address(), 12, 3600)) {
            return $this->smsLoginResponse(['error' => $error]);
        }

        $client = $this->db
            ->select('id, phone, code')
            ->where('id', $clientId)
            ->get('clients')
            ->row();
        if (!$client || (string) $client->code === '1') {
            unset($_SESSION['pending_welcome_registration_id']);
            return $this->smsLoginResponse(['error' => $error]);
        }

        $number = substr(preg_replace('/\D+/', '', (string) $client->phone), -8);
        if (!preg_match('/^[0-9]{8}$/D', $number)
            || !$this->consumeSmsLoginQuota('phone:' . $number, 4, 3600)) {
            return $this->smsLoginResponse(['error' => $error]);
        }

        $code = (string) random_int(100000, 999999);
        $updated = $this->db
            ->where('id', $clientId)
            ->update('clients', ['code' => $code]);
        if ($updated === false) {
            return $this->smsLoginResponse(['error' => $error]);
        }
        if (!$this->sendSMS($number, $code)) {
            $this->db
                ->where('id', $clientId)
                ->update('clients', ['code' => $client->code]);
            return $this->smsLoginResponse(['error' => $error]);
        }

        $_SESSION['registration_code_sent_at'] = $now;
        return $this->smsLoginResponse(['success' => 1]);
    }

    public function login_form_code()
    {

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $response = array();
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index);
            }
            if (!empty($post['number']) && !empty($post['password'])) {
                $post['number'] = str_replace(" ", '', $post['number']);
                $post['number'] = '+373' . substr($post['number'], -8);

                $user = $this->clients_model->login_code($post['number'], $post["password"]);

                if (!empty($user)) {
                    $verifiedRegistration = ['code' => '1'];
                    if ($this->db->field_exists('phone_verified_at', 'clients')) {
                        $verifiedRegistration['phone_verified_at'] = date('Y-m-d H:i:s');
                    }
                    $this->db->where('id', $user->id)->update('clients', $verifiedRegistration);

                    if (
                        !empty($_SESSION['pending_welcome_registration_id'])
                        && (int) $_SESSION['pending_welcome_registration_id'] === (int) $user->id
                    ) {
                        $this->load->model('promocodes_model');
                        $welcomePromo = $this->promocodes_model->findByCode('WELCOME18');

                        if ($this->promocodes_model->isWelcomeOfferConfigured($welcomePromo)) {
                            $offerStartedAt = date('Y-m-d H:i:s');
                            $offerExpiresAt = date('Y-m-d H:i:s', time() + (14 * 24 * 60 * 60));

                            $this->db
                                ->where('id', (int) $user->id)
                                ->where('welcome_offer_started_at IS NULL', null, false)
                                ->update('clients', array(
                                    'welcome_offer_started_at' => $offerStartedAt,
                                    'welcome_offer_expires_at' => $offerExpiresAt,
                                ));

                            if ($this->db->affected_rows() > 0) {
                                $_SESSION['cart_promo'] = array('code' => 'WELCOME18');
                                $_SESSION['cart_discount_choice'] = 'promo';
                                unset($_SESSION['welcome_offer_removed']);
                                $response['welcome_offer_expires_at'] = strtotime($offerExpiresAt);
                            }
                        }
                    }

                    unset($_SESSION['pending_welcome_registration_id']);

                    $this->clearReferralAttributionOnAccountChange($user->id);
                    $_SESSION['user_id'] = $user->id;
                    $_SESSION['user_login'] = $user->email;
                    $_SESSION['usr_key'] = hash('sha512', $user->email . $user->password);
                    $_SESSION['isb2b'] = $user->isb2b == 1 ? true : false;
                    sync_creator_session_preferences($user);
                    $response['success'] = 1;

                    $this->workappGet($user);
                } else {
                    $response['post'] = $post;
                    $response['error'] = LOGIN_ERROR_DATE;
                }
            }
            echo json_encode($response);
        } else {
            throw_on_404();
        }
    }

    public function reset_password()
    {
        if (!empty($this->data['client_info'])) {
            redirect('/' . $this->lclang . '/' . $this->data['menu']['all'][$this->page_id]->uri);
        }

        $page = $this->menu_model->get_page_data_by_id($this->clang, 14);
        if (empty($page)) throw_on_404();

        if (empty($_GET['token'])) throw_on_404();

        $email = ilabCrypt($_GET['token'], false);
        $user = $this->clients_model->registration_email($email);

        if (empty($user)) throw_on_404();


        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index, true);
            }
            if (!empty($post["password"]) && !empty($post["password_check"])) {
                if ($post["password"] == $post["password_check"]) {
                    $post["password"] = sha1($post["password"]);
                    $this->db->where('id', $user->id)->update('clients', array('password' => $post["password"]));
                    redirect('/' . $this->lclang . '#login');
                    die();
                } else {
                    $this->data['error'] = RECOVERY_ERROR;
                }
            } else {
                $this->data['error'] = RECOVERY_ERROR;
            }
        }


        $this->data['inner_view'] = 'pages/account/reset_password';
        $this->data['lang_urls'] = array(
            'ro' => '' . $page->uriRO,
            'ru' => '' . $page->uriRU,
        );
        $this->data['class_page'] = '';
        $this->data['page'] = $page;
        $this->loadOGImgData($page);
        $this->_init_seo_data($page);

        $this->_render();
    }

    public function reset_form()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $response = array();
            foreach ($_POST as $index => $item) {
                $post[$index] = $this->input->post($index);
            }
            if (!empty($post['email'])) {

                $user = $this->clients_model->registration_email($post['email']);

                if (!empty($user)) {
                    if ($user->active == 1) {
                        $response['success'] = RESET_SUCCESS;
                        $this->email_reset($user);
                    } else {
                        $response['error'] = LOGIN_ERROR_ACTIVE;
                    }
                } else {
                    $response['post'] = $post;
                    $response['error'] = RESET_ERROR_EMAIL;
                }
            }
            echo json_encode($response);
        } else {
            throw_on_404();
        }
    }

    public function registration_active()
    {

        if (!empty($this->data['client_info'])) {
            redirect('/' . $this->lclang . '/' . $this->data['menu']['all'][$this->page_id]->uri);
        }

        if ($_SERVER['REQUEST_METHOD'] != 'GET') {
            throw_on_404();
        } else {
            if (!empty($_GET['token'])) {
                $email = ilabCrypt($_GET['token'], false);
                $data = array(
                    'active' => 1,
                );
                $this->db->where('email', $email);
                $this->db->update('clients', $data);

                $page = $this->menu_model->get_page_data_by_id($this->clang, 9);
                if (empty($page)) throw_on_404();

                redirect(
                	'/'
                	. $this->lclang
                	. '/?registration=active'
                );
            } else {
                throw_on_404();
            }
        }
    }

    function email_registration($post, $password = '')
    {
        $this->load->library('parser');
        $link = 'https://' . $_SERVER['HTTP_HOST'] . '/' . $this->lclang . '/registration_active?token=' . ilabCrypt($post['email'], true);
        $parse = [
            'link' => $link,
            'password' => $password,
            'name' => $post['email'],
            'EMAIL_REGISTER_ACTIV' => EMAIL_REGISTER_ACTIV,
            'PASSWORD' => PASSWORD,
            'REGISTR_EMAIL_SUBJECT' => REGISTR_EMAIL_SUBJECT,
            'email' => $post['email']
        ];
        $tx = $this->parser->parse('layouts/email/registration', $parse, true);

        //            EMAIL TO SERVER
        $this->load->library('email');
        $config = config_smtp();
        $this->email->initialize($config);
        $this->email->from('noreply@' . $_SERVER['HTTP_HOST'], $_SERVER['HTTP_HOST']);
        $this->email->to($post['email']);
        $this->email->subject(REGISTR_EMAIL_SUBJECT);
        $this->email->message($tx);
        $this->email->send();
    }


    function email_reset($post, $password = '')
    {
        $this->load->library('parser');
        $link = 'https://' . $_SERVER['HTTP_HOST'] . '/' . $this->lclang . '/password_reset?token=' . ilabCrypt($post->email, true);
        $parse = [
            'link' => $link,
            'RESET_INFO_EMAIL' => RESET_INFO_EMAIL,
            'RESET_EMAIL_SUBJECT' => RESET_EMAIL_SUBJECT,
        ];
        $tx = $this->parser->parse('layouts/email/reset', $parse, true);

        //            EMAIL TO SERVER
        $this->load->library('email');
        $config = config_smtp();
        $this->email->initialize($config);
        $this->email->from('noreply@' . $_SERVER['HTTP_HOST'], $_SERVER['HTTP_HOST']);
        $this->email->to($post->email);
        $this->email->subject(RESET_EMAIL_SUBJECT);
        $this->email->message($tx);
        $this->email->send();
    }

    function workappPost($data)
    {

        if (!empty($data['phone'])) {
            $data['phone'] = str_replace("+", '', $data['phone']);
            $data['phone'] = str_replace("(", '', $data['phone']);
            $data['phone'] = str_replace(")", '', $data['phone']);
            if (empty($data['name'])) $data['name'] = 'Client';
            if (empty($data['surname'])) $data['surname'] = ' ';
            if (empty($data['birthday'])) $data['birthday'] = '19950101';
            else {
                $data['birthday'] = date("Ymd", strtotime($data['birthday']));
            }
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => 'http://api.vizaje-nica.com:90/Vizaje-Nica/hs/WORKAPP/PostCustomerInfoByPhone',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
                "Phone": "' . $data['phone'] . '",
                "Name": "' . $data['name'] . '",
                "Surname": "' . $data['surname'] . '",
                "BirthDate": "' . $data['birthday'] . '"
            }',
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json'
                ),
            ));
            $response = curl_exec($curl);
            curl_close($curl);
        }
    }

    function workappGet($data)
    {
        if (empty($data->phone) || empty($data->id)) {
            return;
        }

        $this->load->library('workapp_loyalty');
        $result = $this->workapp_loyalty->syncClient((int) $data->id, (string) $data->phone);
        $this->workapp_loyalty->markSyncAttempt((int) $data->id);
        return $result;
    }

    private function smsProviderSetting($name)
    {
        $value = getenv($name);
        if (($value === false || trim((string) $value) === '') && isset($_SERVER[$name])) {
            $value = $_SERVER[$name];
        }
        if ($value !== false && trim((string) $value) !== '') {
            return trim((string) $value);
        }

        $configuredPath = getenv('VIZAJE_SMS_CONFIG') ?: '';
        $documentRoot = rtrim(FCPATH, '/\\');
        $candidates = $configuredPath !== ''
            ? [$configuredPath]
            : [dirname($documentRoot) . DIRECTORY_SEPARATOR . '.env', $documentRoot . DIRECTORY_SEPARATOR . '.env'];
        foreach (array_unique($candidates) as $path) {
            if (!is_readable($path)) continue;
            $settings = parse_ini_file($path, false, INI_SCANNER_RAW);
            if (is_array($settings) && isset($settings[$name]) && trim((string) $settings[$name]) !== '') {
                return trim((string) $settings[$name]);
            }
        }
        return false;
    }

    public function sendSMS($number, $code, $diagnosticProvider = '')
{
	$text = 'Vizaje-Nica. Cod de autorizare: ' . $code;
	$diagnosticProvider = in_array($diagnosticProvider, ['google', 'telegram'], true)
		? $diagnosticProvider : 'general';
	$smsUsername = $this->smsProviderSetting('VIZAJE_SMS_USERNAME');
	$smsPassword = $this->smsProviderSetting('VIZAJE_SMS_PASSWORD');
	if ($smsUsername === false || $smsPassword === false) {
		log_message('error', 'SMS sending failed: provider=' . $diagnosticProvider . ' reason=credentials_not_configured');
		return false;
	}

	$query = http_build_query([
		'username' => $smsUsername,
		'password' => $smsPassword,

		'from' => 'Vizaje-Nica',
		'to' => '+373' . $number,
		'text' => $text,
		'coding' => 2,
		'charset' => 'utf-8',
	]);

	$url = 'https://messages.inter-mob.com/sms.asp?' . $query;

	$curl = curl_init();

    curl_setopt_array($curl, [
    	CURLOPT_URL => $url,
    	CURLOPT_RETURNTRANSFER => true,
    	CURLOPT_ENCODING => '',
    	CURLOPT_MAXREDIRS => 3,
    
    	CURLOPT_CONNECTTIMEOUT => 10,
    	CURLOPT_TIMEOUT => 20,
    
    	CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
    
    	CURLOPT_FOLLOWLOCATION => true,
    	CURLOPT_SSL_VERIFYHOST => false,
    	CURLOPT_SSL_VERIFYPEER => false,
    	CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    	CURLOPT_CUSTOMREQUEST => 'GET',
    ]);

	$response = curl_exec($curl);

	$curlErrno = curl_errno($curl);

	$httpCode = (int) curl_getinfo(
		$curl,
		CURLINFO_HTTP_CODE
	);

	curl_close($curl);
	$responseBytes = is_string($response) ? strlen($response) : 0;

	if (
		$response === false
		|| $curlErrno !== 0
		|| $httpCode < 200
		|| $httpCode >= 300
	) {
		log_message(
			'error',
			'SMS sending failed: provider='
			. $diagnosticProvider
			. ' http_status='
			. $httpCode
			. ' curl_errno='
			. $curlErrno
			. ' response_bytes='
			. $responseBytes
		);

		return false;
	}

	log_message(
		'debug',
		'SMS delivery accepted: provider='
		. $diagnosticProvider
		. ' http_status='
		. $httpCode
		. ' response_bytes='
		. $responseBytes
	);

	return true;
}

    private function clearReferralAttributionOnAccountChange($newUserId = null)
    {
        if ($newUserId === null) {
            unset($_SESSION['partners_referral_analytics_attribution']);
            return;
        }

        $currentUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
        if ($currentUserId > 0 && $currentUserId !== (int) $newUserId) {
            unset($_SESSION['partners_referral_analytics_attribution']);
        }
    }

    public function logout()
    {
        log_storefront_session_event('account', 'logout');
        $this->clearReferralAttributionOnAccountChange();
        unset($_SESSION['user_id']);
        unset($_SESSION['user_login']);
        unset($_SESSION['usr_key']);
        unset($_SESSION['isb2b']);
        unset($_SESSION['is_creator']);
        unset($_SESSION['creator_widget_enabled'], $_SESSION['creator_b2c_mode']);
        unset($_SESSION['welcome_offer_removed']);
        unset($_SESSION['pending_welcome_registration_id']);

        if (
            !empty($_SESSION['cart_promo']['code'])
            && strtoupper(trim((string) $_SESSION['cart_promo']['code'])) === 'WELCOME18'
        ) {
            unset($_SESSION['cart_promo']);
        }

        redirect('/' . $this->lclang . '/');
    }
}
