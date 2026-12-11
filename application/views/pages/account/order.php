<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ordersPageRo = $lclang === 'ro';
$accountUri = '/' . $lclang . '/' . $menu['all'][15]->uri;
$isCreatorClient = !empty($client_info->is_creator);
?>
<main class="page page--account-area page--account-orders">
    <section class="account account-orders-page">
        <div class="account-profile-mobile-bar" aria-hidden="true"><?= html_escape($menu['all'][16]->title) ?></div>
        <div class="account__container _container">
            <div class="account-mobile-heading">
                <a class="account-mobile-heading__back" href="<?= html_escape($accountUri) ?>" aria-label="<?= $ordersPageRo ? 'Înapoi la contul meu' : 'Назад в личный кабинет' ?>">
                    <img src="/app/img/account/privacy-back.svg" width="20" height="20" alt="">
                    <span><?= $ordersPageRo ? 'Înapoi' : 'Назад' ?></span>
                </a>
            </div>
            <div class="account__content">
                <?php $this->load->view('pages/account/sidebar', array(
                    'accountUri' => $accountUri,
                    'isCreatorClient' => $isCreatorClient,
                    'activeAccountSection' => 'orders',
                )); ?>
                <div class="account__main main-account">
                    <?php $this->load->view('pages/account/back_button', ['backUrl' => $accountUri, 'desktopOnly' => true]); ?>
                    <?php $this->load->view('pages/account/orders_list', array(
                        'orders' => $orders,
                        'menu' => $menu,
                        'lclang' => $lclang,
                    )); ?>
                </div>
            </div>
        </div>
    </section>
</main>
<script src="<?= asset_url('app/js/components/account-orders.js') ?>" defer></script>
