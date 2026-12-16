<?php if (in_array($admin_role ?? '', ['admin','operator'], true)): ?>
    <p><a class="btn btn-info" href="/cp/delivery_zones">Зоны доставки</a></p>
<?php endif ?>
<!-- BEGIN PAGE HEADER-->
<!-- BEGIN PAGE BAR -->
<div class="page-bar">
    <ul class="page-breadcrumb">
        <li>
            <i class="fa fa-home"></i>
            <a href="<?= ($admin_role ?? 'admin') === 'operator' ? '/cp/orders/' : '/' . ADM_CONTROLLER . '/menu/' ?>">Home</a>
            <i class="fa fa-circle"></i>
        </li>
        <li>
            <span><?= $title ?></span>
        </li>
    </ul>
</div>
<!-- END PAGE BAR -->
<!-- END PAGE HEADER-->

<!-- BEGIN PAGE TITLE-->
<h1 class="page-title"><?= $title ?></h1>
<!-- END PAGE TITLE-->

<?php // Отображаем сообщения пользователю ?>
<?php if (isset($_SESSION['success'])) : ?>
    <div class="alert alert-block alert-success fade in">
        <button type="button" class="close" data-dismiss="alert"></button>
        <?= $_SESSION['success']; ?>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>
<?php if (isset($_SESSION['error'])) : ?>
    <div class="alert alert-block alert-danger fade in">
        <button type="button" class="close" data-dismiss="alert"></button>
        <?php foreach ($_SESSION['error'] as $error) : ?>
            <?= $error ?>
            <br/>
        <?php endforeach; ?>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<?php if (($admin_role ?? 'admin') === 'operator'): ?>
    <?php
    $orderFilterParams = array();
    if (!empty($_GET['query'])) $orderFilterParams['query'] = (string) $_GET['query'];
    if (isset($_GET['isb2b']) && in_array((string) $_GET['isb2b'], array('1', '2'), true)) {
        $orderFilterParams['isb2b'] = (string) $_GET['isb2b'];
    }
    $myOrdersUrl = '/cp/orders/?' . http_build_query(array_merge($orderFilterParams, array('view' => 'my')));
    $allOrdersUrl = '/cp/orders/?' . http_build_query(array_merge($orderFilterParams, array('view' => 'all')));
    ?>
    <div class="row">
        <div class="col-md-12" style="margin-bottom:15px;">
            <div class="btn-group" role="group" aria-label="Фильтр заказов">
                <a class="btn <?= ($orders_view ?? 'my') === 'my' ? 'btn-primary' : 'btn-default' ?>" href="<?= html_escape($myOrdersUrl) ?>">Мои заказы</a>
                <a class="btn <?= ($orders_view ?? 'my') === 'all' ? 'btn-primary' : 'btn-default' ?>" href="<?= html_escape($allOrdersUrl) ?>">Все заказы</a>
            </div>
            <?php if (($orders_view ?? 'my') === 'my'): ?>
                <span class="text-muted" style="margin-left:10px;">Мои заказы и новые, ещё не назначенные операторам</span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>


    <div class="row">
        <div class="portlet light">
            <div class="portlet-body">
                <!--<div class="col-md-12">-->
                <!--    <form action="/cp/orders/" method="get" enctype="text/plain">-->
                <!--        <div class="margin-bottom-5" style="text-align: right;">-->
                <!--            <?=lang('Search')?>-->
                <!--            <input type="text" style="width: 240px; padding-top: 1px; display: inline-block;"-->
                <!--                   class="form-control form-filter input-sm" name="query" value="">-->
                <!--            <button class="btn btn-sm btn-success filter-submit margin-bottom">-->
                <!--                <i class="fa fa-search"></i> <?=lang('Search')?>-->
                <!--            </button>-->
                <!--            <a href="/cp/orders/" class="btn btn-sm btn-default filter-cancel">-->
                <!--                <i class="fa fa-times"></i><?=lang('Search')?> </a>-->
                <!--        </div>-->
                <!--    </form>-->
                <!--</div>-->
                <div class="col-md-12">
                    <form action="/cp/orders/" method="get" enctype="text/plain">
                        <div class="margin-bottom-5" style="text-align: left;">
                            <div>
                                <?= lang('Search') ?>
                                <input type="text" style="width: 240px; padding-top: 1px; display: inline-block;" class="form-control form-filter input-sm" value="<?= html_escape((string) ($_GET['query'] ?? '')) ?>" name="query">
                                <?php if (($admin_role ?? 'admin') === 'operator'): ?>
                                    <input type="hidden" name="view" value="<?= ($orders_view ?? 'my') === 'all' ? 'all' : 'my' ?>">
                                <?php endif; ?>
    
                                <button class="btn btn-sm btn-success filter-submit margin-bottom">
                                    <i class="fa fa-search"></i> <?= lang('Search') ?>
                                </button>
                                <a href="/cp/orders/" class="btn btn-sm btn-default filter-cancel">
                                    <i class="fa fa-times"></i><?= lang('Search') ?> </a>
                            </div>
                            <div class="col-md-6" style="display:flex;align-items: center;margin: 20px 0; padding:0;width: 100%;max-width: 482px;">
                                <div style="flex:1;">
                                    <label class="control-label">Тип заказа</label>
                                </div>
                                <div style="flex:4;">
                                    <select name="isb2b" class="form-control select2" data-live-search="true" tabindex="-98">
                                        <option value="0" <?= empty($_GET['isb2b']) || $_GET['isb2b'] == 0 ? 'selected' : '' ?>>Тип заказа</option>
                                        <option value="1" <?= isset($_GET['isb2b']) ? ($_GET['isb2b'] == 1 ? 'selected' : '') : '' ?>>Оптовый заказ</option>
                                        <option value="2" <?= isset($_GET['isb2b']) ? ($_GET['isb2b'] == 2 ? 'selected' : '') : '' ?>>Не оптовый заказ</option>
    
                                    </select>
                                </div>
                            </div>
                            <?php if (($admin_role ?? 'admin') === 'accountant'): ?>
                                <div class="row" style="margin: 12px 0 18px; max-width: 560px;">
                                    <div class="col-sm-4">
                                        <label class="control-label" for="orders-filter-day">День месяца</label>
                                        <select id="orders-filter-day" name="day" class="form-control">
                                            <option value="">Любой день</option>
                                            <?php for ($dayOption = 1; $dayOption <= 31; $dayOption++): ?>
                                                <option value="<?= $dayOption ?>" <?= (int) ($orders_filter_day ?? 0) === $dayOption ? 'selected' : '' ?>><?= $dayOption ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="control-label" for="orders-filter-month">Месяц</label>
                                        <select id="orders-filter-month" name="month" class="form-control">
                                            <option value="">Любой месяц</option>
                                            <?php for ($monthOption = 1; $monthOption <= 12; $monthOption++): ?>
                                                <option value="<?= $monthOption ?>" <?= (int) ($orders_filter_month ?? 0) === $monthOption ? 'selected' : '' ?>><?= str_pad((string) $monthOption, 2, '0', STR_PAD_LEFT) ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                            <?php endif; ?>
    
                        </div>
                    </form>
                </div>
                <?php if (!empty($objects)) : ?>
                <form action="<?= $o_path; ?>" method="post">
                    <div class="table-scrollable">
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                            <tr>
                                <th width="120"> <?=lang('Date of creation')?></th>
                                <th width="120"><?= ($admin_role ?? 'admin') === 'accountant' ? 'Сумма заказа' : lang('Id order') ?></th>
                                <th width="70"> Канал</th>
                                <th width="80"> <?=lang('Payment')?></th>
                                <th width="60"> <?=lang('Client')?></th>
                                <th width="60"> <?=lang('Number')?></th>
                                <th width="80"> <?=lang('Status')?></th>
                                <th width="150">Оператор</th>
                                <th width="120"> <?=lang('Action')?></th>
                            </tr>
                            </thead>
                            <tbody>
                            <? $statuses = [
	                            'new' => '<span class="label label-sm label-info">'.lang('new').' </span>',
	                            'progress' => '<span class="label label-sm label-warning"> '.lang('progress').' </span>',
	                            'courier' => '<span class="label label-sm order-status-label order-status-label--courier"> '.lang('courier').' </span>',
                                'delivered' => '<span class="label label-sm order-status-label order-status-label--delivered"> '.lang('delivered').' </span>',
	                            'finished' => '<span class="label label-sm label-default"> '.lang('finished').' </span>',
                                'canceled' => '<span class="label label-sm label-danger"> '.lang('canceled').' </span>']
	                             ?>
                            <? $pay = [
                                '0' => '<span class="label label-sm label-danger"> '.lang('pay1'). '</span>',
                                '1' => '<span class="label label-sm label-warning"> '.lang('pay1').'</span>',
                                '2' => '<span class="label label-sm label-info"> '.lang('pay2').'</span>',
                                '3' => '<span class="label label-sm label-warning"> '.lang('pay3').'</span>'
                            ]
                            ?>
                            <?php foreach ($objects as $item): ?>
                                <?php
                                $statusKey = strtolower(trim((string) ($item->status ?? '')));
                                if ($statusKey === '') {
                                    $statusKey = 'new';
                                }
                                ?>
                                <tr style="height: 51px;">
                                    <td class="align-middle">
                                        <span><?=date('d.m.Y H:i:s', strtotime($item->added))?></span>
                                    </td>
                                    <td class="align-middle">
                                        <?php if (($admin_role ?? 'admin') === 'accountant'): ?>
                                            <strong><?= number_format(
                                                (float) $item->total
                                                + (float) ($item->delivery_price ?? 0)
                                                - (float) ($item->bonus_minus ?? 0),
                                                2,
                                                '.',
                                                ' '
                                            ) ?> MDL</strong>
                                        <?php else: ?>
                                            <span><?= html_escape((string) $item->order_id) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle">
                                        <?php
                                        $orderSource =
                                            isset($item->order_source)
                                                ? $item->order_source
                                                : 'unknown';

                                        if ($orderSource === 'app') {
                                            echo '<span class="label label-sm label-info">APP</span>';
                                        } elseif ($orderSource === 'web') {
                                            echo '<span class="label label-sm label-success">WEB</span>';
                                        } else {
                                            echo '<span class="label label-sm label-default">—</span>';
                                        }
                                        ?>
                                    </td>
                                    <td class="align-middle"><?php if ($item->payment == 2 && $item->pay_success == 0){?><span class="label label-sm label-danger"> <?=lang('Payment error')?> </span><?php } else {?><?=$pay[$item->payment]?> <?php } ?></td>
                                    <td class="align-middle"><?=$item->name?> <?=$item->surname?></td>
                                    <td class="align-middle"><?=$item->phone?></td>
                                    <td class="align-middle"><?= isset($statuses[$statusKey])
                                            ? $statuses[$statusKey]
                                            : '<span class="label label-sm label-default">' . html_escape($statusKey) . '</span>' ?></td>
                                    <td class="align-middle">
                                        <?php if (!empty($item->operator_login)): ?>
                                            <span class="label label-sm label-info"><?= html_escape($item->operator_login) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Не назначен</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="align-middle">
                                        <a href="<?= $e_path . $item->id . '/' ?>"
                                           class="btn btn-xs default btn-editable green-stripe">
                                            <i class="fa fa-search"></i> <?=lang('Edit')?>
                                        </a>
                                        <!-- <a href="<?= $del_path . $item->id . '/' ?>"
                                           class="btn btn-xs default btn-editable red-stripe mine_delete_row">
                                            <i class="glyphicon glyphicon-remove-circle"></i> <?=lang('Delete')?>
                                        </a> -->
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
<script>
    $('select[name="isb2b"]').on('change', function(e) {
        let value = $(e.target).val();
        let query = $('input[name="query"]').val();
        let params = new URLSearchParams();
        if (value && value !== '0') params.set('isb2b', value);
        if (query) params.set('query', query);
        let view = $('input[name="view"]').val();
        if (view) params.set('view', view);
        let day = $('select[name="day"]').val();
        let month = $('select[name="month"]').val();
        if (day) params.set('day', day);
        if (month) params.set('month', month);
        window.location.href = '/cp/orders/?' + params.toString();

    })
</script>
