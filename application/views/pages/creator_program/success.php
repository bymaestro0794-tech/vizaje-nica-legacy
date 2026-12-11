<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
$accountUri = $menu['all'][15]->uri ?? ($ro ? 'contul-meu' : 'lichnyiy-kabinet');
$accountUrl = '/' . $lclang . '/' . $accountUri . '?cabinet';
$draftKey = 'vizaje.creator-application.draft.v1.' . (int) $client_info->id;
?>
<main class="page order-success-page__main">
    <section class="order-success" aria-labelledby="creator-success-title">
        <a class="order-success__close" href="<?= html_escape($accountUrl) ?>" aria-label="<?= $ro ? 'Închide' : 'Закрыть' ?>">
            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m2 2 16 16M2 18 18 2"/></svg>
        </a>
        <div class="order-success__layout">
            <span class="order-success__icon" aria-hidden="true">
                <svg viewBox="0 0 80 80">
                    <circle cx="40" cy="40" r="40" fill="#e2f3e8"/>
                    <path d="m24 40.5 10.5 10.5L57 28.5" fill="none" stroke="#286844" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <h1 class="order-success__title" id="creator-success-title">
                <?= $ro ? 'Cererea ta a fost trimisă' : 'Ваша заявка отправлена' ?>
            </h1>
            <p class="order-success__description">
                <?= $ro ? 'Îți mulțumim pentru interes! Vom analiza cu drag cererea ta.' : 'Спасибо за интерес! Мы будем рады рассмотреть вашу заявку.' ?>
            </p>
            <div class="order-success__actions">
                <a class="order-success__button" href="<?= html_escape($accountUrl) ?>">
                    <?= $ro ? 'Înapoi în cont' : 'Вернуться в кабинет' ?>
                </a>
            </div>
        </div>
    </section>
</main>
<script>
    try { localStorage.removeItem(<?= json_encode($draftKey) ?>); } catch (error) {}
</script>
