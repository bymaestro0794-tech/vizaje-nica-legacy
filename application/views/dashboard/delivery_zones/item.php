<?php defined('BASEPATH') or exit; ?>
<h3>Заказ №<?= html_escape($order->order_id) ?></h3>
<p><?= html_escape($order->address) ?></p>
<p>Источник: <?= html_escape($zone->source ?? 'не определён') ?> · Границы: <?= html_escape($zone->boundary_version ?? '—') ?></p>
<?php if (!empty($zone->needs_review)): ?><p class="text-warning">Требуется проверка</p><?php endif ?>
<form method="post">
    <input type="hidden" name="token" value="<?= html_escape($token) ?>">
    <button class="btn default" name="classify" value="1">Проверить автоматически</button>
</form>
<form method="post">
    <input type="hidden" name="token" value="<?= html_escape($token) ?>">
    <input type="hidden" name="hash" value="<?= html_escape($hash) ?>">
    <label>Сектор
        <select class="form-control" name="sector">
            <option value="">Район не определён</option>
            <?php foreach ($sectors as $s): ?>
                <option value="<?= html_escape($s->code) ?>" <?= ($zone->sector ?? '')===$s->code?'selected':'' ?>>
                    <?= html_escape($s->name_ru.' / '.$s->name_ro) ?>
                </option>
            <?php endforeach ?>
        </select>
    </label>
    <label>Микрорайон
        <select class="form-control" name="neighborhood">
            <option value="0">Не определён</option>
            <?php foreach ($neighborhoods as $n): ?>
                <option value="<?= (int)$n->id ?>" <?= (int)($zone->neighborhood_id ?? 0)===(int)$n->id?'selected':'' ?>>
                    <?= html_escape($n->name_ru.' / '.$n->name_ro.' · '.$n->sector) ?>
                </option>
            <?php endforeach ?>
        </select>
    </label>
    <button class="btn btn-info">Сохранить вручную</button>
    <a href="/cp/delivery_zones">К списку</a>
</form>
