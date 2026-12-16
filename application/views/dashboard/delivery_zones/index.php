<?php defined('BASEPATH') or exit; ?>
<div class="well">
    <?php foreach ($stats as $stat): ?>
        <span class="label label-default"><?= html_escape(($stat->sector ?: 'Район не определён').' · '.($stat->source ?: 'без классификации')) ?> · <?= (int)$stat->total ?></span>
    <?php endforeach ?>
</div>
<form method="get" class="form-inline">
    <label>Сектор
        <select name="sector" class="form-control">
            <option value="">Все</option>
            <option value="unknown" <?= $sector==='unknown'?'selected':'' ?>>Район не определён</option>
            <?php foreach ($sectors as $s): ?>
                <option value="<?= html_escape($s->code) ?>" <?= $sector===$s->code?'selected':'' ?>><?= html_escape($s->name_ru) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <label>Микрорайон
        <select name="neighborhood" class="form-control">
            <option value="0">Все</option>
            <?php foreach ($neighborhoods as $n): ?>
                <option value="<?= (int)$n->id ?>" <?= $neighborhood===(int)$n->id?'selected':'' ?>>
                    <?= html_escape($n->name_ru.' · '.$n->sector) ?>
                </option>
            <?php endforeach ?>
        </select>
    </label>
    <button class="btn btn-info">Показать</button>
    <label><input type="checkbox" name="review" value="1" <?= $review?'checked':'' ?>> Требуют проверки</label>
</form>
<table class="table table-bordered">
    <thead><tr><th>Заказ</th><th>Адрес</th><th>Сектор</th><th>Микрорайон</th><th>Источник</th></tr></thead>
    <tbody>
    <?php $names = []; foreach ($neighborhoods as $n) $names[$n->id] = $n->name_ru; ?>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td><a href="/cp/delivery_zones/item/<?= (int)$o->id ?>"><?= html_escape($o->order_id) ?></a></td>
            <td><?= html_escape($o->address) ?></td>
            <td><?= html_escape($o->sector ?: 'Район не определён') ?> <?= !empty($o->needs_review)?' · проверить':'' ?></td>
            <td><?= html_escape($names[$o->neighborhood_id] ?? '—') ?></td>
            <td><?= html_escape($o->source ?? '—') ?></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
<?php $query = ['sector'=>$sector, 'neighborhood'=>$neighborhood, 'review'=>$review?'1':'']; ?>
<?php if ($offset > 0): ?>
    <a href="?<?= html_escape(http_build_query($query + ['offset'=>max(0,$offset-200)])) ?>">Назад</a>
<?php endif ?>
<?php if (count($orders) === 200): ?>
    <a href="?<?= html_escape(http_build_query($query + ['offset'=>$offset+200])) ?>">Дальше</a>
<?php endif ?>
