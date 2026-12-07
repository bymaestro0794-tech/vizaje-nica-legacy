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

		<div class="auth-drawer__form register_form">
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
				type="button"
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
		</div>
	</div>
</section>
