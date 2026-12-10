<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<section class="auth-drawer__screen" data-auth-screen="sms-login" aria-hidden="true">
	<div class="auth-drawer__main">
		<button type="button" class="auth-drawer__back" data-auth-open="login" data-auth-back><?= BACK ?></button>
		<header class="auth-drawer__header">
			<h2 class="auth-drawer__title" data-auth-sms-title
				data-login-title="<?= htmlspecialchars($isRomanian ? 'Intră prin SMS' : 'Вход по SMS', ENT_QUOTES, 'UTF-8') ?>"
				data-link-title="<?= htmlspecialchars($isRomanian ? 'Conectează cardul' : 'Привязать карту', ENT_QUOTES, 'UTF-8') ?>"><?= $isRomanian ? 'Intră prin SMS' : 'Вход по SMS' ?></h2>
			<p class="auth-drawer__description" data-auth-sms-description data-login-text="<?= $isRomanian ? 'Îți trimitem un cod de confirmare pe telefon' : 'Отправим код подтверждения на ваш номер телефона' ?>" data-link-text="<?= $isRomanian ? 'Confirmați numărul din profil pentru a conecta cardul de fidelitate' : 'Подтвердите номер из профиля, чтобы привязать карту лояльности' ?>"><?= $isRomanian ? 'Îți trimitem un cod de confirmare pe telefon' : 'Отправим код подтверждения на ваш номер телефона' ?></p>
		</header>
		<form action="/<?= $lclang ?>/sms_login_request" method="post" class="auth-drawer__form" data-auth-sms-request novalidate>
			<input type="hidden" name="purpose" value="login" data-auth-sms-purpose>
			<div class="auth-drawer__message auth-drawer__message--error" role="alert"></div>
			<div class="auth-drawer__field">
				<label class="auth-drawer__label" for="auth-sms-number"><?= $isRomanian ? 'Telefon' : 'Телефон' ?></label>
				<div class="auth-phone">
					<div class="auth-phone__prefix" aria-hidden="true"><span>MD</span><span>+373</span></div>
					<input id="auth-sms-number" type="tel" name="number" class="auth-drawer__input auth-phone__input"
						inputmode="numeric" autocomplete="tel-national" placeholder="__ ___ ___" maxlength="10" data-auth-phone-input required>
				</div>
			</div>
			<button type="submit" class="auth-drawer__primary-button" data-auth-sms-submit
				data-login-submit="<?= htmlspecialchars($isRomanian ? 'Obține codul' : 'Получить код', ENT_QUOTES, 'UTF-8') ?>"
				data-link-submit="<?= htmlspecialchars($isRomanian ? 'Confirmă numărul' : 'Подтвердить номер', ENT_QUOTES, 'UTF-8') ?>"><?= $isRomanian ? 'Obține codul' : 'Получить код' ?></button>
			<p class="auth-drawer__next-step"><?= $isRomanian ? 'Pasul următor: introdu codul SMS (6 cifre)' : 'Следующий шаг: ввод SMS-кода (6 цифр)' ?></p>
			<button type="button" class="auth-drawer__text-link auth-drawer__sms-switch" data-auth-open="login" data-auth-back>
				<?= $isRomanian ? 'Intră cu parola' : 'Войти по паролю' ?>
			</button>
			<p class="auth-drawer__switch">
				<span><?= $isRomanian ? 'Nu ai cont?' : 'Нет аккаунта?' ?></span>
				<button type="button" data-auth-open="register"><?= $isRomanian ? 'Înregistrează-te' : 'Зарегистрироваться' ?></button>
			</p>
		</form>
	</div>
</section>
