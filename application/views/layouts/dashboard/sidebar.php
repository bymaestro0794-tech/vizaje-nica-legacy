<?php
if (isset($count_order))
    $order_count = '<span class="label label-sm label-danger">' . count($count_order) . '</span>';
else
    $order_count = '';

$new_feedback_count = isset($new_feedback_count) ? (int) $new_feedback_count : 0;
$feedback_count = $new_feedback_count > 0
    ? ' <span class="label label-sm label-danger">' . $new_feedback_count . '</span>'
    : '';
$creator_program_pending_count = max(0, (int) ($creator_program_pending_count ?? 0));
$creator_payout_pending_count = max(0, (int) ($creator_payout_pending_count ?? 0));
$creator_feedback_pending_count = max(0, (int) ($creator_feedback_pending_count ?? 0));
$creator_program_total = $creator_program_pending_count + $creator_payout_pending_count + $creator_feedback_pending_count;

$sidebar_menu = array(
    'menu' => array('name' => lang("Menu"), 'ico' => '<i class="fa fa-bars"></i>'),
    'orders' => array('name' =>lang("Order").' '.$order_count, 'ico' => '<i class="fa fa-shopping-cart"></i>'),
    'products' => array('name' => lang("Products"), 'ico' => '<i class="fa fa-plus-circle"></i>',
        'childs' => [
            'products' => ['name' => lang("Products"), 'ico' => '<i class="fa fa-plus-circle"></i>'],
            'categories' => ['name' => lang("Categories"), 'ico' => '<i class="fa fa-list"></i>'],
            'brands' => ['name' => lang("Brands"), 'ico' => '<i class="fa fa-list"></i>'],
            'features' => ['name' => lang("Features"), 'ico' => '<i class="fa fa-list"></i>'],
            'product_imports' => ['name' => 'Изменения импорта', 'ico' => '<i class="fa fa-refresh"></i>'],
        ]
    ),
    'offers' => array('name' => lang("Offers"), 'ico' => '<i class="fa fa-list"></i>'),
    'articles' => array('name' => lang("Articles"), 'ico' => '<i class="fa fa-bars"></i>'),
    'clients' => array('name' => lang("Clients"), 'ico' => '<i class="fa fa-users"></i>'),
    'stores' => array('name' => lang("Stores"), 'ico' => '<i class="fa fa-home"></i>'),
    'promocodes' => array(
        'name' => 'Промокоды',
        'ico' => '<i class="fa fa-gift"></i>',
        'childs' => [
            'promocodes' => ['name' => 'Коды промокодов', 'ico' => '<i class="fa fa-ticket"></i>'],
            'gifts' => ['name' => 'Подарки', 'ico' => '<i class="fa fa-gift"></i>'],
            'gift_promotions' => ['name' => 'Подарочные акции', 'ico' => '<i class="fa fa-star"></i>'],
            'matryoshka' => ['name' => 'Матрёшка', 'ico' => '<i class="fa fa-percent"></i>'],
            'roulette' => ['name' => 'Рулетка удачи', 'ico' => '<i class="fa fa-life-ring"></i>'],
            'roulette_history' => ['name' => 'История рулетки', 'ico' => '<i class="fa fa-history"></i>'],
            'welcome_offers' => ['name' => 'Скидка после регистрации −18%', 'ico' => '<i class="fa fa-user-plus"></i>'],
        ],
    ),
    'analytics' => array('name' => "Аналитика", 'ico' => '<i class="fa fa-bar-chart"></i>'),
    'feedback' => array('name' => 'Обратная связь' . $feedback_count, 'ico' => '<i class="fa fa-commenting-o"></i>'),
    'creator_program' => array(
        'name' => 'Партнёрская программа',
        'ico' => '<i class="fa fa-users"></i>',
        'badge_value' => $creator_program_total,
        'childs' => array(
            'creator_program' => array(
                'name' => 'Заявки креаторов',
                'ico' => '<i class="fa fa-user-plus"></i>',
                'badge' => 'purple',
                'badge_value' => $creator_program_pending_count,
            ),
            'creators' => array('name' => 'Креаторы', 'ico' => '<i class="fa fa-users"></i>'),
            'creator_payouts' => array(
                'name' => 'Запросы на выплату',
                'ico' => '<i class="fa fa-credit-card"></i>',
                'badge' => 'success',
                'badge_value' => $creator_payout_pending_count,
            ),
            'creator_feedback' => array(
                'name' => 'Обращения креаторов',
                'ico' => '<i class="fa fa-comments-o"></i>',
                'badge' => 'warning',
                'badge_value' => $creator_feedback_pending_count,
            ),
        ),
    ),
    /*
     * Управление новой главной страницей.
     */
    'home_page' => [
        'name' => 'Главная страница',
        'ico' => '<i class="fa fa-desktop"></i>',
        'childs' => [
            'sliders' => [
                'name' => 'Hero-слайдер',
                'ico' => '<i class="fa fa-image"></i>',
            ],

            'home_categories' => [
                'name' => 'Stories / категории',
                'ico' => '<i class="fa fa-circle-o"></i>',
            ],

            'home_products' => [
                'name' => 'Товары на главной',
                'ico' => '<i class="fa fa-star-o"></i>',
            ],
            'home_brand_sections' => [
                'name' => 'Брендовые блоки',
                'ico' => '<i class="fa fa-tags"></i>',
            ],

            'beauty_selections' => [
                'name' => 'Бьюти-подборки',
                'ico' => '<i class="fa fa-th-large"></i>',
            ],

            /*
             * Добавим позже, когда появятся модули.
             *
             * 'home_brands' => [
             *     'name' => 'Бренды',
             *     'ico' => '<i class="fa fa-tags"></i>',
             * ],
             *
             * 'home_collections' => [
             *     'name' => 'Подборки',
             *     'ico' => '<i class="fa fa-th-large"></i>',
             * ],
             */
        ],
    ],
	'site' => array(
		'name' => 'Сайт',
		'ico' => '<i class="fa fa-globe"></i>',
		'childs' => array(
			'site_themes' => array('name' => 'Атмосфера сайта', 'ico' => '<i class="fa fa-magic"></i>'),
			'raffle_settings' => array('name' => 'Настройки розыгрыша', 'ico' => '<i class="fa fa-gift"></i>'),
			'raffle_participants' => array('name' => 'Участники розыгрыша', 'ico' => '<i class="fa fa-ticket"></i>'),
			'site_support' => array('name' => 'Поддержка сайта', 'ico' => '<i class="fa fa-telegram"></i>'),
			'site_dialogs' => array('name' => 'Диалоги сайта', 'ico' => '<i class="fa fa-window-maximize"></i>'),
		),
	),
    
    'dates' => array('name' => lang("Dates"), 'ico' => '<i class="fa fa-calendar"></i>'),
    // Пример составления выпадающего меню
    /*
    'all_for_products' => array('name' => 'Товары', 'ico' => '<i class="fa fa-opencart"></i>',
        'childs' => array(
            'categories' => array('name' => 'Категории товаров', 'ico' => '<i class="fa fa-map-o"></i>'),
            'filters' => array('name' => 'Фильтры', 'ico' => '<i class="fa fa-filter"></i>'),
            'plates_of_goods' => array('name' => 'Плашки товаров', 'ico' => '<i class="fa fa-adjust"></i>'),
            'promotions' => array('name' => 'Акции', 'ico' => '<i class="fa fa-rocket"></i>'),
            'products' => array('name' => 'Товары', 'ico' => '<i class="fa fa-opencart"></i>')
        )),
    */
    
    'constants' => array('name' => lang("Constants"), 'ico' => '<i class="fa fa-globe"></i>')
);

if (($admin_role ?? 'admin') === 'operator') {
    $sidebar_menu = array_intersect_key($sidebar_menu, array_flip(array('orders', 'feedback')));
} elseif (($admin_role ?? 'admin') === 'accountant') {
    $sidebar_menu = array_intersect_key($sidebar_menu, array_flip(array('orders', 'creator_program')));
    $sidebar_menu['creator_program']['badge_value'] = $creator_payout_pending_count;
    $sidebar_menu['creator_program']['childs'] = array_intersect_key(
        $sidebar_menu['creator_program']['childs'],
        array_flip(array('creators', 'creator_payouts'))
    );
} elseif (($admin_role ?? 'admin') !== 'admin') {
    $sidebar_menu = array();
}
?>
<!-- BEGIN SIDEBAR MENU -->
<!-- DOC: Apply "page-sidebar-menu-light" class right after "page-sidebar-menu" to enable light sidebar menu style(without borders) -->
<!-- DOC: Apply "page-sidebar-menu-hover-submenu" class right after "page-sidebar-menu" to enable hoverable(hover vs accordion) sub menu mode -->
<!-- DOC: Apply "page-sidebar-menu-closed" class right after "page-sidebar-menu" to collapse("page-sidebar-closed" class must be applied to the body element) the sidebar sub menu mode -->
<!-- DOC: Set data-auto-scroll="false" to disable the sidebar from auto scrolling/focusing -->
<!-- DOC: Set data-keep-expand="true" to keep the submenues expanded -->
<!-- DOC: Set data-auto-speed="200" to adjust the sub menu slide up/down speed -->
<ul class="page-sidebar-menu  page-header-fixed " data-keep-expanded="false" data-auto-scroll="true"
    data-slide-speed="200" style="padding-top: 20px">
    <!-- DOC: To remove the sidebar toggler from the sidebar you just need to completely remove the below "sidebar-toggler-wrapper" LI element -->
    <!-- BEGIN SIDEBAR TOGGLER BUTTON -->
    <li class="sidebar-toggler-wrapper hide">
        <div class="sidebar-toggler">
            <span></span>
        </div>
    </li>
    <!-- END SIDEBAR TOGGLER BUTTON -->
    <?php foreach ($sidebar_menu as $key => $val): ?>
        <?php if (!isset($val['childs'])): ?>
            <li class="nav-item <?= ($key == uri(2)) ? 'start active open' : '' ?>">
                <a href="/cp/<?= $key ?>/" class="nav-link ">
                    <?= $val['ico'] ?>
                    <span class="title"><?= $val['name'] ?></span>
                    <?php if ($key == uri(2)) : ?>
                        <span class="selected"></span>
                    <?php endif; ?>
                </a>
            </li>
        <?php else: ?>
            <?php
            $flag = false;
            foreach ($val['childs'] as $k => $v) {
                if ($k == uri(2)) {
                    $flag = true;
                }
            }
            ?>
            <li class="nav-item <?= ($flag) ? 'start active open' : '' ?>">
                <a href="javascript:;" class="nav-link nav-toggle">
                    <?= $val['ico'] ?>
                    <span class="title"><?= $val['name'] ?></span>
                    <?php if (!empty($val['badge_value'])): ?>
                        <span class="label label-sm label-danger"><?= (int) $val['badge_value'] ?></span>
                    <?php endif; ?>
                    <?php if ($flag) : ?>
                        <span class="selected"></span>
                    <?php endif; ?>
                    <span class="arrow <?=($flag)?' open':''?>"></span>
                </a>
                <?php if (!empty($val['childs'])) : ?>
                    <ul class="sub-menu">
                        <?php foreach ($val['childs'] as $k => $v): ?>
                            <?php
                            $status = ($k == uri(2)) ? 'start active open' : '';
                            $link = $k;
                            ?>
                            <li class="nav-item <?= $status ?>">
                                <a href="/cp/<?= $link ?>/" class="nav-link <?= $status ?>">
                                    <?= $v['ico'] ?>
                                    <span class="title"><?= $v['name'] ?></span>
                                    <?php if ($k == uri(2)) : ?>
                                        <span class="selected"></span>
                                    <?php endif; ?>
                                    <?php if (!empty($v['badge']) && !empty($v['badge_value'])): ?>
                                        <span class="badge badge-<?= $v['badge'] ?>"><?= $v['badge_value'] ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </li>
        <?php endif; ?>
    <?php endforeach; ?>
</ul>
<!-- END SIDEBAR MENU -->
<!-- END SIDEBAR MENU -->
