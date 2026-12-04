<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
$tr = static function ($ru, $romanian) use ($ro) { return $ro ? $romanian : $ru; };
$verified = !empty($pending['verified_phone']);
$challenge = $pending['challenge'] ?? null;
?>
<!doctype html>
<html lang="<?= $ro ? 'ro' : 'ru' ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title><?= $tr('Подтверждение телефона', 'Confirmarea telefonului') ?> · VIZAJE NICA</title>
	<link rel="stylesheet" href="/app/css/b2c/tokens.css">
	<link rel="stylesheet" href="/app/css/style/10-account.css">
	<link rel="stylesheet" href="/app/css/style/41-social-login.css">
</head>
<body>
<main class="social-confirm">
	<a class="social-confirm__back" href="/<?= $ro ? 'ro' : 'ru' ?>/auth/social/test"><?= $tr('Вернуться к тесту входа', 'Înapoi la testul de autentificare') ?></a>
	<h1><?= $verified ? $tr('Привяжите аккаунт', 'Asociați contul') : $tr('Подтвердите телефон', 'Confirmați telefonul') ?></h1>
	<?php if ($error) : ?>
		<p class="social-confirm__error" role="alert"><?= $verified
			? $tr('Не удалось привязать аккаунт. Проверьте данные или обратитесь в поддержку.', 'Contul nu a putut fi asociat. Verificați datele sau contactați suportul.')
			: $tr('Не удалось подтвердить номер. Проверьте данные или запросите код чуть позже.', 'Numărul nu a putut fi confirmat. Verificați datele sau solicitați un cod mai târziu.') ?></p>
	<?php endif; ?>
	<?php if ($verified) : ?>
		<form method="post">
			<input type="hidden" name="token" value="<?= html_escape($pending['token']) ?>">
			<input type="hidden" name="action" value="link">
			<?php if ($existing) : ?>
				<p><?= $tr('Этот номер уже есть у нас. Подтвердите доступ к кабинету, чтобы сохранить заказы и бонусы.', 'Acest număr este deja înregistrat. Confirmați accesul la cont pentru a păstra comenzile și bonusurile.') ?></p>
				<label for="social-password"><?= $tr('Пароль от личного кабинета', 'Parola contului') ?></label>
				<input id="social-password" type="password" name="password" autocomplete="current-password">
			<?php else : ?>
				<p><?= $tr('Телефон подтверждён. Создайте личный кабинет VIZAJE NICA.', 'Telefonul este confirmat. Creați un cont VIZAJE NICA.') ?></p>
				<?php if ($pending['identity']['provider'] === 'telegram') : ?>
					<label for="social-email"><?= $tr('Электронная почта', 'Adresa de e-mail') ?></label>
					<input id="social-email" type="email" name="email" autocomplete="email" maxlength="254"
						value="<?= html_escape($pending['contact_email'] ?? '') ?>" required>
				<?php endif; ?>
				<label class="social-confirm__consent"><input type="checkbox" name="consent" value="1" required>
					<span><?= $tr('Я согласен на обработку персональных данных', 'Sunt de acord cu prelucrarea datelor cu caracter personal') ?></span>
				</label>
			<?php endif; ?>
			<button type="submit"><?= $existing ? $tr('Привязать аккаунт', 'Asociază contul') : $tr('Создать аккаунт', 'Creează contul') ?></button>
		</form>
	<?php else : ?>
		<?php if ($challenge) : ?>
			<form method="post">
				<input type="hidden" name="token" value="<?= html_escape($pending['token']) ?>">
				<input type="hidden" name="action" value="verify">
				<label for="social-code"><?= $tr('Код из SMS', 'Codul SMS') ?></label>
				<input id="social-code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
				<button type="submit"><?= $tr('Подтвердить код', 'Confirmă codul') ?></button>
			</form>
		<?php endif; ?>
		<form method="post">
			<input type="hidden" name="token" value="<?= html_escape($pending['token']) ?>">
			<input type="hidden" name="action" value="send">
			<label for="social-phone"><?= $tr('Телефон', 'Telefon') ?></label>
			<input id="social-phone" type="tel" name="phone" autocomplete="tel" placeholder="+373 __ ___ ___" value="<?= html_escape($challenge['phone'] ?? '') ?>" maxlength="20" required>
			<button type="submit"><?= $challenge ? $tr('Отправить код повторно', 'Retrimite codul') : $tr('Получить код', 'Obține codul') ?></button>
		</form>
	<?php endif; ?>
</main>
</body>
</html>
