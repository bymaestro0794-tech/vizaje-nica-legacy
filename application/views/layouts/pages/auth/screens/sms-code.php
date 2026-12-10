<?php
defined('BASEPATH') or exit('No direct script access allowed');
$smsLogin = !empty($smsLogin);
?>

<section
	class="auth-drawer__screen"
	data-auth-screen="<?= $smsLogin ? 'sms-login-code' : 'sms-code' ?>"
	aria-hidden="true"
>
	<div class="auth-drawer__main">
		<button
			type="button"
			class="auth-drawer__back"
			data-auth-open="<?= $smsLogin ? 'sms-login' : 'register' ?>"
			data-auth-back
		>
			<span aria-hidden="true">←</span>

			<?= BACK ?>
		</button>

		<header class="auth-drawer__header">
			<h2 class="auth-drawer__title"<?= $smsLogin ? ' data-auth-sms-code-title data-login-title="' . htmlspecialchars($isRomanian ? 'Confirmă autentificarea' : 'Подтвердите вход', ENT_QUOTES, 'UTF-8') . '" data-link-title="' . htmlspecialchars($isRomanian ? 'Confirmă numărul' : 'Подтвердите номер', ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
				<?= $smsLogin ? ($isRomanian ? 'Confirmă autentificarea' : 'Подтвердите вход') : ($isRomanian
					? 'Cod din SMS'
					: 'Код из SMS') ?>
			</h2>

			<p class="auth-drawer__description">
				<?php if ($smsLogin) : ?>
					<?= $isRomanian ? 'Introdu codul din 6 cifre primit prin SMS' : 'Введите 6-значный код из SMS' ?>
				<?php else : ?>
				<?= $isRomanian
					? 'Am trimis codul la numărul'
					: 'Мы отправили код на номер' ?>

				<strong data-auth-phone-preview>
					+373 6XX XXX XXX
				</strong>
				<?php endif; ?>
			</p>
		</header>

				<form
			action="<?= htmlspecialchars(
				$codeAction,
				ENT_QUOTES,
				'UTF-8'
			) ?>"
			method="post"
			class="auth-drawer__form<?= $smsLogin ? '' : ' login_formcode' ?>"
			<?= $smsLogin ? 'data-auth-sms-verify' : '' ?>
			novalidate
		>
			<div
				class="
					auth-drawer__message
					auth-drawer__message--error
					error_login
				"
				role="alert"
				aria-live="polite"
			></div>
			<?php if ($smsLogin) : ?>
			<div class="auth-drawer__message auth-drawer__message--success" role="status" aria-live="polite"></div>
			<?php endif; ?>

			<input
				type="hidden"
				name="number"
				data-auth-code-phone
			>

			<div
				class="auth-code"
				data-auth-code
			>
				<div class="auth-code__inputs">
					<?php for ($index = 0; $index < 6; $index++) : ?>
						<input
							type="text"
							class="auth-code__input"
							inputmode="numeric"
							autocomplete="<?= $index === 0
								? 'one-time-code'
								: 'off' ?>"
							maxlength="1"
							pattern="[0-9]*"
							aria-label="<?= $isRomanian
								? 'Cifra codului '
								: 'Цифра кода ' ?><?= $index + 1 ?>"
						>
					<?php endfor; ?>
				</div>

				<input
					type="hidden"
					name="password"
					data-auth-code-value
					required
				>

				<p class="auth-code__timer">
					<?= $isRomanian
						? 'Retrimite codul peste'
						: 'Отправить код повторно через' ?>

					<strong data-auth-code-timer>
						00:45
					</strong>
				</p>

				<button
					type="button"
					class="auth-code__resend"
					data-auth-code-resend
					<?= $smsLogin
						? 'data-auth-sms-resend'
						: 'data-auth-register-resend data-auth-register-resend-url="/' . htmlspecialchars($lclang, ENT_QUOTES, 'UTF-8') . '/registration_code_resend"' ?>
					disabled
				>
					<?= $isRomanian
						? 'Retrimite codul'
						: 'Отправить код повторно' ?>
				</button>
			</div>

			<?php if (!$smsLogin) : ?>
			<button
				type="button"
				class="auth-drawer__code-change"
				data-auth-open="register"
				data-auth-back
			>
				<?= $isRomanian
					? 'Schimbă numărul de telefon'
					: 'Изменить номер телефона' ?>
			</button>
			<?php endif; ?>

			<button
				type="submit"
				class="auth-drawer__primary-button"
			>
				<?= $isRomanian
					? 'Confirmă'
					: ($smsLogin ? 'Подтвердить код' : 'Подтвердить') ?>
			</button>
		</form>
	</div>
</section>
