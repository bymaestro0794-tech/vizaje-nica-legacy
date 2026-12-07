<?php
defined('BASEPATH') or exit('No direct script access allowed');
?>

<section
	class="auth-drawer__screen"
	data-auth-screen="social-phone-code"
	data-auth-demo-code-message-incomplete="<?= $isRomanian ? 'Introduceți toate cele 6 cifre ale codului de test.' : 'Введите все 6 цифр тестового кода.' ?>"
	data-auth-demo-code-message-invalid="<?= $isRomanian ? 'Cod de test incorect. Încercați din nou.' : 'Неверный тестовый код. Попробуйте ещё раз.' ?>"
	aria-hidden="true"
>
	<div class="auth-drawer__main">
		<button
			type="button"
			class="auth-drawer__back"
			data-auth-open="social-phone"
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
					? 'Pentru a continua cu Google, confirmați numărul de telefon.'
					: 'Чтобы продолжить вход через Google, подтвердите номер телефона.' ?>
				<strong data-auth-demo-phone-preview>+373 6XX XXX XXX</strong>
			</p>
		</header>

		<div class="auth-drawer__form auth-drawer__social-code-form">
			<div class="auth-code" data-auth-code>
				<div
					class="auth-code__inputs"
					role="group"
					aria-label="<?= $isRomanian ? 'Cod de confirmare' : 'Код подтверждения' ?>"
				>
					<?php for ($index = 0; $index < 6; $index++) : ?>
						<input
							type="text"
							class="auth-code__input"
							inputmode="numeric"
							autocomplete="<?= $index === 0 ? 'one-time-code' : 'off' ?>"
							maxlength="1"
							pattern="[0-9]*"
							aria-label="<?= $isRomanian ? 'Cifra ' : 'Цифра ' ?><?= $index + 1 ?>"
						>
					<?php endfor; ?>
				</div>
			</div>
			<p class="auth-code__timer">
				<?= $isRomanian ? 'Retrimite codul peste' : 'Отправить код повторно через' ?>
				<strong data-auth-code-timer>00:45</strong>
			</p>
			<button type="button" class="auth-code__resend" data-auth-code-resend data-auth-demo-code-resend disabled>
				<?= $isRomanian ? 'Retrimite codul' : 'Отправить код повторно' ?>
			</button>

			<p class="auth-drawer__demo-code" aria-live="polite">
				<?= $isRomanian
					? 'Cod de test: 123456. Verificarea este locală, doar pentru interfață.'
					: 'Тестовый код: 123456. Проверка работает только в интерфейсе.' ?>
			</p>
			<p class="auth-drawer__demo-code-error" data-auth-demo-code-error role="alert" aria-live="polite"></p>

			<button
				type="button"
				class="auth-drawer__primary-button"
				data-auth-demo-code-submit
			>
				<?= $isRomanian ? 'Confirmați telefonul' : 'Подтвердить телефон' ?>
			</button>
		</div>
	</div>
</section>
