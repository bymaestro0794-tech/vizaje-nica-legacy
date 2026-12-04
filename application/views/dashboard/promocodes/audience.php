<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<tr>
    <td>Доступ к промокоду</td>
    <td>
        <?php if (!empty($promo_audience_supported)) : ?>
            <label class="checkbox-inline">
                <input type="checkbox" name="requires_login" value="1" <?= !empty($audience_promo->requires_login) ? 'checked' : '' ?>>
                Только для авторизованных
            </label>
            <label class="checkbox-inline">
                <input type="checkbox" name="first_order_only" value="1" <?= !empty($audience_promo->first_order_only) ? 'checked' : '' ?>>
                Только на первый заказ
            </label>
            <p class="help-block">Для первого заказа и лимита на пользователя требуется вход. Публичный код доступен гостям, когда обе галочки сняты и лимит на пользователя пуст.</p>
        <?php else : ?>
            <p class="help-block">Чтобы настроить доступ для гостей, примените миграцию промокодов.</p>
        <?php endif; ?>
    </td>
</tr>
<tr>
    <td>Креатор</td>
    <td>
        <?php if (!empty($promo_creator_supported)) :
            $assignedId = (int) ($audience_promo->creator_client_id ?? 0);
            $activeIds = array_map('intval', array_column($promo_creators, 'id'));
            ?>
            <select name="creator_client_id" class="form-control">
                <option value="">Без привязки</option>
                <?php if ($assignedId && !in_array($assignedId, $activeIds, true)) : ?>
                    <option value="<?= $assignedId ?>" selected>Креатор #<?= $assignedId ?> недоступен</option>
                <?php endif; ?>
                <?php foreach ($promo_creators as $creator) : ?>
                    <option value="<?= (int) $creator['id'] ?>" <?= (int) $creator['id'] === $assignedId ? 'selected' : '' ?>>
                        #<?= (int) $creator['id'] ?> · <?= html_escape(trim($creator['name'] . ' ' . ($creator['surname'] ?? ''))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="help-block">Комиссия за заказ с этим промокодом относится к выбранному креатору.</p>
        <?php else : ?>
            <p class="help-block">Для привязки креатора примените миграцию промокодов креаторов.</p>
        <?php endif; ?>
    </td>
</tr>
<?php if (!empty($audience_promo->id)) : ?>
    <tr>
        <td>Использовано</td>
        <td><?= (int) $promo_used_count ?>
            / <?= $audience_promo->usage_limit === null ? '∞' : (int) $audience_promo->usage_limit ?></td>
    </tr>
<?php endif; ?>
