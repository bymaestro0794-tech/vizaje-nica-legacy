<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use JasonGrimes\Paginator;

class Offers extends FrontEndController
{
    private $page_id;
    private $per_page;

    public function __construct() {
        parent::__construct();
        $this->page_id = 9;
        $this->per_page = 20;
        $this->load->model('offers_model');
        $this->load->model('products_model');
        $this->load->model('brands_model');

        $this->data['body_class'] = 'offers';
    }

    private function _init_seo_data($page) {
        $this->data['page_title'] = (!empty($page->title)) ? $page->title : "";
        $this->data['page_name'] = $page->title;
        $this->data['text_for_layout'] = (!empty($page->text)) ? $page->text : $page->title;
        $this->data['keywords_for_layout'] = (!empty($page->seo_keywords)) ? $page->seo_keywords : "";
        $this->data['description_for_layout'] = (!empty($page->seo_desc)) ? $page->seo_desc : "";
        $this->data['otitle'] = $page->seo_title;
        $this->data['breadcrumbs'] = $this->breadcrumbs;
        $this->data['class_page'] = '_webp';
    }

    private function loadOGImgData($page, $dir = 'menu') {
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

    public function index() {
        $page = $this->menu_model->get_page_data_by_id($this->clang, $this->page_id);
        if (empty($page)) throw_on_404();

        $this->breadcrumbs[] = $this->_generate_bc_data($page->title, $page->uri);

        foreach(language(true) as $lang){
            $array = $lang.'_urls';
            $uri = 'uri'.strtoupper($lang);
            $this->{$array}[] = $page->{$uri};
        }

        $this->data['offers'] = $this->offers_model->get_offers($this->clang);


        $this->loadOGImgData($page);
        $this->_init_seo_data($page);

        $this->data['inner_view'] = 'pages/offers/index';
        $this->data['page'] = $page;

        $this->data['lang_urls'] = array(
            'ro' => '' . $page->uriRO,
            'ru' => '' . $page->uriRU,
        );

        $this->_render();
    }

    public function items() {

        $page = $this->menu_model->get_page_data_by_id($this->clang, $this->page_id);
        if (empty($page)) throw_on_404();

        $offer = $this->offers_model->get_offers_data_by_uri($this->clang, $this->uri3);
        if (empty($offer)) throw_on_404();
        $offer->is_expired = !empty($offer->date_to)
            && $offer->date_to !== '0000-00-00'
            && $offer->date_to < date('Y-m-d');

        $this->breadcrumbs[] = $this->_generate_bc_data($page->title, $page->uri);

        foreach(language(true) as $lang){
            $array = $lang.'_urls';
            $uri = 'uri'.strtoupper($lang);
            $this->{$array}[] = $page->{$uri};
        }

        $pagination_nr = @$_GET['page'];
        if (empty($pagination_nr) || $pagination_nr < 1) $pagination_nr = 1;
        $start = ($pagination_nr - 1) * $this->per_page;

        $product_all = $offer->is_expired ? array() : $this->products_model->get_all_products_offers($offer->id);
        $products = $offer->is_expired
            ? array()
            : $this->products_model->get_products_offers_pag($this->clang, $start, $this->per_page, $offer->id);
        $count = count($product_all);

        $uri_parts = explode('?', $_SERVER['REQUEST_URI'], 2);
        $string = '';

        $urlPattern = $uri_parts[0] . '?' . $string . 'page=(:num)';
        $paginator = new Paginator(
            $count,
            $this->per_page,
            $pagination_nr,
            $urlPattern
        );
        $paginator->setMaxPagesToShow(5);
        $this->data['page_url'] = '/' . $this->uri1 . '/' . $this->uri2;
        $this->data['paginator'] = $paginator;

        $this->data['products'] = $products;
        $this->data['products_count'] = $count;
        $this->data['show_from'] = $start;
        $this->data['show_to'] = $start + $this->per_page;

        if (!empty($product_all)) {
//                Features Start
            $this->data['brands'] = $this->brands_model->get_brands_category($product_all);

            $price_max = $this->products_model->get_all_products_price_max($product_all);
            $this->data['price_max'] = $price_max->price;
            $price_min = $this->products_model->get_all_products_price_min($product_all);
            $this->data['price_min'] = $price_min->price;
//                Features END
        }

        $this->loadOGImgData($offer);
        $this->_init_seo_data($offer);

        $this->data['inner_view'] = 'pages/offers/items';
        $this->data['page'] = $page;
        $this->data['offer'] = $offer;

        $this->data['lang_urls'] = array(
            'ro' => '' . $page->uriRO . '/' . $offer->uriRO,
            'ru' => '' . $page->uriRU . '/' . $offer->uriRU,
        );

        $this->_render();
    }

    public function filter_offer()
    {
        check_if_POST();

        if (!empty($_GET['offer_id'])){
            $offer = $this->offers_model->get_offers_data_by_id($this->clang, $_GET['offer_id']);
        } else {
            die();
        }

        $pagination_nr = @$_GET['page'];
        if (empty($pagination_nr) || $pagination_nr < 1) $pagination_nr = 1;
        $start = ($pagination_nr - 1) * $this->per_page;

        $product_all = $this->products_model->get_all_products_offers($offer->id);
        $products = $this->products_model->get_products_offers_pag($this->clang, $start, $this->per_page, $offer->id);
        $count = count($product_all);

        $uri_parts = explode('?', $_SERVER['REQUEST_URI'], 2);
        $string = '';

        $urlPattern = $uri_parts[0] . '?' . $string . 'page=(:num)';
        $paginator = new Paginator(
            $count,
            $this->per_page,
            $pagination_nr,
            $urlPattern
        );
        $paginator->setMaxPagesToShow(5);
        $this->data['page_url'] = '/' . $this->uri1 . '/' . $this->uri2;
        $this->data['paginator'] = $paginator;

        $this->data['products'] = $products;
        $this->data['products_count'] = $count;
        $this->data['show_from'] = $start;
        $this->data['show_to'] = $start + $this->per_page;

        $html = $this->load->view('pages/catalog/_filterproducts', $this->data, true);
        $count = str_replace('{count}', $count, FOUND_PRODUCTS);

        echo json_encode(array('count'=>$count,'html'=>$html));

    }
}
