<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
$accountUrl = '/' . $lclang . '/' . $menu['all'][15]->uri;
$options = [
    'access' => $ro ? 'Copie a datelor' : 'Получить копию данных',
    'correction' => $ro ? 'Corectarea datelor' : 'Исправить данные',
    'erasure' => $ro ? 'Ștergerea datelor' : 'Удалить данные',
    'restriction' => $ro ? 'Limitarea prelucrării' : 'Ограничить обработку',
    'objection' => $ro ? 'Opoziție față de marketing' : 'Возражение против маркетинга',
];
$selected = !empty($privacy_request_error) ? (string) $this->input->post('request_type') : '';
$details = !empty($privacy_request_error) ? (string) $this->input->post('request_details') : '';
?>
<main class="page account-data">
    <a class="account-data__back" href="<?= html_escape($accountUrl) ?>">
        <img src="/app/img/account/privacy-back.svg" width="20" height="20" alt="">
        <?= $ro ? 'Înapoi' : 'Назад' ?>
    </a>
    <h1><?= $ro ? 'Datele mele personale' : 'Мои персональные данные' ?></h1>
    <p class="account-data__intro"><?= $ro
        ? 'Puteți solicita o copie, corectarea, ștergerea sau limitarea prelucrării datelor. Vom examina cererea și vă vom răspunde, de regulă, în termen de o lună.'
        : 'Вы можете запросить копию, исправление, удаление или ограничение обработки данных. Мы рассмотрим запрос и, как правило, ответим в течение одного месяца.' ?></p>
    <?php if (!empty($privacy_request_success)) : ?>
        <p role="status"><?= $ro ? 'Solicitarea a fost trimisă.' : 'Запрос отправлен. Мы ответим в установленный срок.' ?></p>
    <?php elseif (!empty($privacy_request_error)) : ?>
        <p class="account-data__error" role="alert"><?= html_escape($privacy_request_error) ?></p>
    <?php endif; ?>
    <form method="post" class="account-data__form">
        <input type="hidden" name="personal_data_request" value="1">
        <input type="hidden" name="personal_data_csrf" value="<?= html_escape($personal_data_csrf ?? '') ?>">
        <fieldset class="account-data__choice">
            <legend><?= $ro ? 'Tipul solicitării' : 'Тип запроса' ?></legend>
            <details class="account-data__select" data-account-data-select>
                <summary>
                    <span data-account-data-value><?= html_escape($options[$selected] ?? ($ro ? 'Alegeți' : 'Выберите')) ?></span>
                    <img src="/app/img/account/privacy-chevron.svg" width="20" height="20" alt="">
                </summary>
                <div class="account-data__options">
                    <?php foreach ($options as $value => $label) : ?>
                        <label>
                            <input type="radio" name="request_type" value="<?= $value ?>" required<?= $selected === $value ? ' checked' : '' ?>>
                            <span><?= html_escape($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </details>
        </fieldset>
        <label class="account-data__comment" for="personal-data-request-details">
            <?= $ro ? 'Comentariu la solicitare' : 'Комментарий к запросу' ?>
        </label>
        <textarea id="personal-data-request-details" name="request_details" maxlength="4000"
            placeholder="<?= $ro ? 'Descrieți solicitarea (opțional)' : 'Опишите ваш запрос (необязательно)' ?>"><?= html_escape($details) ?></textarea>
        <button class="account-data__send" type="submit"><?= $ro ? 'Trimite solicitarea' : 'Отправить запрос' ?></button>
    </form>
    <a class="account-data__policy" href="/<?= $lclang ?>/<?= html_escape($menu['all'][23]->uri) ?>">
        <?= $ro ? 'Politica de confidențialitate și cookies' : 'Политика конфиденциальности и cookies' ?>
    </a>
</main>
<script src="/app/js/components/account-personal-data.js" defer></script>
