<?php
defined('BASEPATH') or exit('No direct script access allowed');
$isRo = $lclang === 'ro';
?>
<main class="ticket-reveal" data-ticket-reveal data-ticket-number="<?= html_escape($ticket_number) ?>"
    data-ticket-proof="<?= html_escape($ticket_proof) ?>"
    data-ticket-reward-url="<?= html_escape($ticket_reward_url) ?>">
        <a class="ticket-reveal__close" href="/<?= $isRo ? 'ro' : 'ru' ?>/" aria-label="<?= $isRo ? 'Închide' : 'Закрыть' ?>">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-width="1.5" d="m2 2 16 16"/><path stroke-width="1.5" d="M2 18 18 2"/>
            </svg>
        </a>
    <section class="ticket-reveal__content" aria-labelledby="ticket-reveal-title">
        <div class="ticket-reveal__instruction ticket-reveal__instruction--left">
            <h1 id="ticket-reveal-title"><?= $isRo ? 'Răzuiește<br> cardul' : 'Сотрите<br> карту' ?></h1>
            <p><?= $isRo ? 'Glisează cu degetul sau cu mouse-ul și descoperă surpriza.' : 'Проведите по карточке<br>пальцем или мышкой<br>и откройте сюрприз.' ?></p>
        </div>
        <div class="ticket-reveal__instruction ticket-reveal__instruction--right">
            <h2><?= $isRo ? 'Un cadou<br> pentru tine' : 'Подарок<br> для вас' ?></h2>
            <p><?= $isRo ? 'Sub stratul protector te așteaptă un cod de reducere de 15% pentru luna ianuarie.' : 'Под защитным слоем вас ждёт промокод на скидку 15% на январь.' ?></p>
        </div>
        <div class="ticket-reveal__envelope">
        <div class="ticket-reveal__reward" data-ticket-reward>

                <div class="ticket-reveal__prize" aria-hidden="true">
                    <span class="ticket-reveal__prize-star" aria-hidden="true">✦</span>
                    <span class="ticket-reveal__prize-kicker"><?= $isRo ? 'CADOU DE IANUARIE' : 'ЯНВАРСКИЙ ПОДАРОК' ?></span>
                    <strong class="ticket-reveal__discount" data-ticket-discount>−15%</strong>
                    <span class="ticket-reveal__prize-code" data-ticket-prize-code>WISH15</span>
                </div>
                <canvas class="ticket-reveal__scratch" data-ticket-scratch aria-hidden="true"
                    data-coating-title="<?= $isRo ? 'RĂZUIEȘTE ȘI DESCOPERĂ' : 'СОТРИТЕ И УЗНАЙТЕ' ?>"></canvas>
                <img class="ticket-reveal__gesture" src="<?= asset_url('app/img/raffle/pointer-hand.svg') ?>" alt="" aria-hidden="true">
                <canvas class="ticket-reveal__flakes" data-ticket-flakes aria-hidden="true"></canvas>
        </div>
                <p class="ticket-reveal__revealed" data-ticket-revealed aria-live="polite" hidden>
                    <?= $isRo ? 'Valabil între 01.01.2027 și 01.02.2027 (exclusiv).' : 'Промокод действует весь январь: с 01.01.2027 до 01.02.2027.' ?>
                    <span data-ticket-saved hidden><?= $isRo ? 'Codul a fost salvat în profilul tău.' : 'Промокод сохранён в вашем профиле.' ?></span>
                </p>
                <div class="ticket-reveal__actions" data-ticket-actions hidden>
                    <button type="button" class="ticket-reveal__copy" data-ticket-copy data-code=""
                        data-copied="<?= $isRo ? 'Copiat' : 'Скопировано' ?>">
                        <?= $isRo ? 'Copiază codul' : 'Скопировать промокод' ?>
                    </button>
                    <button type="button" class="ticket-reveal__copy ticket-reveal__save" data-ticket-save>
                        <?= $isRo ? 'Salvează' : 'Сохранить' ?>
                    </button>
                    <button type="button" data-ticket-auth-trigger data-auth-trigger="login"
                        data-auth-return-url="/<?= $isRo ? 'ro' : 'ru' ?>/" hidden></button>
                </div>

            <div class="ticket-reveal__scratch-controls" data-ticket-scratch-controls>
                <button type="button" data-ticket-reveal-all><?= $isRo ? 'Deschide fără răzuire' : 'Открыть без стирания' ?></button>
                <button type="button" data-ticket-reset><?= $isRo ? 'Resetează' : 'Сбросить слой' ?></button>
                <span class="ticket-reveal__scratch-status" data-ticket-scratch-status aria-live="polite"
                    data-ready="<?= $isRo ? 'Răzuiește folia pentru a descoperi surpriza.' : 'Сотри фольгу, чтобы открыть сюрприз.' ?>"
                    data-loading="<?= $isRo ? 'Se pregătește surpriza…' : 'Открываем сюрприз…' ?>"
                    data-error="<?= $isRo ? 'Nu am putut deschide surpriza. Încearcă din nou.' : 'Не удалось открыть сюрприз. Попробуй ещё раз.' ?>">
                    <?= $isRo ? 'Răzuiește folia pentru a descoperi surpriza.' : 'Сотри фольгу, чтобы открыть сюрприз.' ?>
                </span>
            </div>
        <p class="ticket-reveal__ticket-number">№ <?= html_escape($ticket_number) ?></p>
        </div>
    </section>
</main>
