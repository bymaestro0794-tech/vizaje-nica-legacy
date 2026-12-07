<?php
defined('BASEPATH') or exit('No direct script access allowed');
$tr = static function ($ru, $ro) use ($isRomanian) { return $isRomanian ? $ro : $ru; };
$verified = !empty($socialPending['verified_phone']);
$challenge = $socialPending['challenge'] ?? null;
$existing = !empty($socialPending['existing']);
$provider = $socialPending['identity']['provider'] === 'telegram' ? 'Telegram' : 'Google';
$action = '/' . $lclang . '/auth/social/phone';
$token = html_escape($socialPending['token']);
?>
<section class="auth-drawer__screen" data-auth-screen="social-confirm" aria-hidden="true">
    <div class="auth-drawer__main">
        <button type="button" class="auth-drawer__back" data-auth-open="login" data-auth-back><?= BACK ?></button>
        <header class="auth-drawer__header">
            <h2 class="auth-drawer__title"><?= $verified
                ? $tr('Телефон подтверждён', 'Telefon confirmat')
                : $tr('Подтвердите телефон', 'Confirmați telefonul') ?></h2>
            <p class="auth-drawer__description"><?= $verified
                ? ($existing
                    ? $tr('Привяжите вход к вашему кабинету, чтобы сохранить заказы и бонусы.', 'Asociați autentificarea cu contul dvs. pentru a păstra comenzile și bonusurile.')
                    : $tr('Создайте личный кабинет VIZAJE NICA.', 'Creați un cont VIZAJE NICA.'))
                : ($challenge
                    ? $tr('Введите код из SMS, отправленного на номер ', 'Introduceți codul SMS trimis la numărul ') . html_escape($challenge['phone'])
                    : $tr('Подтвердите номер телефона, чтобы продолжить вход через ', 'Confirmați numărul pentru a continua cu ') . $provider . '.') ?></p>
        </header>
        <form class="auth-drawer__form auth-drawer__social-confirm-form" method="post" action="<?= $action ?>" <?= !$verified && $challenge ? 'data-auth-social-code-form' : '' ?>>
            <input type="hidden" name="token" value="<?= $token ?>">
            <input type="hidden" name="action" value="<?= $verified ? 'link' : ($challenge ? 'verify' : 'send') ?>">
            <?php if (!empty($socialPending['form_error'])) : ?>
                <p class="auth-drawer__social-error" role="alert"><?= $verified
                    ? $tr('Не удалось привязать аккаунт. Проверьте данные или обратитесь в поддержку.', 'Contul nu a putut fi asociat. Verificați datele sau contactați suportul.')
                    : $tr('Не удалось подтвердить номер. Проверьте данные или запросите код чуть позже.', 'Numărul nu a putut fi confirmat. Verificați datele sau solicitați un cod mai târziu.') ?></p>
            <?php endif; ?>
            <?php if ($verified) : ?>
                <?php if (!$existing) : ?>
                    <?php foreach ([
                        'name' => [$tr('Имя', 'Prenume'), 'given-name', 'text', 60],
                        'surname' => [$tr('Фамилия', 'Nume'), 'family-name', 'text', 60],
                        'email' => [$tr('Электронная почта', 'Adresa de e-mail'), 'email', 'email', 254],
                    ] as $field => [$label, $autocomplete, $type, $limit]) : ?>
                        <?php if (trim((string) ($socialPending['identity'][$field] ?? '')) !== '') continue; ?>
                        <div class="auth-drawer__field">
                            <label class="auth-drawer__label" for="auth-social-<?= $field ?>"><?= $label ?></label>
                            <input id="auth-social-<?= $field ?>" class="auth-drawer__input" type="<?= $type ?>" name="<?= $field ?>" autocomplete="<?= $autocomplete ?>" maxlength="<?= $limit ?>" value="<?= html_escape($socialPending['registration_draft'][$field] ?? ($field === 'email' ? ($socialPending['contact_email'] ?? '') : '')) ?>" required>
                        </div>
                    <?php endforeach; ?>
                    <label class="auth-drawer__social-consent">
                        <input type="checkbox" name="consent" value="1" required>
                        <?= $tr('Я согласен на обработку персональных данных', 'Sunt de acord cu prelucrarea datelor cu caracter personal') ?>
                    </label>
                <?php endif; ?>
                <button type="submit" class="auth-drawer__primary-button"><?= $existing ? $tr('Привязать аккаунт', 'Asociază contul') : $tr('Создать аккаунт', 'Creează contul') ?></button>
            <?php elseif ($challenge) : ?>
                <input type="hidden" name="code">
                <div class="auth-code__inputs" data-auth-code role="group" aria-label="<?= $tr('Код из SMS', 'Codul SMS') ?>">
                    <?php for ($i = 1; $i <= 6; $i++) : ?>
                        <input class="auth-code__input" type="text" inputmode="numeric" autocomplete="<?= $i === 1 ? 'one-time-code' : 'off' ?>" maxlength="1" pattern="[0-9]" aria-label="<?= $tr('Цифра ', 'Cifra ') . $i ?>" required>
                    <?php endfor; ?>
                </div>
                <button type="submit" class="auth-drawer__primary-button"><?= $tr('Подтвердить код', 'Confirmă codul') ?></button>
            <?php else : ?>
                <div class="auth-drawer__field">
                    <label class="auth-drawer__label" for="auth-social-phone"><?= $tr('Телефон', 'Telefon') ?></label>
                    <?php $providerPhone = $socialPending['provider_phone'] ?? ''; ?>
                    <div class="auth-phone">
                        <div class="auth-phone__prefix" aria-label="Moldova +373">
                            <span>MD</span><span>+373</span>
                        </div>
                        <input id="auth-social-phone" class="auth-drawer__input auth-phone__input" type="tel" name="phone" autocomplete="tel-national" inputmode="numeric" placeholder="__ ___ ___" maxlength="10" value="<?= html_escape($providerPhone ? substr($providerPhone, -8, 2) . ' ' . substr($providerPhone, -6, 3) . ' ' . substr($providerPhone, -3) : '') ?>" data-auth-phone-input <?= $providerPhone ? 'readonly' : 'required' ?>>
                    </div>
                </div>
                <button type="submit" class="auth-drawer__primary-button"><?= $tr('Получить код', 'Obține codul') ?></button>
            <?php endif; ?>
        </form>
        <?php if (!$verified && $challenge) : ?>
            <form class="auth-drawer__social-resend" method="post" action="<?= $action ?>">
                <input type="hidden" name="token" value="<?= $token ?>">
                <input type="hidden" name="action" value="send">
                <input type="hidden" name="phone" value="<?= html_escape($challenge['phone']) ?>">
                <button type="submit" class="auth-drawer__text-button" data-auth-social-resend="<?= max(0, 60 - (time() - ($_SESSION['sms_login_sent_at'] ?? 0))) ?>"><?= $tr('Отправить код повторно', 'Retrimite codul') ?></button>
                <span data-auth-social-resend-time></span>
            </form>
        <?php endif; ?>
    </div>
</section>
