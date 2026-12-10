<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<section class="auth-drawer__screen" data-auth-screen="sms-login-profile" aria-hidden="true">
	<div class="auth-drawer__main">
		<button type="button" class="auth-drawer__back" data-auth-open="sms-login" data-auth-back>
			<span aria-hidden="true">←</span> <?= BACK ?>
		</button>
		<header class="auth-drawer__header">
			<h2 class="auth-drawer__title"><?= $isRomanian ? 'Completează profilul' : 'Завершите профиль' ?></h2>
			<p class="auth-drawer__description">
				<?= $isRomanian ? 'Numărul a fost confirmat. Completați datele pentru a crea contul.' : 'Номер подтверждён. Заполните данные, чтобы создать аккаунт.' ?>
			</p>
		</header>
		<form action="/<?= $lclang ?>/sms_login_complete_profile" method="post" class="auth-drawer__form" data-auth-sms-profile novalidate>
			<div class="auth-drawer__message auth-drawer__message--error" role="alert" aria-live="polite"></div>
			<input type="hidden" name="token" data-auth-profile-token>
			<p class="auth-drawer__verified-phone" data-auth-profile-phone></p>
			<div class="auth-drawer__field">
				<label class="auth-drawer__label" for="auth-sms-profile-name"><?= $isRomanian ? 'Prenume' : 'Имя' ?></label>
				<input id="auth-sms-profile-name" name="name" class="auth-drawer__input" maxlength="60" autocomplete="given-name" required>
			</div>
			<div class="auth-drawer__field">
				<label class="auth-drawer__label" for="auth-sms-profile-surname"><?= $isRomanian ? 'Nume' : 'Фамилия' ?></label>
				<input id="auth-sms-profile-surname" name="surname" class="auth-drawer__input" maxlength="60" autocomplete="family-name" required>
			</div>
			<div class="auth-drawer__field">
				<label class="auth-drawer__label" for="auth-sms-profile-email">E-mail</label>
				<input id="auth-sms-profile-email" name="email" type="email" class="auth-drawer__input" maxlength="254" autocomplete="email" required>
			</div>
			<div class="auth-drawer__checks">
				<label class="auth-drawer__check _focus">
					<input class="_focus" type="checkbox" name="consent" value="1" required>
					<span class="auth-drawer__check-box"></span>
					<span class="auth-drawer__check-text">
						<?= $isRomanian ? 'Sunt de acord cu' : 'Я согласен на' ?>
						<a href="<?= htmlspecialchars($privacyUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
							<?= $isRomanian ? 'prelucrarea datelor cu caracter personal' : 'обработку персональных данных' ?>
						</a> <span class="auth-drawer__required" aria-hidden="true">*</span>
					</span>
				</label>
			</div>
			<button type="submit" class="auth-drawer__primary-button"><?= $isRomanian ? 'Creează contul' : 'Создать аккаунт' ?></button>
		</form>
	</div>
</section>
