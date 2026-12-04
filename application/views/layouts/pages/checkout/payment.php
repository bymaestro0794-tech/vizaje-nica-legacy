<?php
defined('BASEPATH') or exit('No direct script access allowed');

$isRomanian =
	isset($lclang)
	&& $lclang === 'ro';

$paymentIcons = array(
	'cash' =>
		'/app/img/checkout/payment-cash.png',

	'terminal' =>
		'/app/img/checkout/payment-terminal.png',

	'online' =>
		'/app/img/checkout/payment-online.png',
);
?>

<section
	class="vn-checkout-step vn-checkout-step--payment"
	data-checkout-step="payment"
>
	<header
		class="vn-checkout-step__header"
		data-checkout-step-open="payment"
	>
		<div class="vn-checkout-step__heading">
			<span class="vn-checkout-step__number">
				3/3
			</span>

			<h2 class="vn-checkout-step__title">
				<?= $isRomanian
					? 'Plată'
					: 'Оплата' ?>
			</h2>
		</div>

		<button
			type="button"
			class="vn-checkout-step__edit"
			data-checkout-step-edit="payment"
			hidden
		>
			<?= $isRomanian
				? 'Modifică'
				: 'Изменить' ?>
		</button>
	</header>

	<div
		class="vn-checkout-step__summary"
		data-checkout-step-summary="payment"
		data-checkout-step-open="payment"
		hidden
	>
		<p
			class="vn-checkout-step__summary-title"
			data-payment-summary-title
		></p>

		<p
			class="vn-checkout-step__summary-text"
			data-payment-summary-text
		></p>
	</div>

	<div
		class="vn-checkout-step__content"
		data-checkout-step-content
	>
		<div class="vn-checkout-payment">

			<?php
			$paymentGroups = array(
				array(
					'label' => $isRomanian ? 'La primire' : 'При получении',
					'options' => array(
						array(3, 'terminal', $isRomanian ? 'Cu cardul la curier' : 'Картой курьеру', ''),
						array(1, 'cash', $isRomanian ? 'Numerar la curier' : 'Наличными курьеру', ''),
					),
				),
				array(
					'label' => $isRomanian ? 'Online' : 'Онлайн',
					'options' => array(
						array(2, 'online', $isRomanian ? 'Plată cu cardul' : 'Оплата картой', 'Visa, Mastercard, Apple Pay, Google Pay'),
					),
				),
			);
			?>
			<?php foreach ($paymentGroups as $group) : ?>
				<fieldset class="vn-checkout-payment__group">
					<legend class="vn-checkout-payment__eyebrow"><?= $group['label'] ?></legend>
					<div class="vn-checkout-payment__options">
						<?php foreach ($group['options'] as list($value, $icon, $title, $description)) : ?>
							<label class="vn-checkout-payment-option">
								<input type="radio" name="pay" value="<?= $value ?>"
									class="vn-checkout-payment-option__input" data-payment-option <?= $value === 3 ? 'checked' : '' ?>>
								<span class="vn-checkout-payment-option__content<?= $description !== '' ? ' vn-checkout-payment-option__content--detailed' : '' ?>">
									<span class="vn-checkout-payment-option__check" aria-hidden="true"></span>
									<span class="vn-checkout-payment-option__body">
										<span class="vn-checkout-payment-option__title"><?= $title ?></span>
										<?php if ($description !== '') : ?>
											<span class="vn-checkout-payment-option__description"><?= $description ?></span>
										<?php endif; ?>
									</span>
									<span class="vn-checkout-payment-option__icon" aria-hidden="true">
										<img src="<?= $paymentIcons[$icon] ?>" alt="" decoding="async">
									</span>
								</span>
							</label>
							<?php if ($value === 2) : ?>
								<div class="vn-checkout-payment__networks">
									<img src="/app/img/checkout/mastercard.png" alt="Mastercard">
									<img src="/app/img/checkout/visa.png" alt="Visa">
									<img src="/app/img/checkout/google-pay.png" alt="Google Pay">
									<img src="/app/img/checkout/apple-pay.png" alt="Apple Pay">
								</div>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endforeach; ?>

			<p class="vn-checkout-payment__availability">
				<?= $isRomanian
					? 'Disponibilitatea unor metode de plată depinde de dispozitiv și de livrarea aleasă.'
					: 'Доступность некоторых способов оплаты зависит от устройства и выбранной доставки.' ?>
			</p>
			<p class="vn-checkout-payment__helper">
				<?= $isRomanian
					? 'Pentru a continua, completați câmpurile obligatorii, acceptați prelucrarea datelor și alegeți metoda de livrare.'
					: 'Чтобы продолжить оформление, заполните обязательные поля, подтвердите согласие на обработку данных и выберите способ доставки.' ?>
			</p>
			<p class="vn-checkout-payment__provider-note">
				<?= $isRomanian
					? 'La plata cu cardul bancar, veți fi redirecționați către pagina Paynet pentru finalizarea plății.'
					: 'При оплате банковской картой вы будете перенаправлены на страницу Paynet для завершения оплаты.' ?>
			</p>


			<p
				class="vn-checkout-step__error"
				data-payment-error
				hidden
			></p>

			<div class="vn-checkout-payment__actions">
				<button type="submit" class="vn-checkout-summary__submit vn-checkout-payment__submit order_send" data-checkout-submit disabled>
					<span data-checkout-submit-text><?= $isRomanian ? 'Achită' : 'Оплатить' ?></span>
				</button>
			</div>

		</div>
	</div>
</section>
