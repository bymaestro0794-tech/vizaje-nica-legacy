<?php
$isRomanian = $lclang === 'ro';
?>

<div
    class="cart-drawer"
    id="cartDrawer"
    aria-hidden="true"
    data-cart-drawer
     data-lang="<?= htmlspecialchars(
        $lclang,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
>
    <div
        class="cart-drawer__overlay"
        data-cart-drawer-close
        aria-hidden="true"
    ></div>

    <aside
        class="cart-drawer__panel bf-sticker-surface bf-sticker-surface--drawer"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cartDrawerTitle"
        tabindex="-1"
        data-cart-drawer-panel
    >
        <?php $this->load->view('layouts/pages/black-friday-stickers', array(
            'site_theme_key' => $site_theme_key ?? 'default',
            'black_friday_sticker_area' => 'drawer',
            'black_friday_stickers' => array('promo-tag'),
        )); ?>
        <span
            class="cart-drawer__halloween-decoration cart-drawer__halloween-ghost"
            aria-hidden="true"
        ></span>
        <header class="cart-drawer__header">
            <div class="cart-drawer__heading">
                <h2
                    class="cart-drawer__title"
                    id="cartDrawerTitle"
                >
                    <?= $isRomanian
                        ? 'Coș'
                        : 'Корзина' ?>
                </h2>

               <span
                    class="cart-drawer__count"
                    data-cart-drawer-count
                >
                    <?php if (!empty($total_items_cart)) : ?>
                        / <?= (int) $total_items_cart ?>
                        <?= $isRomanian ? 'buc.' : 'шт.' ?>
                    <?php endif; ?>
                </span>
            </div>

            <?php if (($site_theme_key ?? 'default') === 'new_year') : ?>
                <span class="vn-new-year-cart-decoration vn-new-year-cart-decoration--bell" aria-hidden="true"></span>
                <span class="vn-new-year-cart-decoration vn-new-year-cart-decoration--candy-cane" aria-hidden="true"></span>
            <?php endif; ?>

            <button
                type="button"
                class="cart-drawer__close"
                data-cart-drawer-close
                aria-label="<?= $isRomanian
                    ? 'Închide coșul'
                    : 'Закрыть корзину' ?>"
            >
                <svg
                    width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="none"
                    aria-hidden="true"
                >
                    <path
                        d="M5 5L19 19M19 5L5 19"
                        stroke="currentColor"
                        stroke-width="1.4"
                        stroke-linecap="round"
                    />
                </svg>
            </button>
        </header>

        <div
            class="cart-drawer__body"
            data-cart-drawer-body
            aria-live="polite"
            aria-busy="false"
        >
            <div
                class="cart-drawer__loading"
                data-cart-drawer-loading
            >
                <div class="cart-drawer-skeleton">
                    <div class="cart-drawer-skeleton__image"></div>

                    <div class="cart-drawer-skeleton__content">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>

                <div class="cart-drawer-skeleton">
                    <div class="cart-drawer-skeleton__image"></div>

                    <div class="cart-drawer-skeleton__content">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
            </div>
        </div>
        <div
            class="cart-drawer-sticky"
            data-cart-drawer-sticky
            hidden
        >
            <div class="cart-drawer-sticky__totals">
                <div
                    class="cart-drawer-sticky__items"
                    data-cart-sticky-items-wrap
                    hidden
                >
                    <span><?= $isRomanian ? 'Produse' : 'Товары' ?></span>
                    <strong data-cart-sticky-items>0 <?= $isRomanian ? 'buc.' : 'шт.' ?></strong>
                </div>

                <div
                    class="cart-drawer-sticky__discount"
                    data-cart-sticky-discount-wrap
                    hidden
                >
                    <span>
                        <?= $isRomanian
                            ? 'Reducere'
                            : 'Скидка' ?>
                    </span>

                    <strong data-cart-sticky-discount>
                        0 MDL
                    </strong>
                </div>

                <div class="cart-drawer-sticky__total">
                    <span>
                        <?= $isRomanian
                            ? 'Total'
                            : 'Итого' ?>
                    </span>

                    <strong data-cart-sticky-total>
                        0 MDL
                    </strong>
                </div>
            </div>

            <a
                href="/<?= $lclang ?>/<?= $menu['all'][19]->uri ?>"
                class="cart-drawer-sticky__checkout"
            >
                <span><?= $isRomanian ? 'Finalizează comanda' : 'Оформить заказ' ?></span>
                <span aria-hidden="true">·</span>
                <span data-cart-sticky-checkout-count>0 <?= $isRomanian ? 'buc.' : 'шт.' ?></span>
            </a>
        </div>
        <div
            class="cart-drawer-action-sheet"
            data-cart-action-sheet
            aria-hidden="true"
        >
            <div
                class="cart-drawer-action-sheet__overlay"
                data-cart-action-sheet-close
            ></div>

            <div
                class="cart-drawer-action-sheet__panel"
                role="dialog"
                aria-modal="true"
            >
                <div class="cart-drawer-action-sheet__handle"></div>

                <div class="cart-drawer-action-sheet__content">
                    <div class="cart-drawer-action-sheet__ticket">
                        <p><?= $isRomanian
                            ? 'Un bilet la 0 MDL pentru o comandă care îndeplinește condițiile tombolei.'
                            : 'Один билет за 0 MDL на заказ, который выполняет условия розыгрыша.' ?></p>
                        <button type="button" data-cart-sheet-ticket-preview><?= $isRomanian ? 'Vezi biletul' : 'Посмотреть' ?></button>
                    </div>
                    <div class="cart-drawer-action-sheet__quantity-row">
                        <strong>
                            <?= $isRomanian
                                ? 'Modifică cantitatea'
                                : 'Изменить количество' ?>
                        </strong>

                        <div
                            class="cart-drawer-action-sheet__quantity"
                            data-cart-sheet-quantity
                        >
                            <button
                                type="button"
                                data-cart-sheet-minus
                            >
                                −
                            </button>

                            <span data-cart-sheet-value>
                                1
                            </span>

                            <button
                                type="button"
                                data-cart-sheet-plus
                            >
                                +
                            </button>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="cart-drawer-action-sheet__remove"
                        data-cart-sheet-remove
                    >
                        <svg width="24" height="24" stroke="none" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="currentColor" d="M5.6 21.6h-.75v.75h.75v-.75Zm12.8 0v.75h.75v-.75h-.75ZM8.8 2.4v-.75a.75.75 0 0 0-.75.75h.75Zm6.4 0h.75a.75.75 0 0 0-.75-.75v.75ZM4.85 5.6v16h1.5v-16h-1.5Zm.75 16.75h12.8v-1.5H5.6v1.5Zm13.55-.75v-16h-1.5v16h1.5Zm-9.6-16V2.4h-1.5v3.2h1.5ZM8.8 3.15h6.4v-1.5H8.8v1.5Zm5.65-.75v3.2h1.5V2.4h-1.5Zm6.35 2.45H3.2v1.5h17.6v-1.5Z"/>
                            <path stroke="currentColor" stroke-width="1.5" d="M12 9.598v7.8m3-7.8v7.8m-6-7.8v7.8"/>
                        </svg>
                        <?= $isRomanian
                            ? 'Șterge'
                            : 'Удалить' ?>
                    </button>
                </div>
            </div>
        </div>
    </aside>
</div>
