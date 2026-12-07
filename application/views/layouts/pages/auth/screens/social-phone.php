<?php
defined('BASEPATH') or exit('No direct script access allowed');
?>

<section
	class="auth-drawer__screen"
	data-auth-screen="social-phone"
	data-auth-demo-phone-message="<?= $isRomanian ? 'Introduceți un număr de telefon valid.' : 'Введите корректный номер телефона.' ?>"
	aria-hidden="true"
>
	<div class="auth-drawer__main">
		<button
			type="button"
			class="auth-drawer__back"
			data-auth-open="login"
			data-auth-back
		>
			<span aria-hidden="true">←</span>
			<?= BACK ?>
		</button>

		<header class="auth-drawer__header">
			<h2 class="auth-drawer__title">
				<?= $isRomanian ? 'Confirmați telefonul' : 'Подтвердите телефон' ?>
			</h2>
			<p class="auth-drawer__description">
				<?= $isRomanian
					? 'Introduceți numărul de telefon pentru a continua cu Google.'
					: 'Введите номер телефона, чтобы продолжить вход через Google.' ?>
			</p>
		</header>

		<div class="auth-drawer__form auth-drawer__social-phone-form">
			<div class="auth-drawer__field">
				<label for="auth-social-phone" class="auth-drawer__label">
					<?= $isRomanian ? 'Telefon' : 'Телефон' ?>
				</label>
				<div class="auth-phone">
					<div class="auth-phone__prefix" aria-label="Moldova +373">
						<span>MD</span>
						<span>+373</span>
					</div>
					<input
						id="auth-social-phone"
						type="tel"
						class="auth-drawer__input auth-phone__input"
						inputmode="numeric"
						autocomplete="tel-national"
						placeholder="__ ___ ___"
						maxlength="10"
						data-auth-phone-input
						required
					>
				</div>
			</div>

			<p class="auth-drawer__demo-phone-error" data-auth-demo-phone-error role="alert" aria-live="polite"></p>

			<button
				type="button"
				class="auth-drawer__primary-button"
				data-auth-demo-phone-submit
			>
				<?= $isRomanian ? 'Continuă' : 'Продолжить' ?>
			</button>
		</div>
	</div>
</section>
