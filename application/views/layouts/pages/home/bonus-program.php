<?php
defined('BASEPATH') or exit('No direct script access allowed');

$isRomanian = ($lclang ?? 'ru') === 'ro';
$isNewYearTheme = ($site_theme_key ?? 'default') === 'new_year';
$isAuthenticated = !empty($is_authenticated);
$accountUri = !empty($menu['all'][15]->uri)
	? trim((string) $menu['all'][15]->uri, '/')
	: ($isRomanian ? 'contul-meu' : 'lichnyiy-kabinet');
$bonusUrl = '/' . ($lclang ?? 'ru') . '/' . $accountUri . '?bonus';
$bonusTitle = $isRomanian ? 'cumpărați și primiți bonusuri' : 'покупайте и получайте бонусы';
?>

<section class="home-bonus" aria-labelledby="home-bonus-title">
	<div class="home-bonus__container _container">
		<div class="home-bonus__art" aria-hidden="true">
			<img
				class="home-bonus__image"
				src="<?= $isNewYearTheme ? '/app/img/themes/new-year/home-bonus.png' : '/app/img/bonus-program-section.png' ?>"
				alt=""
				loading="lazy"
				decoding="async"
			>
		</div>
		<div class="home-bonus__content">
			<h2 class="home-bonus__title" id="home-bonus-title">
				<?= htmlspecialchars($bonusTitle, ENT_QUOTES, 'UTF-8') ?>
			</h2>
			<p class="home-bonus__description">
				<?= $isRomanian
					? 'Cumpărăturile vă pot aduce mai mult. Înscrieți-vă în programul de loialitate VIZAJE NICA, acumulați bonusuri și folosiți-le la următoarele comenzi.'
					: 'Ваши покупки могут приносить больше. Присоединяйтесь к программе лояльности VIZAJE NICA, копите бонусы и используйте их для следующих заказов.' ?>
			</p>
			<?php if ($isAuthenticated) : ?>
				<a
					class="home-bonus__link"
					href="<?= htmlspecialchars($bonusUrl, ENT_QUOTES, 'UTF-8') ?>"
				>
					<span class="home-bonus__cta-desktop"><?= $isRomanian ? 'Înscrieți-vă în program' : 'Присоединиться к программе' ?></span><span class="home-bonus__cta-mobile"><?= $isRomanian ? 'Înscrieți-vă' : 'Присоединиться' ?></span>
				</a>
			<?php else : ?>
				<button
					type="button"
					class="home-bonus__link"
					data-auth-trigger="register"
				>
					<span class="home-bonus__cta-desktop"><?= $isRomanian ? 'Înscrieți-vă în program' : 'Присоединиться к программе' ?></span><span class="home-bonus__cta-mobile"><?= $isRomanian ? 'Înscrieți-vă' : 'Присоединиться' ?></span>
				</button>
			<?php endif; ?>
		</div>
	</div>
</section>
