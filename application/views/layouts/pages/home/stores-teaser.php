<?php
defined('BASEPATH') or exit('No direct script access allowed');

$isRomanian = isset($lclang) && $lclang === 'ro';
$storesPageUri = !empty($menu['all'][7]->uri)
	? $menu['all'][7]->uri
	: ($isRomanian ? 'magazine' : 'magaziny');
$storesUrl = '/' . ($lclang ?? 'ru') . '/' . $storesPageUri;
$storesTitle = $isRomanian ? 'magazinele noastre sunt aproape de voi' : 'наши магазины рядом с вами';
?>

<section class="home-stores" aria-labelledby="home-stores-title">
	<div class="home-stores__container _container">
		<div class="home-stores__content">
			<h2 class="home-stores__title" id="home-stores-title">
				<?= htmlspecialchars($storesTitle, ENT_QUOTES, 'UTF-8') ?>
			</h2>

			<p class="home-stores__description">
				<?= $isRomanian
					? 'Vizitați VIZAJE NICA, descoperiți brandurile preferate, încercați parfumuri și găsiți cosmeticele care vi se potrivesc.'
					: 'Загляните в VIZAJE NICA: познакомьтесь с любимыми брендами, попробуйте ароматы и найдите косметику, которая подходит именно вам.' ?>
			</p>

			<a
				href="<?= htmlspecialchars($storesUrl, ENT_QUOTES, 'UTF-8') ?>"
				class="home-stores__link"
			>
				<span><?= $isRomanian ? 'Găsește un magazin' : 'Найти магазин' ?></span>
			</a>
		</div>

		<a
			href="<?= htmlspecialchars($storesUrl, ENT_QUOTES, 'UTF-8') ?>"
			class="home-stores__image-link"
			aria-label="<?= htmlspecialchars($storesTitle, ENT_QUOTES, 'UTF-8') ?>"
		>
			<img
				src="/app/img/b2b/home-store.png"
				alt="<?= $isRomanian ? 'Interiorul unui magazin Vizaje-Nica' : 'Интерьер магазина Vizaje-Nica' ?>"
				loading="lazy"
				decoding="async"
			>
		</a>
	</div>
</section>
