<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
$t = static function ($ru, $romanian) use ($ro) { return $ro ? $romanian : $ru; };
$field = static function ($name, $label, $value, $options = []) {
    $id = 'profile-' . $name;
    ?>
    <div class="account-profile-form__field<?= !empty($options['muted']) ? ' account-profile-form__field--muted' : '' ?>">
        <label for="<?= $id ?>"><?= html_escape($label) ?><?php if (!empty($options['required'])) : ?><span aria-hidden="true">*</span><?php endif; ?></label>
        <input id="<?= $id ?>" name="<?= $name ?>" type="<?= $options['type'] ?? 'text' ?>" value="<?= html_escape((string) $value) ?>"
            placeholder="<?= html_escape($options['placeholder'] ?? '') ?>" maxlength="<?= (int) ($options['maxlength'] ?? 100) ?>"
            <?php if (!empty($options['required'])) echo 'required'; ?> <?php if (!empty($options['readonly'])) echo 'readonly'; ?>>
    </div>
    <?php
};
$birthday = trim((string) ($client_info->birthday ?? ''));
if ($birthday === '0000-00-00') $birthday = '';
?>
<section class="account-profile-form" aria-labelledby="account-profile-title">
    <a class="account-profile-form__back" href="<?= html_escape($accountUri) ?>" aria-label="<?= $t('Назад в личный кабинет', 'Înapoi la contul meu') ?>">
        <svg viewBox="0 0 25 15" width="25" height="15" fill="none" aria-hidden="true">
            <path stroke="currentColor" d="M6 2 .5 7.5 6 13"/>
            <path fill="currentColor" d="M1 7h20v1H1z"/>
        </svg>
        <?= $t('Назад', 'Înapoi') ?>
    </a>
    <h1 id="account-profile-title"><?= $t('Настройки профиля', 'Setările profilului') ?></h1>
    <p class="account-profile-form__intro"><?= $t('Не забудьте сохранить изменения в личных данных.', 'Nu uita să salvezi modificările datelor personale.') ?></p>
    <?php if (!empty($profile_form_notice)) : ?>
        <p role="status"><?= html_escape($profile_form_notice) ?></p>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="profile_form_csrf" value="<?= html_escape($profile_form_csrf ?? '') ?>">
        <section class="account-profile-form__section">
            <h2><?= $t('Личная информация', 'Informații personale') ?></h2>
            <?php $field('surname', SURNAME, $client_info->surname ?? '', ['required' => true]); ?>
            <?php $field('name', NAME, $client_info->name ?? '', ['required' => true]); ?>
            <fieldset class="account-profile-form__sex">
                <legend><?= SEX ?></legend>
                <?php foreach ([2 => $t('Мужчина', 'Bărbat'), 1 => $t('Женщина', 'Femeie')] as $value => $label) : ?>
                    <label><input type="radio" name="sex" value="<?= $value ?>"<?= (int) ($client_info->sex ?? 0) === $value ? ' checked' : '' ?>><?= html_escape($label) ?></label>
                <?php endforeach; ?>
            </fieldset>
        </section>
        <section class="account-profile-form__section">
            <h2><?= $t('Дата рождения', 'Data nașterii') ?></h2>
            <?php $field('birthday', BIRTHDAY, $birthday, ['required' => true, 'placeholder' => $t('ДД / ММ / ГГГГ', 'ZZ / LL / AAAA')]); ?>
        </section>
        <?php if (property_exists($client_info, 'profile_city')) : ?>
        <section class="account-profile-form__section">
            <h2><?= $t('Город', 'Localitate') ?></h2>
            <?php $field('profile_city', $t('Город', 'Localitate'), $client_info->profile_city, ['muted' => true, 'placeholder' => $t('Введите город', 'Introdu localitatea')]); ?>
        </section>
        <?php endif; ?>
        <section class="account-profile-form__section">
            <h2><?= $t('Контакты', 'Contacte') ?></h2>
            <?php $field('phone', $t('Номер телефона', 'Număr de telefon'), $client_info->phone ?? '', ['required' => true, 'readonly' => true, 'type' => 'tel', 'placeholder' => '+373 __ ___ ___']); ?>
            <?php $field('email', $t('Электронная почта', 'E-mail'), $client_info->email ?? '', ['required' => true, 'type' => 'email', 'maxlength' => 254, 'placeholder' => 'example@mail.com']); ?>
        </section>
        <button type="submit" class="account-profile-form__save"><?= $t('Сохранить', 'Salvează') ?></button>
    </form>
</section>
