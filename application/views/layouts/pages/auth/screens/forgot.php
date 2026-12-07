<?php
defined('BASEPATH') or exit('No direct script access allowed');
?>

<section
	class="auth-drawer__screen"
	data-auth-screen="forgot"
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
				<?= $isRomanian
					? 'Recuperarea parolei'
					: 'Восстановление пароля' ?>
			</h2>

			<p class="auth-drawer__description">
				<?= $isRomanian
					? 'Introduceți adresa de e-mail pentru a primi un link de resetare'
					: 'Укажите электронную почту — мы отправим ссылку для восстановления пароля' ?>
			</p>
		</header>

		<form
			action="<?= htmlspecialchars(
				$forgotAction,
				ENT_QUOTES,
				'UTF-8'
			) ?>"
			method="post"
			class="auth-drawer__form reset_form"
			novalidate
		>
			<div
				class="
					auth-drawer__message
					auth-drawer__message--error
					error_reset
				"
				role="alert"
				aria-live="polite"
			></div>

			<div
				class="
					auth-drawer__message
					auth-drawer__message--success
					success_reset
				"
				role="status"
				aria-live="polite"
			></div>

			<div class="auth-drawer__field _item-input">
				<label
					for="auth-forgot-email"
					class="auth-drawer__label"
				>
					<?= $isRomanian ? 'E-mail' : 'Почта' ?>
				</label>

				<input
					id="auth-forgot-email"
					type="email"
					name="email"
					class="auth-drawer__input"
					autocomplete="email"
					placeholder="example@mail.com"
					required
				>
			</div>

			<button
				type="submit"
				class="
					auth-drawer__primary-button
					_sumbit
					reset_send
				"
			>
				<?= $isRomanian ? 'Trimite linkul' : 'Отправить ссылку' ?>
			</button>

			<p class="auth-drawer__next-step">
				<?= $isRomanian
					? 'Verificați e-mailul și accesați linkul pentru a seta o parolă nouă'
					: 'Проверьте почту и перейдите по ссылке, чтобы установить новый пароль' ?>
			</p>

			<button
				type="button"
				class="auth-drawer__text-link auth-drawer__demo-link"
				data-auth-open="password-success"
			>
				<?= $isRomanian
					? 'Previzualizează resetarea reușită (test)'
					: 'Показать успешный сброс (тест)' ?>
			</button>

			<button
				type="button"
				class="auth-drawer__text-link"
				data-auth-open="login"
				data-auth-back
			>
				<?= $isRomanian
					? 'Înapoi la autentificare'
					: 'Вернуться ко входу' ?>
			</button>
		</form>
	</div>
</section>
