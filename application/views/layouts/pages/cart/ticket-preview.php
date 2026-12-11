<?php
defined('BASEPATH') or exit('No direct script access allowed');
$isRomanian = $lclang === 'ro';
$ticketRevealSecret = (string) config_item('box_raffle_ticket_secret');
$ticketRevealProof = strlen($ticketRevealSecret) >= 32
    ? hash_hmac('sha256', 'ticket-reveal:' . $ticketToken, $ticketRevealSecret)
    : '';
$ticketRevealUrl = '/' . $lclang . '/ticket-reveal/' . rawurlencode($ticketToken)
    . ($ticketRevealProof !== '' ? '-' . $ticketRevealProof : '');
?>
<dialog class="cart-drawer-ticket-preview" aria-label="<?= $isRomanian ? 'Bilet la tombolă' : 'Билет на розыгрыш' ?>">
    <button type="button" class="cart-drawer-ticket-preview__close" data-cart-ticket-close
        aria-label="<?= $isRomanian ? 'Închide biletul' : 'Закрыть билет' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M5 5 19 19M19 5 5 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
    </button>
    <div class="cart-drawer-ticket-preview__stage" data-cart-ticket-stage tabindex="0"
        role="slider" aria-label="<?= $isRomanian ? 'Rotiți biletul' : 'Повернуть билет' ?> № <?= html_escape($ticketDisplayNumber) ?>"
        aria-valuemin="-180" aria-valuemax="180" aria-valuenow="0"
        aria-valuetext="<?= $isRomanian ? 'Fața biletului' : 'Лицевая сторона билета' ?>"
        data-front-label="<?= $isRomanian ? 'Fața biletului' : 'Лицевая сторона билета' ?>"
        data-back-label="<?= $isRomanian ? 'Versoul biletului' : 'Обратная сторона билета' ?>">
        <div class="cart-drawer-ticket-preview__arrival">
            <div class="cart-drawer-ticket-preview__ticket" data-cart-ticket-rotator>
                <div class="cart-drawer-ticket-preview__face cart-drawer-ticket-preview__face--front" aria-hidden="true">
                    <div class="cart-drawer-ticket-preview__artboard cart-drawer-ticket-preview__artboard--front">
                        <img class="cart-drawer-ticket-preview__artwork" src="/app/img/raffle/holiday-ticket-front.png" alt="">
                        <span class="cart-drawer-ticket-preview__printed-number"><?= html_escape($ticketDisplayNumber) ?></span>
                    </div>
                </div>
                <div class="cart-drawer-ticket-preview__face cart-drawer-ticket-preview__face--back" aria-hidden="true">
                    <div class="cart-drawer-ticket-preview__artboard cart-drawer-ticket-preview__artboard--back">
                        <img class="cart-drawer-ticket-preview__artwork" src="/app/img/raffle/holiday-ticket-back.png" alt="">
                        <a class="cart-drawer-ticket-preview__secret-link" data-cart-ticket-reveal-link
                            href="<?= html_escape($ticketRevealUrl) ?>"
                            aria-label="<?= $isRomanian ? 'Deschide surpriza' : 'Открыть сюрприз' ?>">
                            <img class="cart-drawer-ticket-preview__tap-hand" src="/app/img/raffle/pointer-hand.png" alt="" aria-hidden="true">
                            <span class="cart-drawer-ticket-preview__barcode" aria-hidden="true"></span>
                            <span class="cart-drawer-ticket-preview__qr-label"><?= $isRomanian ? 'DESCOPERĂ' : 'ОТКРЫТЬ' ?></span>
                        </a>
                    </div>
                </div>
            </div>
            <p class="cart-drawer-ticket-preview__controls">
                <span class="cart-drawer-ticket-preview__controls-desktop">
                    <?= $isRomanian ? '← → Rotiți biletul  ·  Esc Închideți' : '← → Вращать билет  ·  Esc Закрыть' ?>
                </span>
                <span class="cart-drawer-ticket-preview__controls-mobile">
                    <?= $isRomanian ? 'Glisați la stânga sau la dreapta' : 'Проведите влево или вправо' ?>
                </span>
            </p>
        </div>
    </div>
</dialog>
