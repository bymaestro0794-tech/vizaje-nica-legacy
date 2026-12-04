<?php
defined('BASEPATH') or exit('No direct script access allowed');
?>

<section
	class="auth-drawer__screen"
	data-auth-screen="register"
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

			<?= HAVE_ACCOUNT ?>
		</button>

		<header class="auth-drawer__header">
			<h2 class="auth-drawer__title">
				<?= $isRomanian ? 'Creează un cont' : 'Создать аккаунт' ?>
			</h2>
			<p class="auth-drawer__description">
				<?= $isRomanian
					? 'Înregistrați-vă pentru a primi bonusuri și a urmări comenzile'
					: 'Зарегистрируйтесь, чтобы получать бонусы и отслеживать заказы' ?>
			</p>
		</header>

		<form
			action="<?= htmlspecialchars(
				$registerAction,
				ENT_QUOTES,
				'UTF-8'
			) ?>"
			method="post"
			class="auth-drawer__form register_form"
			novalidate
		>
			<?php foreach ([
				['first_name', 'given-name', 'Имя', 'Prenume', 'Введите имя', 'Introduceți prenumele'],
				['last_name', 'family-name', 'Фамилия', 'Nume', 'Введите фамилию', 'Introduceți numele'],
			] as [$name, $autocomplete, $ruLabel, $roLabel, $ruPlaceholder, $roPlaceholder]) : ?>
				<div class="auth-drawer__field _item-input auth-drawer__name-field">
					<label for="auth-register-<?= $name ?>" class="auth-drawer__label"><?= $isRomanian ? $roLabel : $ruLabel ?></label>
					<input id="auth-register-<?= $name ?>" name="<?= $name ?>" autocomplete="<?= $autocomplete ?>"
						class="auth-drawer__input" placeholder="<?= $isRomanian ? $roPlaceholder : $ruPlaceholder ?>"
						maxlength="60" required>
				</div>
			<?php endforeach; ?>
			<div
				class="
					auth-drawer__message
					auth-drawer__message--error
					error_login
				"
				role="alert"
				aria-live="polite"
			></div>

			<div
				class="
					auth-drawer__message
					auth-drawer__message--success
					success_login
				"
				role="status"
				aria-live="polite"
			></div>

			<div class="auth-drawer__field _item-input">
				<label
					for="auth-register-number"
					class="auth-drawer__label"
				>
					<?= $isRomanian ? 'Telefon' : 'Телефон' ?>
				</label>

				<div class="auth-phone">
					<div
						class="auth-phone__prefix"
						aria-label="Moldova +373"
					>
						<span>MD</span>
						<span>+373</span>
	
					</div>

				<input
					id="auth-register-number"
					type="text"
					name="number"
					class="
						auth-drawer__input
						auth-phone__input
					"
					inputmode="numeric"
					autocomplete="tel-national"
					placeholder="__ ___ ___"
					maxlength="10"
					data-auth-phone-input
					required
				>
				</div>
			</div>

			<div class="auth-drawer__field _item-input">
				<label
					for="auth-register-email"
					class="auth-drawer__label"
				>
					<?= $isRomanian ? 'E-mail' : 'Почта' ?>
				</label>

				<input
					id="auth-register-email"
					type="email"
					name="email"
					class="auth-drawer__input"
					autocomplete="email"
					placeholder="example@mail.com"
					required
				>
			</div>

			<div class="auth-drawer__field _item-input">
				<label
					for="auth-register-password"
					class="auth-drawer__label"
				>
					<?= $isRomanian ? 'Parolă' : 'Пароль' ?>
				</label>

				<div class="auth-password">
					<input
						id="auth-register-password"
						type="password"
						name="password"
						class="
							auth-drawer__input
							auth-password__input
						"
						autocomplete="new-password"
						placeholder="<?= $isRomanian ? 'Alege o parolă' : 'Придумайте пароль' ?>"
						required
					>

					<button
						type="button"
						class="auth-password__toggle"
						data-password-toggle
						aria-controls="auth-register-password"
						aria-pressed="false"
						aria-label="<?= $isRomanian
							? 'Afișează parola'
							: 'Показать пароль' ?>"
					>
						<svg
							width="18"
							height="18"
							viewBox="0 0 24 24"
							fill="none"
							aria-hidden="true"
						>
							<path
								d="M2.5 12C4.8 7.8 8 5.7 12 5.7C16 5.7 19.2 7.8 21.5 12C19.2 16.2 16 18.3 12 18.3C8 18.3 4.8 16.2 2.5 12Z"
								stroke="currentColor"
								stroke-width="1.4"
							/>

							<circle
								cx="12"
								cy="12"
								r="2.7"
								stroke="currentColor"
								stroke-width="1.4"
							/>
						</svg>
					</button>
				</div>
			</div>

			<div class="auth-drawer__checks">
				<label class="auth-drawer__check _focus">
					<input
						class="_focus"
						type="checkbox"
						value="1"
						name="register_check"
						required
					>

					<span class="auth-drawer__check-box"></span>

					<span class="auth-drawer__check-text">
						<?= $isRomanian ? 'Sunt de acord cu' : 'Я согласен на' ?>

						<a
							href="<?= htmlspecialchars(
								$privacyUrl,
								ENT_QUOTES,
								'UTF-8'
							) ?>"
							target="_blank"
							rel="noopener"
						>
							<?= $isRomanian ? 'prelucrarea datelor cu caracter personal' : 'обработку персональных данных' ?>
						</a> <span class="auth-drawer__required" aria-hidden="true">*</span>
					</span>
				</label>

			</div>

			<button
				type="submit"
				class="
					auth-drawer__primary-button
					_sumbit
				"
			>
				<?= REGISTER ?>
			</button>

			<button
				type="button"
				class="auth-drawer__secondary-button"
				data-auth-open="login"
				data-auth-back
			>
				<?= $isRomanian ? 'Ai deja cont? Intră' : 'Уже есть аккаунт? Войти' ?>
			</button>
		</form>
	</div>
</section>
