<?php
$creatorCurrentUrl = trim((string) ($without_get_url ?? $full_url ?? ''));
?>
<div class="creator-link-widget" data-creator-link-widget
    data-dashboard-url="/account/creator-link/dashboard"
    data-create-url="/account/creator-link/create"
    data-csrf-token="<?= htmlspecialchars((string) ($creator_csrf_token ?? ''), ENT_QUOTES, 'UTF-8') ?>"
    data-locale="<?= htmlspecialchars($lclang === 'ro' ? 'ro' : 'ru', ENT_QUOTES, 'UTF-8') ?>"
    <?= empty($_SESSION['creator_widget_enabled']) ? 'hidden' : '' ?>>
    <button class="creator-link-widget__trigger" type="button" data-creator-widget-open aria-haspopup="dialog" aria-controls="creator-link-dialog">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13.5 14 9.5M8.2 15.8l-1.1 1.1a4 4 0 0 1-5.7-5.7l4-4a4 4 0 0 1 5.7 0M15.8 8.2l1.1-1.1a4 4 0 1 1 5.7 5.7l-4 4a4 4 0 0 1-5.7 0"/></svg>
        <span><?= $lclang === 'ro' ? 'Creează link' : 'Создать ссылку' ?></span>
    </button>
    <div class="creator-link-widget__backdrop" data-creator-widget-backdrop hidden></div>
    <section class="creator-link-widget__dialog" id="creator-link-dialog" role="dialog" aria-modal="true" aria-labelledby="creator-link-title" tabindex="-1" data-creator-widget-dialog hidden>
        <button class="creator-link-widget__handle" type="button" data-creator-widget-handle aria-label="<?= $lclang === 'ro' ? 'Închide' : 'Закрыть' ?>"></button>
        <button class="creator-link-widget__close" type="button" data-creator-widget-close aria-label="<?= $lclang === 'ro' ? 'Închide' : 'Закрыть' ?>"><img src="/app/img/account/creator-widget-close.svg" width="20" height="20" alt=""></button>
        <h2 id="creator-link-title" class="creator-link-widget__title"><?= $lclang === 'ro' ? 'Creează un link' : 'Создать ссылку' ?></h2>
        <form data-creator-link-form data-create-url="/account/creator-link/create" data-csrf-token="<?= htmlspecialchars((string) ($creator_csrf_token ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-locale="<?= htmlspecialchars($lclang === 'ro' ? 'ro' : 'ru', ENT_QUOTES, 'UTF-8') ?>">
            <label class="creator-link-widget__label" for="creator-widget-link-title"><?= $lclang === 'ro' ? 'Denumirea linkului · opțional' : 'Название ссылки · необязательно' ?></label>
            <input class="creator-link-widget__url" id="creator-widget-link-title" type="text" maxlength="120" placeholder="<?= $lclang === 'ro' ? 'De exemplu, selecție de parfumuri' : 'Например, подборка ароматов' ?>" data-creator-link-title>
            <label class="creator-link-widget__label" for="creator-link-current-url"><?= $lclang === 'ro' ? 'Link către pagină *' : 'Ссылка на страницу *' ?></label>
            <input class="creator-link-widget__url" id="creator-link-current-url" type="url" required value="<?= htmlspecialchars($creatorCurrentUrl, ENT_QUOTES, 'UTF-8') ?>" placeholder="https://vizaje-nica.com/<?= $lclang === 'ro' ? 'ro' : 'ru' ?>/…" data-creator-link-target>
            <button class="creator-link-widget__submit" type="submit" data-creator-link-submit disabled><?= $lclang === 'ro' ? 'Creează link' : 'Создать ссылку' ?></button>
            <p class="creator-link-widget__status" data-creator-create-message role="status" aria-live="polite"></p>
        </form>
        <p class="creator-link-widget__status" data-widget-links-state role="status" aria-live="polite" hidden><?= $lclang === 'ro' ? 'Linkurile nu sunt disponibile momentan.' : 'Ссылки сейчас недоступны.' ?></p>
    </section>
</div>
