<div class="portlet light bordered">
    <div class="portlet-title"><div class="caption">Участники розыгрыша</div></div>
    <div class="portlet-body">
        <p>
            <a class="btn default" href="/<?= ADM_CONTROLLER ?>/raffle_settings">Настройки розыгрыша</a>
            <a class="btn default" href="/<?= ADM_CONTROLLER ?>/raffle_participants">Участники розыгрыша</a>
        </p>
        <section id="raffle-participants">

            <?php if ($raffle_filter_error !== '') : ?>
                <p class="alert alert-danger" role="alert"><?= html_escape($raffle_filter_error) ?></p>
            <?php endif; ?>
            <?php if ($raffle_participants_installed) : ?>
                <?php $raffleAdminUrl = '/' . ADM_CONTROLLER . '/raffle_participants'; ?>
                <form method="get" action="<?= $raffleAdminUrl ?>" class="form-inline">
                    <label>День заказа <input class="form-control" type="date" name="raffle_day" value="<?= html_escape($raffle_filters['raffle_day']) ?>"></label>
                    <label>Месяц заказа <input class="form-control" type="month" name="raffle_month" value="<?= html_escape($raffle_filters['raffle_month']) ?>"></label>
                    <label>Номер билета <input class="form-control" name="raffle_ticket" maxlength="24" value="<?= html_escape($raffle_filters['raffle_ticket']) ?>"></label>
                    <button class="btn green" type="submit">Фильтровать</button>
                    <button class="btn default" type="submit" name="export" value="txt">Скачать TXT</button>
                    <a class="btn default" href="<?= $raffleAdminUrl ?>">Сбросить</a>
                </form>
                <p>Участвуют закрытые заказы с билетом.</p>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead><tr><th>Дата заказа</th><th>Номер заказа</th><th>Номер билета</th></tr></thead>
                        <tbody>
                        <?php foreach (array_slice($raffle_participants, 0, 50) as $entry) : ?>
                            <tr>
                                <td><?= html_escape($entry->added) ?></td>
                                <td><?= html_escape($entry->order_id) ?></td>
                                <td><?= html_escape(!empty($entry->display_number) ? sprintf('%06d', $entry->display_number) : $entry->box_raffle_ticket) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$raffle_participants && $raffle_filter_error === '') : ?>
                            <tr><td colspan="3">Подходящих заказов нет.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php foreach (array($raffle_page - 1 => 'Назад', $raffle_page + 1 => 'Далее') as $targetPage => $label) : ?>
                    <?php if ($targetPage >= 1 && ($targetPage < $raffle_page || count($raffle_participants) > 50)) : ?>
                        <a class="btn default" href="<?= html_escape($raffleAdminUrl . '?' . http_build_query($raffle_filters + array('raffle_page' => $targetPage))) ?>"><?= $label ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php else : ?>
                <p>Для списка участников примените SQL-патч настроек розыгрыша.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
