<?php
defined('BASEPATH') or exit;
$esc=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');};
$status=$state->status ?? 'LOCAL';
$current=$state->courier ?? null;
$names=array_column($couriers,'name','id');
?>
<div class="portlet light bordered">
    <a href="/cp/delivery_zones">Зоны доставки</a>
    <h3>Доставка · <a href="/cp/orders/item/<?= (int)$order->id ?>">Заказ №<?= $esc($order->order_id) ?></a></h3>
    <p><strong><?= $esc($district) ?></strong> · <?= $esc($order->address) ?></p>
    <?php if ($sectors): ?>
        <form method="post" action="/cp/dispatch/item/<?= (int)$order->id ?>">
            <input type="hidden" name="token" value="<?= $esc($token) ?>">
            <input type="hidden" name="zone_hash" value="<?= $esc($zoneHash) ?>">
            <label>Район Кишинёва
                <select class="form-control" name="sector">
                    <option value="">Район не указан</option>
                    <?php foreach ($sectors as $sector): ?>
                        <option value="<?= $esc($sector->code) ?>" <?= $sector->code === $selectedSector ? 'selected' : '' ?>><?= $esc($sector->name_ru) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <button type="submit" class="btn default" name="kind" value="zone.save">Сохранить район</button>
        </form>
    <?php endif ?>
    <p>Статус доставки <b><?= $esc($status) ?></b> · Версия <?= (int)($state->seq ?? 0) ?></p>
    <p>Курьер <b><?= $esc($current ? ($names[$current] ?? $current) : (in_array($status,['LOCAL','PENDING','CANCELED'])?'Не назначен':'Нет свежих данных')) ?></b></p>
    <?php foreach ($alerts as $message): ?><div class="alert alert-warning"><?= $esc($message) ?></div><?php endforeach ?>
    <?php if ($snapshot): ?>
        <p><?= $esc($snapshot['recipientName'].' · '.$snapshot['recipientPhone']) ?></p>
        <?php if ($snapshot['deliveryNotes']!==null): ?><p><?= $esc($snapshot['deliveryNotes']) ?></p><?php endif ?>
        <p>К получению <strong><?= number_format($snapshot['amountToCollectMinor']/100,2,'.',' ') ?> MDL</strong> · <?= $esc($snapshot['paymentMethod']) ?></p>
        <ul><?php foreach ($snapshot['items'] as $line): ?>
            <li><?= $esc($line['name'].' '.($line['variant'] ?? '')) ?> × <?= $esc($line['quantity']) ?></li>
        <?php endforeach ?></ul>
        <?php if (($last->state ?? '')!=='queued' && in_array($status,['LOCAL','PENDING','ASSIGNED','ACCEPTED'],true)):
            $hash=Dispatch_model::fingerprint($snapshot);
            $assign=$fresh && ($state->snapshot_hash ?? '')===$hash && in_array($status,['PENDING','ASSIGNED'],true);
        ?>
        <form method="post" action="/cp/dispatch/item/<?= (int)$order->id ?>">
            <input type="hidden" name="token" value="<?= $esc($token) ?>">
            <input type="hidden" name="seq" value="<?= (int)($state->seq ?? 0) ?>">
            <input type="hidden" name="hash" value="<?= $esc($hash) ?>">
            <?php if ($status==='LOCAL'): ?>
                <p>Проверьте, что адрес и точка выдачи подходят для собственной доставки. Заказы FAN Courier сюда не передавайте.</p>
                <button class="btn green" name="kind" value="order.created">Передать заказ в Delivery</button>
            <?php elseif ($fresh): ?>
                <button class="btn default" formnovalidate name="kind" value="order.updated">Обновить заказ в Delivery</button>
                <?php if ($assign): ?>
                    <hr>
                    <label>Курьер
                        <select class="form-control" required name="courier">
                            <option value="">Выберите курьера</option>
                            <?php foreach ($couriers as $c): ?>
                                <option value="<?= $esc($c['id']) ?>" <?= $c['available']===true && $c['id']!==$current?'':'disabled' ?>>
                                    <?= $esc($c['name']) ?><?= $c['available']?'':' · недоступен' ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </label>
                    <?php if ($status==='ASSIGNED'): ?>
                        <label>Причина переназначения<input class="form-control" name="reason" maxlength="500" required pattern=".*\S.*"></label>
                    <?php endif ?>
                    <button class="btn green" name="kind" value="dispatch.assign"><?= $status==='ASSIGNED'?'Переназначить':'Назначить' ?></button>
                <?php elseif (($state->snapshot_hash ?? '')!==$hash): ?>
                    <p>Перед назначением обновите данные заказа в Delivery.</p>
                <?php endif ?>
            <?php endif ?>
        </form>
        <?php endif ?>
    <?php endif ?>
    <hr><a href="/cp/dispatch/item/<?= (int)$order->id ?>">Обновить состояние и список курьеров</a>
</div>
