<div class="portlet light bordered">
    <div class="portlet-title"><div class="caption">Настройки розыгрыша</div></div>
    <div class="portlet-body">
        <p>
            <a class="btn default" href="/<?= ADM_CONTROLLER ?>/raffle_settings">Настройки розыгрыша</a>
            <a class="btn default" href="/<?= ADM_CONTROLLER ?>/raffle_participants">Участники розыгрыша</a>
        </p>
        <?php if (!empty($box_raffle_installed)) : ?>
            <?php $raffle = json_decode($theme_settings['box_raffle_settings'], true) ?: array(); ?>
            <form method="post" action="/<?= ADM_CONTROLLER ?>/site_themes/save_box_raffle">
                <p><label><input type="checkbox" name="enabled" value="1" <?= !empty($raffle['enabled']) ? 'checked' : '' ?>> Показывать розыгрыш</label></p>
                <?php foreach (array(
                    'starts_at' => array('Начало (время Кишинёва)', 'datetime-local', ''),
                    'ends_at' => array('Окончание (время Кишинёва)', 'datetime-local', ''),
                    'min_total' => array('Минимальная сумма товаров после скидок, MDL (0 — без порога)', 'number', '1500'),
                    'winners' => array('Количество победителей', 'number', '1'),
                    'reply_days' => array('Срок ответа победителя, дней', 'number', '7'),
                ) as $field => list($label, $type, $default)) : ?>
                    <div class="form-group">
                        <label for="raffle-<?= $field ?>"><?= $label ?></label>
                        <input class="form-control" id="raffle-<?= $field ?>" name="<?= $field ?>" type="<?= $type ?>"
                            <?= $type === 'number' ? 'min="' . ($field === 'min_total' ? '0' : '1') . '"' : '' ?>
                            value="<?= html_escape($raffle[$field] ?? $default) ?>" required>
                    </div>
                <?php endforeach; ?>
                <?php foreach (array('ru' => 'RU', 'ro' => 'RO') as $lang => $label) : ?>
                    <div class="form-group">
                        <label for="raffle-title-<?= $lang ?>">Название билета (<?= $label ?>)</label>
                        <input class="form-control" id="raffle-title-<?= $lang ?>" name="title_<?= $lang ?>"
                            maxlength="150" value="<?= html_escape($raffle['title_' . $lang] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="raffle-description-<?= $lang ?>">Описание билета (<?= $label ?>)</label>
                        <textarea class="form-control" id="raffle-description-<?= $lang ?>" name="description_<?= $lang ?>"
                            rows="2" maxlength="500"><?= html_escape($raffle['description_' . $lang] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="raffle-rules-<?= $lang ?>">Правила участия (<?= $label ?>)</label>
                        <textarea class="form-control" id="raffle-rules-<?= $lang ?>" name="rules_<?= $lang ?>" rows="4"
                            maxlength="4000" required><?= html_escape($raffle['rules_' . $lang] ?? '') ?></textarea>
                    </div>
                <?php endforeach; ?>
                <div class="form-group">
                    <label for="raffle-image">Картинка билета (HTTPS-ссылка или путь на сайте)</label>
                    <input class="form-control" id="raffle-image" name="image"
                        value="<?= html_escape($raffle['image'] ?? '') ?>">
                </div>
                <button type="submit" class="btn green">Сохранить розыгрыш</button>
            </form>
        <?php else : ?>
            <p>Для настройки розыгрыша примените database/patches/2026-12-07-add-box-raffle-settings.sql.</p>
        <?php endif; ?>

    </div>
</div>
