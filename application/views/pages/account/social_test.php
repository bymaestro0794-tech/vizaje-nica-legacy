<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
?>
<!doctype html>
<html lang="<?= $ro ? 'ro' : 'ru' ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?= $ro ? 'Test de autentificare' : 'Тест входа' ?> · VIZAJE NICA</title>
	<link rel="stylesheet" href="/app/css/style/41-social-login.css">
</head>
<body>
<main class="social-confirm">
	<a class="social-confirm__back" href="/<?= $ro ? 'ro' : 'ru' ?>"><?= $ro ? 'Înapoi la magazin' : 'Вернуться в магазин' ?></a>
	<h1><?= $ro ? 'Test de autentificare' : 'Тест входа' ?></h1>
	<?php if (!empty($authError)) : ?>
		<p class="social-confirm__error" role="alert"><?= $ro
			? 'Autentificarea nu a fost finalizată. Aprobați cererea în Telegram/Google și încercați din nou.'
			: 'Не удалось завершить вход. Подтвердите запрос у провайдера и попробуйте ещё раз.' ?></p>
	<?php endif; ?>
	<?php foreach ($providers as $provider => $settings) : ?>
		<section class="social-test__provider">
			<h2><?= html_escape($settings['name']) ?></h2>
			<?php if ($settings['configured'] && $databaseReady) : ?>
				<a href="/<?= $ro ? 'ro' : 'ru' ?>/auth/social/<?= $provider ?>/start">
					<?= $ro ? 'Continuă cu ' : 'Войти через ' ?><?= html_escape($settings['name']) ?>
				</a>
			<?php else : ?>
				<p><?= !$settings['configured']
					? ($ro ? 'Configurarea furnizorului este incompletă.' : 'Настройки провайдера не заполнены или недоступны.')
					: ($ro ? 'Migrațiile bazei de date nu sunt aplicate.' : 'Не применены миграции базы данных.') ?></p>
			<?php endif; ?>
		</section>
	<?php endforeach; ?>
</main>
</body>
</html>
