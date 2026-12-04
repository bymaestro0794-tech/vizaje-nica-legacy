<?php
defined('BASEPATH') or exit('No direct script access allowed');

$isRomanian =
	isset($lclang)
	&& $lclang === 'ro';

$defaultStore =
	!empty($stores[0])
		? $stores[0]
		: null;

/*
 * Поменяй только эти пути
 * на реальные названия твоих иконок.
 */
$deliveryIcons = array(
	'pickup' =>
		'/app/img/checkout/store.png',

	'courier' =>
		'/app/img/checkout/courier.png',

	'express' =>
		'/app/img/checkout/express.png',
);
?>

<section
	class="
		vn-checkout-step
		vn-checkout-step--delivery
		is-open
	"
	data-checkout-step="delivery"
>
	<header
		class="vn-checkout-step__header"
		data-checkout-step-open="delivery"
	>
		<div class="vn-checkout-step__heading">
			<span class="vn-checkout-step__number">
				2/3
			</span>

			<h2 class="vn-checkout-step__title">
				<?= $isRomanian
					? 'Livrare'
					: 'Доставка' ?>
			</h2>
		</div>

		<button
			type="button"
			class="vn-checkout-step__edit"
			data-checkout-step-edit="delivery"
			hidden
		>
			<?= $isRomanian
				? 'Modifică'
				: 'Изменить' ?>
		</button>
	</header>

	<div
		class="vn-checkout-step__summary"
		data-checkout-step-summary="delivery"
		data-checkout-step-open="delivery"
		hidden
	>
		<p
			class="vn-checkout-step__summary-title"
			data-delivery-summary-title
		></p>

		<p
			class="vn-checkout-step__summary-text"
			data-delivery-summary-text
		></p>
	</div>

	<div
		class="vn-checkout-step__content"
		data-checkout-step-content
	>
		<div class="vn-checkout-delivery">

			<p class="vn-checkout-delivery__eyebrow">
				<?= $isRomanian
					? 'Metoda de livrare'
					: 'Способ доставки' ?>
			</p>

			<div class="vn-checkout-delivery__options">

				<!-- PICKUP -->
				<label class="vn-checkout-option vn-checkout-option--pickup">
					<input
						type="radio"
						name="delivery"
						value="1"
						class="vn-checkout-option__input"
						data-delivery-option
						<?= $defaultStore ? 'checked' : 'disabled' ?>
					>

					<span class="vn-checkout-option__content">

						<span class="vn-checkout-option__icon">
							<img
								src="<?= $deliveryIcons['pickup'] ?>"
								alt=""
								loading="eager"
								decoding="async"
							>
						</span>

						<span class="vn-checkout-option__body">
							<span class="vn-checkout-option__title">
								<?= $isRomanian
									? 'Ridicare din magazin'
									: 'Самовывоз' ?>
							</span>

							<span class="vn-checkout-option__description">
								<?= $isRomanian
									? 'Din magazinul VIZAJE NICA'
									: 'Из магазина VIZAJE NICA' ?>
							</span>
						</span>

						<span class="vn-checkout-option__side">
							<span class="vn-checkout-option__price">
								<?= $isRomanian
									? 'Gratuit'
									: 'Бесплатно' ?>
							</span>

							<span
								class="vn-checkout-option__check"
								aria-hidden="true"
							>
								<svg
									width="14"
									height="14"
									viewBox="0 0 14 14"
									fill="none"
									xmlns="http://www.w3.org/2000/svg"
								>
									<path
										d="M3 7.2L5.55 9.75L11 4.3"
										stroke="currentColor"
										stroke-width="1.5"
										stroke-linecap="round"
										stroke-linejoin="round"
									/>
								</svg>
							</span>
						</span>

					</span>
				</label>

				<!-- COURIER -->
				<label class="vn-checkout-option vn-checkout-option--courier">
					<input
						type="radio"
						name="delivery"
						value="2"
						class="vn-checkout-option__input"
						data-delivery-option
						<?= $defaultStore ? '' : 'checked' ?>
					>

					<span class="vn-checkout-option__content">

						<span class="vn-checkout-option__icon">
							<img
								src="<?= $deliveryIcons['courier'] ?>"
								alt=""
								loading="eager"
								decoding="async"
							>
						</span>

						<span class="vn-checkout-option__body">
							<span class="vn-checkout-option__title">
								<?= $isRomanian
									? 'Livrare prin curier'
									: 'Курьерская доставка' ?>
							</span>

							<span class="vn-checkout-option__description">
								<?= $isRomanian ? 'La adresa indicată' : 'По указанному адресу' ?>
							</span>
						</span>

						<span class="vn-checkout-option__side">
							<span class="vn-checkout-option__price">
								<?php if (!empty($delivery_price)) : ?>

									<?= mdl_format($delivery_price) ?>
									<?= MDL ?>

								<?php else : ?>

									<?= $isRomanian
										? 'Gratuit'
										: 'Бесплатно' ?>

								<?php endif; ?>
							</span>

							<span
								class="vn-checkout-option__check"
								aria-hidden="true"
							>
								<svg
									width="14"
									height="14"
									viewBox="0 0 14 14"
									fill="none"
								>
									<path
										d="M3 7.2L5.55 9.75L11 4.3"
										stroke="currentColor"
										stroke-width="1.5"
										stroke-linecap="round"
										stroke-linejoin="round"
									/>
								</svg>
							</span>
						</span>

					</span>
				</label>
			<?php if (!empty($express_delivery_enabled)) : ?>
				<!-- EXPRESS -->
				<label class="vn-checkout-option vn-checkout-option--express">
					<input
						type="radio"
						name="delivery"
						value="3"
						class="vn-checkout-option__input"
						data-delivery-option
					>

					<span class="vn-checkout-option__content">

						<span class="vn-checkout-option__icon">
							<img
								src="<?= $deliveryIcons['express'] ?>"
								alt=""
								loading="eager"
								decoding="async"
							>
						</span>

						<span class="vn-checkout-option__body">
							<span class="vn-checkout-option__title">
								<?= $isRomanian
									? 'Livrare expres'
									: 'Срочная доставка' ?>
							</span>

							<span class="vn-checkout-option__description">
								<?= $isRomanian
									? 'Livrare în aproximativ 3 ore'
									: 'Доставка примерно в течение 3 часов' ?>
							</span>
						</span>

						<span class="vn-checkout-option__side">
							<span class="vn-checkout-option__price">
								100 <?= MDL ?>
							</span>

							<span
								class="vn-checkout-option__check"
								aria-hidden="true"
							>
								<svg
									width="14"
									height="14"
									viewBox="0 0 14 14"
									fill="none"
								>
									<path
										d="M3 7.2L5.55 9.75L11 4.3"
										stroke="currentColor"
										stroke-width="1.5"
										stroke-linecap="round"
										stroke-linejoin="round"
									/>
								</svg>
							</span>
						</span>

					</span>
				</label>
				<button type="button" class="vn-checkout-express" role="switch" aria-checked="false" data-checkout-express hidden>
					<span>
						<strong><?= $isRomanian ? 'Livrare expres' : 'Быстрая доставка' ?></strong>
						<small><?= $isRomanian ? 'În decurs de 3 ore' : 'В течение 3 часов' ?></small>
					</span>
					<span>100 <?= MDL ?></span>
					<span class="vn-checkout-express__track" aria-hidden="true"></span>
				</button>
			<?php endif; ?>
			</div>

			<?php if ($defaultStore) : ?>
				<div class="vn-checkout-pickup-inline" data-delivery-pickup hidden>
					<p class="vn-checkout-delivery__label"><?= $isRomanian ? 'Magazin pentru ridicare' : 'Магазин для самовывоза' ?></p>
					<div class="vn-checkout-pickup-inline__store">
						<span class="vn-checkout-pickup-inline__indicator" aria-hidden="true"></span>
						<span>
							<strong class="stores_title" data-selected-store-title><?= htmlspecialchars((string) $defaultStore->title, ENT_QUOTES, 'UTF-8') ?></strong>
							<small class="stores_address" data-selected-store-address><?= htmlspecialchars((string) $defaultStore->text, ENT_QUOTES, 'UTF-8') ?></small>
						</span>
					</div>
					<p class="vn-checkout-delivery__note"><?= $isRomanian ? 'Ridicarea comenzilor este disponibilă momentan doar la Shopping MallDova.' : 'Самовывоз пока доступен только в Shopping MallDova.' ?></p>
					<input type="hidden" name="stores" class="stores_id" value="<?= (int) $defaultStore->id ?>">
				</div>
			<?php endif; ?>

			<div
				class="vn-checkout-delivery__address"
				data-delivery-address
				hidden
			>
				<div class="vn-checkout-delivery__address-head">
					<p class="vn-checkout-delivery__label">
						<?= $isRomanian
							? 'Adresa de livrare'
							: 'Адрес доставки' ?>
					</p>
				</div>

				<div class="vn-checkout-fields">
					<?php if (!empty($checkout_saved_addresses)) : ?>
						<div class="vn-checkout-field vn-checkout-field--wide" data-checkout-saved-address>
							<span class="vn-checkout-field__label" id="checkout-saved-address-label"><?= $isRomanian ? 'Adrese salvate' : 'Сохранённые адреса' ?></span>
							<details class="vn-checkout-address-picker">
								<summary aria-labelledby="checkout-saved-address-label checkout-saved-address-value">
									<span id="checkout-saved-address-value"><?= $isRomanian ? 'Selectează o adresă' : 'Выберите адрес' ?></span>
									<img src="/app/img/account/privacy-chevron.svg" width="20" height="20" alt="">
								</summary>
								<div class="vn-checkout-address-picker__options">
								<?php foreach ($checkout_saved_addresses as $savedAddress) : ?>
									<?php $fields = [
										'city' => $savedAddress['city'], 'address' => $savedAddress['street'], 'house' => $savedAddress['house'],
										'porch' => $savedAddress['entrance'], 'apartament' => $savedAddress['apartment'], 'floor' => $savedAddress['floor'],
									]; ?>
									<button type="button" aria-pressed="false" data-fields="<?= html_escape(json_encode($fields, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
										<?= html_escape($fields['city'] . ', ' . $fields['address'] . ' ' . $fields['house'] . ($fields['apartament'] !== '' ? ' · ' . $fields['apartament'] : '')) ?>
									</button>
								<?php endforeach; ?>
								</div>
							</details>
							<div class="vn-checkout-address-sheet" hidden inert aria-hidden="true">
								<section role="dialog" aria-modal="true" aria-labelledby="checkout-address-sheet-title">
									<h2 id="checkout-address-sheet-title"><?= $isRomanian ? 'Adrese salvate' : 'Сохранённые адреса' ?></h2>
								</section>
							</div>
						</div>
						<script src="<?= asset_url('app/js/components/checkout/saved-addresses.js') ?>" defer></script>
					<?php endif; ?>

					<label class="vn-checkout-field vn-checkout-field--wide">
						<span class="vn-checkout-field__label">
							<?= $isRomanian
								? 'Localitate'
								: 'Город' ?>
							<span class="vn-checkout-delivery__required" aria-hidden="true">*</span>
						</span>

						<span class="vn-checkout-field__control">
							<span class="vn-checkout-field__icon" aria-hidden="true">
								<svg class="lucide lucide-map-pin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
									<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
									<circle cx="12" cy="10" r="2.5" />
								</svg>
							</span>

							<input
								type="text"
								name="city"
								class="vn-checkout-field__input"
								autocomplete="address-level2"
								list="checkout-delivery-cities"
								placeholder="<?= $isRomanian ? 'Introduceți localitatea' : 'Введите населённый пункт' ?>"
							>
						</span>

						<p
							class="vn-checkout-field__error"
							data-delivery-field-error="city"
							hidden
						></p>
					</label>
					<datalist id="checkout-delivery-cities">
						<?php foreach ($checkout_cities as $canonicalCity => $aliases) : ?>
							<?php foreach (array_merge(array($canonicalCity), $aliases) as $cityName) : ?>
								<option value="<?= htmlspecialchars($cityName, ENT_QUOTES, 'UTF-8') ?>"></option>
							<?php endforeach; ?>
						<?php endforeach; ?>
					</datalist>

					<label class="vn-checkout-field vn-checkout-field--wide">
						<span class="vn-checkout-field__label">
							<?= $isRomanian
								? 'Stradă'
								: 'Улица' ?>
							<span class="vn-checkout-delivery__required" aria-hidden="true">*</span>
						</span>

							<span class="vn-checkout-field__control">
								<span class="vn-checkout-field__icon" aria-hidden="true">
									<svg class="lucide lucide-route" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
										<circle cx="6" cy="19" r="3" />
										<path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15" />
										<circle cx="18" cy="5" r="3" />
									</svg>
								</span>

								<input
									type="text"
									name="address"
									class="vn-checkout-field__input"
									autocomplete="address-line1"
									placeholder="<?= $isRomanian ? 'Numele străzii' : 'Название улицы' ?>"
								>
							</span>

							<p
								class="vn-checkout-field__error"
								data-delivery-field-error="address"
								hidden
							></p>
					</label>

					<label class="vn-checkout-field">
						<span class="vn-checkout-field__label">
								<?= $isRomanian
									? 'Casă'
									: 'Дом' ?>
								<span class="vn-checkout-delivery__required" aria-hidden="true">*</span>
							</span>

							<span class="vn-checkout-field__control">
								<span class="vn-checkout-field__icon" aria-hidden="true">
									<svg class="lucide lucide-house" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
										<path d="m3 10 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
										<path d="M9 22V12h6v10" />
									</svg>
								</span>

								<input
									type="text"
									name="house"
									placeholder="<?= $isRomanian ? 'Numărul casei' : 'Номер дома' ?>"
									class="vn-checkout-field__input"
								>
							</span>

							<p
								class="vn-checkout-field__error"
								data-delivery-field-error="house"
								hidden
							></p>
						</label>

					<label class="vn-checkout-field">
							<span class="vn-checkout-field__label">
								<?= $isRomanian
									? 'Scară'
									: 'Подъезд' ?>
								<small><?= $isRomanian ? '(opțional)' : '(необязательно)' ?></small>
							</span>

							<span class="vn-checkout-field__control">
								<span class="vn-checkout-field__icon" aria-hidden="true">
									<svg class="lucide lucide-stairs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
										<path d="M3 18h3v-5h5V8h5V3h5" />
									</svg>
								</span>

								<input
									type="text"
									name="porch"
									placeholder="<?= $isRomanian ? 'Numărul scării' : 'Номер подъезда' ?>"
									class="vn-checkout-field__input"
								>
							</span>

							<p
								class="vn-checkout-field__error"
								data-delivery-field-error="porch"
								hidden
							></p> 
						</label>

					<label class="vn-checkout-field">
						<span class="vn-checkout-field__label">
							<?= $isRomanian
								? 'Apartament'
								: 'Квартира' ?>
							<small><?= $isRomanian ? '(opțional)' : '(необязательно)' ?></small>
						</span>

						<span class="vn-checkout-field__control">
							<span class="vn-checkout-field__icon" aria-hidden="true">
								<svg class="lucide lucide-building-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
									<path d="M6 22V2h12v20M6 12H3v10h18V12h-3" />
									<path d="M10 6h1m3 0h1m-5 4h1m3 0h1m-5 4h1m3 0h1" />
								</svg>
							</span>

							<input
								type="text"
								name="apartament"
								placeholder="<?= $isRomanian ? 'Numărul apartamentului' : 'Номер квартиры' ?>"
								class="vn-checkout-field__input"
							>
						</span>
					</label>

					<label class="vn-checkout-field">
						<span class="vn-checkout-field__label"><?= $isRomanian ? 'Etaj' : 'Этаж' ?> <small><?= $isRomanian ? '(opțional)' : '(необязательно)' ?></small></span>
						<input type="text" name="floor" class="vn-checkout-field__input"
							placeholder="<?= $isRomanian ? 'Numărul etajului' : 'Номер этажа' ?>">
					</label>
				</div>
				<p class="vn-checkout-delivery__note"><?= $isRomanian ? 'Costul și termenul de livrare se confirmă după alegerea adresei.' : 'Стоимость и срок доставки уточняются после выбора адреса.' ?></p>
			</div>

			<p
				class="vn-checkout-step__error"
				data-delivery-error
				hidden
			></p>

		</div>
	</div>
</section>
