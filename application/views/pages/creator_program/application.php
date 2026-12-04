<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$isRo = $lclang === 'ro';
$values = isset($form_values) && is_array($form_values) ? $form_values : array();
$clientName = trim((string) ($creator_client->name ?? '') . ' ' . (string) ($creator_client->surname ?? ''));
$assetBase = function_exists('base_url') ? rtrim(base_url(), '/') . '/' : '/';
$draftKey = 'vizaje.creator-application.draft.v1.' . (int) ($creator_client->id ?? 0);
$ruApplicationUrl = $assetBase . 'ru/partners/apply';
$roApplicationUrl = $assetBase . 'ro/parteneri/apply';
$accountUrl = $assetBase . $lclang . '/' . ($menu['all'][15]->uri ?? ($isRo ? 'contul-meu' : 'lichnyiy-kabinet'));
$homeUrl = $isRo ? $assetBase : $assetBase . 'ru';
if (empty($form_error) && empty($values['partnership_format'])) { $values['partnership_format'] = 'blogger_influencer'; }
if (empty($form_error)) {
    $profileBirthday = trim((string) ($creator_client->birthday ?? ''));
    if (empty($values['date_of_birth']) && preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $profileBirthday, $birthdayParts)
        && checkdate((int) $birthdayParts[2], (int) $birthdayParts[1], (int) $birthdayParts[3])) {
        $values['date_of_birth'] = $birthdayParts[3] . '-' . $birthdayParts[2] . '-' . $birthdayParts[1];
    } elseif (empty($values['date_of_birth']) && preg_match('/^\d{4}-\d{2}-\d{2}(?:\s|$)/', $profileBirthday)) {
        $values['date_of_birth'] = substr($profileBirthday, 0, 10);
    }
    if (empty($values['sex']) && preg_match('/^[12](?:\.0+)?$/', trim((string) ($creator_client->sex ?? '')))) {
        $values['sex'] = (string) (int) $creator_client->sex;
    }
}
$value = static function ($key) use ($values) { return html_escape((string) ($values[$key] ?? '')); };
?>
<header class="creator-application__topbar">
    <nav class="creator-application__topbar-inner" aria-label="<?= $isRo ? 'Navigare formular' : 'Навигация по форме' ?>">
        <a class="creator-application__back" href="<?= html_escape($accountUrl) ?>">
            <img src="<?= html_escape($assetBase) ?>app/img/creator-application/back.svg" alt="">
            <span><?= $isRo ? 'Înapoi' : 'Назад' ?></span>
        </a>
        <a class="creator-application__language" href="<?= html_escape($isRo ? $ruApplicationUrl : $roApplicationUrl) ?>" lang="<?= $isRo ? 'ru' : 'ro' ?>">
            <img src="<?= html_escape($assetBase) ?>app/img/creator-application/globe.svg" alt="">
            <span><?= $isRo ? 'RU' : 'RO' ?></span>
        </a>
        <a class="creator-application__close" href="<?= html_escape($homeUrl) ?>" aria-label="<?= $isRo ? 'Închide formularul' : 'Закрыть форму' ?>">
            <img src="<?= html_escape($assetBase) ?>app/img/creator-application/close.svg" alt="">
        </a>
    </nav>
</header>
<main class="creator-application">
    <header class="creator-application__intro">
        <h1><?= $isRo ? 'Cerere de participare' : 'Заявка на участие' ?></h1>
        <p><?= $isRo ? 'Completați formularul. Vă vom comunica decizia prin email.' : 'Заполните заявку. Мы сообщим решение на email вашего аккаунта.' ?></p>
    </header>
    <section class="creator-application__identity" aria-label="<?= $isRo ? 'Datele contului' : 'Данные аккаунта' ?>">
        <strong><?= html_escape($clientName) ?></strong>
        <span><?= html_escape((string) ($creator_client->email ?? '')) ?></span>
        <span><?= html_escape((string) ($creator_client->phone ?? '')) ?></span>
    </section>
    <?php if (!empty($form_error)) { ?><p class="creator-application__error" role="alert"><?= html_escape($form_error) ?></p><?php } ?>
    <form method="post" action="/<?= $isRo ? 'ro/parteneri' : 'ru/partners' ?>/apply/submit" data-draft-key="<?= html_escape($draftKey) ?>" data-server-errors="<?= !empty($form_error) ? '1' : '0' ?>">
        <input type="hidden" name="creator_application_csrf" value="<?= html_escape((string) ($creator_application_csrf ?? '')) ?>">
        <section class="creator-application__personal">
            <h2><?= $isRo ? 'Date personale' : 'Личные данные' ?></h2>
            <div class="creator-application__profile">
                <div class="creator-application__field">
                    <label for="date_of_birth"><?= $isRo ? 'Data nașterii' : 'Дата рождения' ?><span class="creator-application__required" aria-hidden="true"> *</span></label>
                    <input id="date_of_birth" name="date_of_birth" type="date" max="<?= date('Y-m-d') ?>" value="<?= $value('date_of_birth') ?>" required>
                </div>
                <div class="creator-application__field">
                    <label for="sex-trigger"><?= $isRo ? 'Gen' : 'Пол' ?></label>
                    <select id="sex" name="sex" class="creator-application__native-select">
                        <option value=""><?= $isRo ? 'Selectați' : 'Выберите' ?></option>
                        <option value="2" <?= $value('sex') === '2' ? 'selected' : '' ?>><?= $isRo ? 'Bărbat' : 'Мужской' ?></option>
                        <option value="1" <?= $value('sex') === '1' ? 'selected' : '' ?>><?= $isRo ? 'Femeie' : 'Женский' ?></option>
                    </select>
                </div>
            </div>
        </section>
        <section class="creator-application__social-section">
            <h2><?= $isRo ? 'Rețele sociale' : 'Социальные сети' ?></h2>
            <div class="creator-application__socials">
                <div class="creator-application__social-row">
                    <div class="creator-application__social-field">
                        <label for="instagram">Instagram</label>
                        <input id="instagram" name="instagram" type="url" maxlength="500" value="<?= $value('instagram') ?>" placeholder="<?= $isRo ? 'Link către profil' : 'Ссылка на профиль' ?>">
                    </div>
                </div>
                <div class="creator-application__social-row">
                    <div class="creator-application__social-field">
                        <label for="tiktok">TikTok</label>
                        <input id="tiktok" name="tiktok" type="url" maxlength="500" value="<?= $value('tiktok') ?>" placeholder="<?= $isRo ? 'Link către profil' : 'Ссылка на профиль' ?>">
                    </div>
                </div>
                <div class="creator-application__social-row">
                    <div class="creator-application__social-field">
                        <label for="other_social"><?= $isRo ? 'Altă platformă' : 'Другая платформа' ?></label>
                        <input id="other_social" name="other_social" type="url" maxlength="500" value="<?= $value('other_social') ?>" placeholder="<?= $isRo ? 'Link' : 'Ссылка' ?>">
                    </div>
                </div>
            </div>
        </section>
        <div class="creator-application__field creator-application__audience">
            <label for="audience_size-trigger"><?= $isRo ? 'Mărimea audienței *' : 'Размер аудитории *' ?></label>
            <select id="audience_size" name="audience_size" class="creator-application__native-select" data-required="true">
                <option value=""><?= $isRo ? 'Alegeți intervalul' : 'Выберите диапазон' ?></option>
                <?php
                $audiences = array(
                    'under_1000' => 'до 1 000',
                    '1000_5000' => '1 000–5 000',
                    '5000_10000' => '5 000–10 000',
                    '10000_50000' => '10 000–50 000',
                    '50000_100000' => '50 000–100 000',
                    'over_100000' => 'более 100 000',
                );
                foreach ($audiences as $key => $label) {
                ?><option value="<?= $key ?>" <?= $value('audience_size') === $key ? 'selected' : '' ?>><?= $label ?></option><?php } ?>
            </select>
        </div>
        <p class="creator-application__hint" aria-live="polite"><?= $isRo ? 'Adăugați cel puțin o rețea socială.' : 'Укажите хотя бы одну социальную сеть.' ?></p>
        <fieldset class="creator-application__format">
            <legend><?= $isRo ? 'Format de colaborare *' : 'Формат сотрудничества *' ?></legend>
            <div class="creator-application__radio-list">
                <?php
                $formats = array(
                    'blogger_influencer' => $isRo ? 'Blogger / Influencer' : 'Блогер / Инфлюенсер',
                    'ugc_creator' => $isRo ? 'Creator UGC' : 'UGC-креатор',
                    'both' => $isRo ? 'Ambele formate' : 'Оба формата',
                );
                foreach ($formats as $key => $label) {
                ?><label class="creator-application__radio"><input type="radio" name="partnership_format" value="<?= $key ?>" <?= $value('partnership_format') === $key ? 'checked' : '' ?> required><span><?= html_escape($label) ?></span></label><?php } ?>
            </div>
        </fieldset>
        <div class="creator-application__field creator-application__description-field">
            <label for="content_description"><?= $isRo ? 'Ce tip de conținut creați? *' : 'Какой контент вы создаёте? *' ?></label>
            <textarea id="content_description" name="content_description" maxlength="1000" placeholder="<?= $isRo ? 'Descrieți formatele, temele și stilul conținutului...' : 'Расскажите о форматах, темах и стиле вашего контента...' ?>" required><?= $value('content_description') ?></textarea>
        </div>
        <div class="creator-application__field creator-application__reason-field">
            <label for="partnership_reason"><?= $isRo ? 'De ce doriți să colaborați cu Vizaje-Nica? *' : 'Почему хотите сотрудничать с Vizaje-Nica? *' ?></label>
            <textarea id="partnership_reason" name="partnership_reason" maxlength="1000" placeholder="<?= $isRo ? 'Spuneți-ne ce vă atrage la programul nostru...' : 'Расскажите, что вас привлекает в нашей партнёрской программе...' ?>" required><?= $value('partnership_reason') ?></textarea>
        </div>
        <label class="creator-application__consent">
            <input type="checkbox" name="consent" value="1" <?= $value('consent') === '1' ? 'checked' : '' ?> required>
            <span><?= $isRo ? 'Sunt de acord cu prelucrarea datelor personale în conformitate cu ' : 'Я согласен(-на) на обработку персональных данных в соответствии с ' ?><a href="/<?= $lclang ?>/<?= html_escape($menu['all'][23]->uri ?? '') ?>" target="_blank" rel="noopener noreferrer"><?= html_escape($menu['all'][23]->title ?? ($isRo ? 'Politica de confidențialitate' : 'Политикой конфиденциальности')) ?></a>.</span>
        </label>
        <div class="creator-application__actions">
            <a href="<?= html_escape($accountUrl) ?>"><?= $isRo ? 'Înapoi în cont' : 'Вернуться в аккаунт' ?></a>
            <button type="submit"><?= $isRo ? 'Trimite cererea' : 'Отправить заявку' ?></button>
        </div>
    </form>
</main>
<script>
(function () {
    var root = document.querySelector('.creator-application');
    if (!root) return;
    var form = root.querySelector('form');
    var draftKey = form ? form.getAttribute('data-draft-key') : '';
    var draftFields = ['date_of_birth', 'sex', 'audience_size', 'instagram', 'tiktok', 'other_social', 'partnership_format', 'content_description', 'partnership_reason'];
    var widgets = [];
    root.querySelectorAll('select.creator-application__native-select').forEach(function (select) {
        var wrapper = document.createElement('div');
        wrapper.className = 'creator-application__select creator-application__select--' + select.id;
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        wrapper.classList.add('is-enhanced');

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.id = select.id + '-trigger';
        trigger.className = 'creator-application__select-trigger';
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        var menu = document.createElement('div');
        menu.className = 'creator-application__select-menu';
        menu.id = select.id + '-options';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;
        trigger.setAttribute('aria-controls', menu.id);

        var options = [];
        Array.prototype.forEach.call(select.options, function (option) {
            if (option.value === '') return;
            var item = document.createElement('button');
            item.type = 'button';
            item.className = 'creator-application__select-option';
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
            item.textContent = option.textContent;
            item.addEventListener('click', function () {
                select.value = option.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                update();
                close();
                trigger.focus();
            });
            menu.appendChild(item);
            options.push({ native: option, button: item });
        });

        function update() {
            var selected = select.options[select.selectedIndex];
            trigger.textContent = selected ? selected.textContent : '';
            trigger.classList.toggle('is-placeholder', !select.value);
            options.forEach(function (entry) {
                entry.button.setAttribute('aria-selected', entry.native.value === select.value ? 'true' : 'false');
            });
            wrapper.classList.remove('has-error');
            trigger.removeAttribute('aria-invalid');
        }
        function close() {
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        }
        trigger.addEventListener('click', function () {
            var isOpen = trigger.getAttribute('aria-expanded') === 'true';
            menu.hidden = isOpen;
            trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            if (!isOpen) {
                var firstOption = options.find(function (entry) { return entry.native.value !== ''; });
                if (firstOption) firstOption.button.focus();
            }
        });
        trigger.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                trigger.click();
            }
        });
        menu.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                close();
                trigger.focus();
            }
        });
        select.addEventListener('change', update);
        wrapper.appendChild(trigger);
        wrapper.appendChild(menu);
        select.setAttribute('aria-hidden', 'true');
        select.tabIndex = -1;
        update();
        widgets.push({ select: select, wrapper: wrapper, trigger: trigger, close: close });
    });

    document.addEventListener('click', function (event) {
        widgets.forEach(function (widget) {
            if (!widget.wrapper.contains(event.target)) widget.close();
        });
    });
    function getDraft() {
        var draft = {};
        draftFields.forEach(function (name) {
            var controls = form.querySelectorAll('[name="' + name + '"]');
            if (!controls.length) return;
            if (controls[0].type === 'radio') {
                var selected = Array.prototype.find.call(controls, function (control) { return control.checked; });
                draft[name] = selected ? selected.value : '';
            } else {
                draft[name] = controls[0].value;
            }
        });
        return draft;
    }
    function saveDraft() {
        if (!draftKey || !form) return;
        try { localStorage.setItem(draftKey, JSON.stringify({ savedAt: Date.now(), values: getDraft() })); } catch (error) {}
    }
    function restoreDraft() {
        if (!draftKey || !form || form.getAttribute('data-server-errors') === '1') return false;
        try {
            var saved = JSON.parse(localStorage.getItem(draftKey) || 'null');
            if (!saved || !saved.values || typeof saved.values !== 'object') return false;
            draftFields.forEach(function (name) {
                if (typeof saved.values[name] !== 'string') return;
                var controls = form.querySelectorAll('[name="' + name + '"]');
                if (!controls.length) return;
                if (controls[0].type === 'radio') {
                    controls.forEach(function (control) { control.checked = control.value === saved.values[name]; });
                } else if (controls[0].tagName === 'SELECT') {
                    var hasOption = Array.prototype.some.call(controls[0].options, function (option) { return option.value === saved.values[name]; });
                    if (hasOption) {
                        controls[0].value = saved.values[name];
                        controls[0].dispatchEvent(new Event('change', { bubbles: true }));
                    }
                } else {
                    var maxLength = controls[0].maxLength > 0 ? controls[0].maxLength : 1000;
                    controls[0].value = saved.values[name].slice(0, maxLength);
                }
            });
            return true;
        } catch (error) { return false; }
    }
    if (form) {
        var restoredDraft = restoreDraft();
        if (form.getAttribute('data-server-errors') === '1' || !restoredDraft) saveDraft();
        var saveTimer = null;
        form.addEventListener('input', function () {
            window.clearTimeout(saveTimer);
            saveTimer = window.setTimeout(saveDraft, 300);
        });
        form.addEventListener('change', saveDraft);
        form.addEventListener('focusout', saveDraft);
        form.addEventListener('submit', saveDraft);
        window.addEventListener('pagehide', saveDraft);
    }
    if (form) form.addEventListener('submit', function (event) {
        for (var i = 0; i < widgets.length; i++) {
            var widget = widgets[i];
            if (widget.select.dataset.required === 'true' && !widget.select.value) {
                event.preventDefault();
                widget.wrapper.classList.add('has-error');
                widget.trigger.setAttribute('aria-invalid', 'true');
                widget.trigger.focus();
                break;
            }
        }
        if (event.defaultPrevented) return;
        var socials = root.querySelectorAll('.creator-application__social-field input');
        var hasSocial = Array.prototype.some.call(socials, function (input) { return input.value.trim() !== ''; });
        var hint = root.querySelector('.creator-application__hint');
        if (!hasSocial) {
            event.preventDefault();
            if (hint) hint.classList.add('is-error');
            if (socials.length) socials[0].focus();
        }
    });
    root.querySelectorAll('.creator-application__social-field input').forEach(function (input) {
        input.addEventListener('input', function () {
            var socials = root.querySelectorAll('.creator-application__social-field input');
            var hasSocial = Array.prototype.some.call(socials, function (field) { return field.value.trim() !== ''; });
            var hint = root.querySelector('.creator-application__hint');
            if (hint && hasSocial) hint.classList.remove('is-error');
        });
    });
})();
</script>
