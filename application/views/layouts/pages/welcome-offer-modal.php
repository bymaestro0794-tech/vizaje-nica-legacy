<?php
defined('BASEPATH') or exit('No direct script access allowed');

$welcomeOfferIsRomanian = strtolower(trim((string) ($lclang ?? 'ru'))) === 'ro';
?>
<div
	class="welcome-offer"
	data-welcome-offer
	data-vn-modal-content
	data-language="<?= $welcomeOfferIsRomanian ? 'ro' : 'ru' ?>"
	aria-hidden="true"
	hidden
>
	<button
		type="button"
		class="welcome-offer__overlay"
		data-welcome-offer-close
		aria-label="<?= $welcomeOfferIsRomanian ? 'Închide' : 'Закрыть' ?>"
	></button>

	<section
		class="welcome-offer__dialog"
		role="dialog"
		aria-modal="true"
		aria-labelledby="welcome-offer-title"
		aria-describedby="welcome-offer-description"
	>
		<div class="welcome-offer__content">
			<span class="welcome-offer__logo" aria-hidden="true"></span>

			<div class="welcome-offer__badge">
				<?= $welcomeOfferIsRomanian ? 'PRIMA COMANDĂ' : 'ПЕРВЫЙ ЗАКАЗ' ?>
			</div>

			<h2 id="welcome-offer-title" class="welcome-offer__title">
				<span><?= $welcomeOfferIsRomanian ? 'Reducere −18%' : 'Скидка −18%' ?></span>
				<span><?= $welcomeOfferIsRomanian ? 'la prima comandă' : 'на первый заказ' ?></span>
			</h2>

			<p id="welcome-offer-description" class="welcome-offer__description">
				<?= $welcomeOfferIsRomanian
					? 'Beneficiați de o reducere la prima achiziție în VIZAJE NICA.'
					: 'Получите скидку на первую покупку в VIZAJE NICA.' ?>
				<br class="welcome-offer__desktop-break">
				<?= $welcomeOfferIsRomanian
					? 'Oferta este valabilă o singură dată pentru clienții noi.'
					: 'Предложение действует один раз для новых покупателей.' ?>
			</p>

			<div class="welcome-offer__code-note">
				<?= $welcomeOfferIsRomanian
					? 'Codul promoțional se aplică automat în coș'
					: 'Промокод автоматически применяется в корзине' ?>
				<br class="welcome-offer__desktop-break">
				<?= $welcomeOfferIsRomanian ? 'și este valabil 7 zile.' : 'и действует 7 дней.' ?>
			</div>

			<div class="welcome-offer__actions">
				<button
					type="button"
					class="welcome-offer__submit"
					data-welcome-offer-register
				>
					<?= $welcomeOfferIsRomanian ? 'OBȚINE REDUCEREA' : 'ПОЛУЧИТЬ СКИДКУ' ?>
				</button>

				<button
					type="button"
					class="welcome-offer__later"
					data-welcome-offer-close
				>
					<?= $welcomeOfferIsRomanian ? 'Mai târziu' : 'Позже' ?>
				</button>
			</div>

			<div class="welcome-offer__divider" aria-hidden="true"></div>

			<p class="welcome-offer__terms">
				<?= $welcomeOfferIsRomanian
					? 'Reducerea nu se aplică pentru brandurile:'
					: 'Скидка не распространяется на бренды:' ?>
				<br>
				SHIK, Anastasia Beverly Hills, MAC.
			</p>
		</div>
	</section>
</div>
