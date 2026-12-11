<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
$t = static function ($ru, $romanian) use ($ro) { return $ro ? $romanian : $ru; };
$title = $t('Мои адреса', 'Adresele mele');
$newTitle = $t('Новый адрес', 'Adresă nouă');
$listUrl = $accountUri . '?addresses';
$fields = [
    'city' => [$t('Город', 'Localitate'), $t('Выберите город', 'Alege localitatea'), 100, true, 'address-level2'],
    'street' => [$t('Улица', 'Stradă'), $t('Название улицы', 'Denumirea străzii'), 150, true, 'address-line1'],
    'house' => [$t('Дом', 'Casă'), $t('Номер дома', 'Numărul casei'), 32, true, ''],
    'entrance' => [$t('Подъезд', 'Scară'), $t('Номер подъезда', 'Numărul scării'), 32, false, ''],
    'apartment' => [$t('Квартира', 'Apartament'), $t('Номер квартиры', 'Numărul apartamentului'), 32, false, 'address-line2'],
    'floor' => [$t('Этаж', 'Etaj'), $t('Номер этажа', 'Numărul etajului'), 32, false, ''],
];
?>
<main class="page page--account-area page--account-addresses">
    <section class="account">
        <div class="account__container _container">
            <div class="account__content">
                <?php $this->load->view('pages/account/sidebar', ['accountUri' => $accountUri, 'isCreatorClient' => $isCreatorClient]); ?>
                <div class="account__main account-addresses<?= $addresses_adding ? ' account-addresses--adding' : '' ?>">
                    <a class="account-addresses__back" href="<?= html_escape($addresses_adding ? $listUrl : $accountUri) ?>">
                        <img src="/app/img/account/address-back.svg" width="20" height="20" alt="">
                        <?= $t('Назад', 'Înapoi') ?>
                    </a>
                    <?php $this->load->view('pages/account/back_button', ['backUrl' => $addresses_adding ? $listUrl : $accountUri, 'desktopOnly' => true]); ?>
                    <h1 class="account-addresses__title"><?= html_escape($title) ?></h1>
                    <?php if ($addresses_adding) : ?><h2 class="account-addresses__title-mobile"><?= html_escape($newTitle) ?></h2><?php endif; ?>
                    <p class="account-addresses__description account-addresses__description--list"><?= $t('Сохраняйте адреса, чтобы быстрее оформлять заказы.', 'Salvează adresele pentru a comanda mai repede.') ?></p>
                    <?php if ($addresses_adding) : ?>
                        <p class="account-addresses__description account-addresses__description--mobile"><?= $t('Укажите адрес, по которому мы сможем доставить ваш заказ.', 'Indică adresa la care putem livra comanda.') ?></p>
                        <h2 class="account-addresses__form-title"><?= html_escape($newTitle) ?></h2>
                        <?php if (!$addresses_available || isset($addresses_errors['save'])) : ?>
                            <p class="account-addresses__error" role="alert"><?= $t('Сохранение адресов пока недоступно.', 'Salvarea adreselor nu este disponibilă momentan.') ?></p>
                        <?php endif; ?>
                        <form class="account-addresses__form" method="post">
                            <input type="hidden" name="address_csrf" value="<?= html_escape($address_csrf) ?>">
                            <?php foreach ($fields as $field => [$label, $placeholder, $limit, $required, $autocomplete]) : ?>
                                <div class="account-addresses__field<?= in_array($field, ['city', 'street'], true) ? ' account-addresses__field--wide' : '' ?>">
                                    <label for="saved-address-<?= $field ?>">
                                        <?= html_escape($label) ?>
                                        <?php if ($required) : ?><span aria-hidden="true">*</span><?php else : ?><small><?= $t('необязательно', 'opțional') ?></small><?php endif; ?>
                                    </label>
                                    <input id="saved-address-<?= $field ?>" name="<?= $field ?>" type="text"
                                        placeholder="<?= html_escape($placeholder) ?>" value="<?= html_escape($addresses_values[$field]) ?>"
                                        maxlength="<?= (int) $limit ?>"<?= $required ? ' required' : '' ?>
                                        <?= $autocomplete !== '' ? ' autocomplete="' . $autocomplete . '"' : '' ?>
                                        <?= isset($addresses_errors[$field]) ? ' aria-invalid="true" aria-describedby="address-error-' . $field . '"' : '' ?>>
                                    <?php if (isset($addresses_errors[$field])) : ?>
                                        <small class="account-addresses__error" id="address-error-<?= $field ?>"><?= $t('Проверьте значение поля.', 'Verifică valoarea câmpului.') ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            <div class="account-addresses__actions">
                                <a href="<?= html_escape($listUrl) ?>"><?= $t('Отмена', 'Anulează') ?></a>
                                <button type="submit"<?= $addresses_available ? '' : ' disabled' ?>><?= $t('Сохранить адрес', 'Salvează adresa') ?></button>
                            </div>
                        </form>
                    <?php else : ?>
                        <div class="account-addresses__list">
                            <?php foreach ($account_addresses as $address) : ?>
                                <article class="account-addresses__saved">
                                    <strong><?= html_escape($address['city'] . ', ' . $address['street'] . ' ' . $address['house']) ?></strong>
                                    <?php $parts = []; ?>
                                    <?php foreach (['entrance', 'apartment', 'floor'] as $key) {
                                        if ($address[$key] !== '') $parts[] = $fields[$key][0] . ' ' . $address[$key];
                                    } ?>
                                    <?php if ($parts) : ?><p><?= html_escape(implode(' · ', $parts)) ?></p><?php endif; ?>
                                    <form method="post">
                                        <input type="hidden" name="address_csrf" value="<?= html_escape($address_csrf) ?>">
                                        <input type="hidden" name="address_action" value="delete">
                                        <input type="hidden" name="address_id" value="<?= (int) $address['id'] ?>">
                                        <button class="account-addresses__delete" type="submit"><?= $t('Удалить адрес', 'Șterge adresa') ?></button>
                                    </form>
                                </article>
                            <?php endforeach; ?>
                            <a class="account-addresses__add" href="<?= html_escape($accountUri) ?>?addresses=add">
                                <img src="/app/img/account/address-plus.svg" width="24" height="24" alt="">
                                <?= $t('Добавить адрес', 'Adaugă o adresă') ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>
