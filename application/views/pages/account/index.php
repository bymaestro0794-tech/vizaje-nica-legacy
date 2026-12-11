<?php
if (isset($_GET['personal-data'])) {
    $this->load->view('pages/account/personal_data');
    return;
}
$isCreatorClient = !empty($client_info->is_creator);
$isCreatorSection = $isCreatorClient && isset($_GET['creator']);
$isAccountDashboard = !isset($_GET['bonus'])
    && !isset($_GET['orders'])
    && !isset($_GET['favorite'])
    && !isset($_GET['notifications'])
    && !isset($_GET['profile'])
    && !$isCreatorSection;
$accountUri = '/' . $lclang . '/' . $menu['all'][15]->uri;
$accountSectionTitle = $page_name;
$accountWheelEligible = !empty($client_info->id);
$creatorApplicationForDraft = isset($creator_program_application) && is_array($creator_program_application)
    ? $creator_program_application
    : null;
$clearCreatorApplicationDraft = !empty($creator_application_submitted_notice)
    || ($creatorApplicationForDraft && in_array($creatorApplicationForDraft['status'] ?? '', array('pending', 'approved'), true));

if ($clearCreatorApplicationDraft && !empty($client_info->id)) {
    $creatorApplicationDraftKey = 'vizaje.creator-application.draft.v1.' . (int) $client_info->id;
    ?>
    <script>
    try { localStorage.removeItem(<?= json_encode($creatorApplicationDraftKey, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>); } catch (error) {}
    </script>
    <?php
}

if (isset($_GET['orders'])) {
    $accountSectionTitle = $menu['all'][16]->title;
} elseif (isset($_GET['favorite'])) {
    $accountSectionTitle = $menu['all'][17]->title;
} elseif (isset($_GET['bonus'])) {
    $accountSectionTitle = $menu['all'][30]->title;
} elseif (isset($_GET['notifications'])) {
    $accountSectionTitle = $lclang === 'ro' ? 'Setări notificări' : 'Настройки уведомлений';
} elseif ($isCreatorSection) {
    $accountSectionTitle = $lclang === 'ro' ? 'Panoul creatorului' : 'Кабинет креатора';
}

$giftCertificateUri = $lclang === 'ro'
    ? '/ro/catalog/certificate/107557'
    : '/ru/katalog/sertifikatyi/107557';
?>
<main class="page page--account-area <?= $isAccountDashboard ? 'page--account-dashboard' : '' ?> <?= isset($_GET['profile']) ? 'page--account-profile' : '' ?> <?= isset($_GET['favorite']) ? 'page--account-favorites' : '' ?> <?= isset($_GET['orders']) ? 'page--account-orders' : '' ?> <?= $isCreatorSection ? 'page--account-creator' : '' ?> <?= (isset($_GET['bonus']) || isset($_GET['notifications'])) ? 'page--account-preferences' : '' ?>">
    <section class="breacrums">
        <div class="breacrums__container _container">
            <ul class="breacrums__list">
                <li class="breacrums__item">
                    <a href="/<?= $lclang ?>" class="breadcrums__link"><?= $home_bc_title ?></a>
                </li>
                <li class="breacrums__item">
                    <p class="breacrums__name"><?= $page_name ?></p>
                </li>
            </ul>
        </div>
    </section>
    <section class="account <?= $isAccountDashboard ? 'account--dashboard' : '' ?> <?= (($site_theme_key ?? 'default') === 'new_year') ? 'account--new-year' : '' ?>">
        <?php if (($site_theme_key ?? 'default') === 'new_year') : ?>
            <span class="vn-new-year-account-decoration vn-new-year-account-decoration--holly" aria-hidden="true"></span>
            <span class="vn-new-year-account-decoration vn-new-year-account-decoration--stocking" aria-hidden="true"></span>
            <span class="vn-new-year-account-decoration vn-new-year-account-decoration--bell" aria-hidden="true"></span>
            <span class="vn-new-year-account-decoration vn-new-year-account-decoration--candy-cane" aria-hidden="true"></span>
        <?php endif; ?>
        <?php if (isset($_GET['profile']) || isset($_GET['orders']) || $isCreatorSection) : ?>
            <div class="account-profile-mobile-bar" aria-hidden="true"><?= $isCreatorSection || isset($_GET['orders']) ? html_escape($accountSectionTitle) : ($lclang === 'ro' ? 'Setările profilului' : 'Настройки профиля') ?></div>
        <?php endif; ?>
        <div class="account__container _container">
            <?php if (!$isAccountDashboard && !isset($_GET['profile'])) { ?>
                <div class="account-mobile-heading">
                    <a class="account-mobile-heading__back" href="<?= htmlspecialchars($accountUri, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= $lclang === 'ro' ? 'Înapoi la contul meu' : 'Назад в личный кабинет' ?>">
                        <?php if (isset($_GET['orders']) || $isCreatorSection) : ?>
                            <img src="/app/img/account/privacy-back.svg" width="20" height="20" alt="">
                        <?php else : ?>
                            <img src="/app/img/account/previous.svg" width="24" height="24" alt="">
                        <?php endif; ?>
                        <?php if (isset($_GET['favorite']) || isset($_GET['profile']) || isset($_GET['orders']) || $isCreatorSection) : ?>
                            <span><?= $lclang === 'ro' ? 'Înapoi' : 'Назад' ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            <?php } ?>
            <h2 class="account__title"><?= $page_name ?></h2>
            <div class="account__content _tabs <?= $isAccountDashboard ? 'account__content--dashboard' : '' ?>">
                <?php if ($isAccountDashboard) $this->load->view('pages/account/dashboard', [
                    'giftCertificateUri' => $giftCertificateUri,
                    'saved_ticket_rewards' => $saved_ticket_rewards ?? [],
                    'isCreatorClient' => $isCreatorClient,
                ]); ?>
                <?php if (!$isAccountDashboard) $this->load->view('pages/account/sidebar', [
                    'accountUri' => $accountUri,
                    'isCreatorClient' => $isCreatorClient,
                ]); ?>
                <div class="account__main main-account" id="account-profile-dialog">
                    <?php if (!$isAccountDashboard && !isset($_GET['profile'])) {
                        $this->load->view('pages/account/back_button', ['backUrl' => $accountUri, 'desktopOnly' => true]);
                    } ?>
                    <div class="main-account__block _tabs-block <?= ($isAccountDashboard || isset($_GET['profile'])) ? '_active' : '' ?>">
                        <button class="account-profile-dialog__back" type="button" data-account-profile-close>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18 9 12l6-6M9 12h12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span><?= $lclang === 'ro' ? 'Înapoi' : 'Назад' ?></span>
                        </button>
                        <div class="main-account__info info-main-account">
                            <?php if (isset($_GET['profile'])) $this->load->view('pages/account/profile', ['accountUri' => $accountUri]); ?>
                            <?php
                            $this->load->view(
                                'partials/telegram-support',
                                array('class' => 'vn-telegram-support--account')
                            );
                            ?>



                            <?php if (!empty($pass_off)) { ?>
                                <div class="info-main-account__section">
                                    <h3 class="info-main-account__title"><?= PASSWORD ?></h3>
                                    <form action="" method="post" class="info-main-account__body">
                                        <div class="info-main-account__passwords">
                                            <div class="info-main-account__password _item-input">
                                                <label class="info-main-account__label"><?= PASSWORD ?></label>
                                                <input type="password" name="password" required
                                                    class="info-main-account__input">
                                                <div class="info-main-account__viewpass viewpass">
                                                    <div class="viewpass__hide">
                                                        <picture>
                                                            <source srcset="/app/img/icons/eye-view.webp"
                                                                type="image/webp">
                                                            <img src="/app/img/icons/eye-view.png" alt="View">
                                                        </picture>
                                                    </div>
                                                    <div class="viewpass__view">
                                                        <picture>
                                                            <source srcset="/app/img/icons/eye-hide.webp"
                                                                type="image/webp">
                                                            <img src="/app/img/icons/eye-hide.png" alt="Hide">
                                                        </picture>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="info-main-account__password _item-input">
                                                <label class="info-main-account__label"><?= PASSWORD_NEW ?></label>
                                                <input type="password" name="password_new" required
                                                    class="info-main-account__input">
                                                <div class="info-main-account__viewpass viewpass">
                                                    <div class="viewpass__hide">
                                                        <picture>
                                                            <source srcset="/app/img/icons/eye-view.webp"
                                                                type="image/webp">
                                                            <img src="/app/img/icons/eye-view.png" alt="View">
                                                        </picture>
                                                    </div>
                                                    <div class="viewpass__view">
                                                        <picture>
                                                            <source srcset="/app/img/icons/eye-hide.webp"
                                                                type="image/webp">
                                                            <img src="/app/img/icons/eye-hide.png" alt="Hide">
                                                        </picture>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="submit" class="info-main-account__btn"><?= CHANGE ?></button>
                                    </form>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="main-account__block _tabs-block <?php if (isset($_GET['favorite'])) { ?>_active<?php } ?>">
                        <div class="main-account__orders orders-main-account">
                            <h1 class="account-favorites-title"><?= html_escape($menu['all'][17]->title) ?></h1>
                            <p class="account-favorites-count"><?= (int) ($products_count ?? 0) ?> <?= $lclang === 'ro' ? 'produse' : 'товаров' ?></p>
                            <div class="products_items">
                                <div class="main-catalog__body">
                                    <?php if (isset($products)) { ?>
                                        <?php foreach ($products as $product) { ?>
                                            <?php $this->load->view("layouts/pages/product_main", ['item' => $product, 'is_account_favorite_card' => true]); ?>
                                        <?php } ?>
                                    <?php } ?>
                                </div>
                                <div class="main-catalog__paggination paggination-main-catalog">
                                    <? $this->load->view('layouts/pages/paginator'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="main-account__block _tabs-block <?php if (isset($_GET['orders'])) { ?>_active<?php } ?>">
                        <?php $this->load->view('pages/account/orders_list', ['orders' => $orders, 'menu' => $menu, 'lclang' => $lclang]); ?>
                    </div>
                    <div class="main-account__block _tabs-block <?= (isset($_GET['bonus']) || isset($_GET['notifications'])) ? '_active' : '' ?>">
                        <?php if (isset($_GET['bonus']) || isset($_GET['notifications'])) $this->load->view('pages/account/preferences'); ?>
                    </div>
                    <?php if ($isCreatorClient) { ?>
                        <section class="main-account__block _tabs-block creator-account <?= $isCreatorSection ? '_active' : '' ?>" aria-label="<?= $lclang === 'ro' ? 'Panoul creatorului' : 'Кабинет креатора' ?>">
                            <?php $this->load->view('partials/creator-dashboard'); ?>
                        </section>
                    <?php } ?>
                </div>
            </div>
        </div>
    </section>
</main>
<?php if (isset($_GET['orders'])) : ?><script src="<?= asset_url('app/js/components/account-orders.js') ?>" defer></script><?php endif; ?>
