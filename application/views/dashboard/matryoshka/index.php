<?php
$settings = isset($settings) && is_array($settings) ? $settings : array();
$tiers = !empty($settings['tiers']) && is_array($settings['tiers'])
	? $settings['tiers']
	: array(array('quantity' => 1, 'percent' => 10));
$selected = function ($key) use ($settings) {
	return array_fill_keys(array_map('intval', (array) ($settings[$key] ?? array())), true);
};
$includeBrandIds = $selected('include_brand_ids');
$includeCategoryIds = $selected('include_category_ids');
$excludeBrandIds = $selected('exclude_brand_ids');
$excludeCategoryIds = $selected('exclude_category_ids');
$childrenByParent = array();
foreach ($categories as $category) {
	$childrenByParent[(int) $category->parent_id][] = $category;
}
$orderedCategories = array();
$appendBranch = function ($category) use (&$appendBranch, &$orderedCategories, $childrenByParent) {
	$id = (int) $category->id;
	if (isset($orderedCategories[$id])) {
		return;
	}
	$orderedCategories[$id] = $category;
	foreach ($childrenByParent[$id] ?? array() as $child) {
		$appendBranch($child);
	}
};
foreach ($childrenByParent[0] ?? array() as $root) {
	$appendBranch($root);
}
foreach ($categories as $category) {
	$appendBranch($category);
}
$categories = array_values($orderedCategories);
$categoriesHaveChildren = array();
foreach ((array) $categories as $category) {
	$parentId = (int) ($category->parent_id ?? 0);
	if ($parentId > 0) $categoriesHaveChildren[$parentId] = true;
}
$filterGroups = array(
	'include' => array(
		'title' => 'Участвуют',
		'description' => 'Без фильтров в акции участвует весь каталог. Добавьте бренд и/или категорию, чтобы сузить выборку.',
		'filters' => array(
			'brand' => array('title' => 'Бренд', 'name' => 'include_brand_ids[]', 'items' => (array) $brands, 'selected' => $includeBrandIds),
			'category' => array('title' => 'Категория', 'name' => 'include_category_ids[]', 'items' => (array) $categories, 'selected' => $includeCategoryIds),
		),
	),
	'exclude' => array(
		'title' => 'Исключить из акции',
		'description' => 'Любое совпадение с фильтром исключения убирает товар из акции.',
		'filters' => array(
			'brand' => array('title' => 'Бренд', 'name' => 'exclude_brand_ids[]', 'items' => (array) $brands, 'selected' => $excludeBrandIds),
			'category' => array('title' => 'Категория', 'name' => 'exclude_category_ids[]', 'items' => (array) $categories, 'selected' => $excludeCategoryIds),
		),
	),
);
?>

<style>
	.matryoshka-note { margin-bottom: 20px; padding: 14px 16px; border-left: 3px solid #36a3f7; background: #f5f9fc; color: #536170; line-height: 1.55; }
	.matryoshka-section { margin: 0 0 24px; padding: 20px; border: 1px solid #e6e9ec; background: #fff; }
	.matryoshka-section h3 { margin: 0 0 8px; font-size: 17px; font-weight: 600; }
	.matryoshka-help { margin: 0 0 16px; color: #73808c; line-height: 1.5; }
	.matryoshka-filter-groups { display: grid; grid-template-columns: 1fr; gap: 16px; }
	.matryoshka-filter-group { min-width: 0; padding: 16px; border: 1px solid #e6e9ec; background: #fafbfc; }
	.matryoshka-filter-group h4 { margin: 0 0 6px; font-size: 15px; font-weight: 600; }
	.matryoshka-filter-group > p { min-height: 42px; margin: 0 0 12px; color: #73808c; line-height: 1.45; }
	.matryoshka-filter-panel { margin: 12px 0; padding: 12px; border: 1px solid #dce2e8; background: #fff; }
	.matryoshka-filter-panel[hidden], .matryoshka-filter-menu[hidden], .matryoshka-filter-menu button[hidden] { display: none !important; }
	.matryoshka-filter-panel__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 9px; }
	.matryoshka-filter-panel__head strong { font-weight: 600; }
	.matryoshka-filter-remove { padding: 2px 4px; border: 0; background: transparent; color: #73808c; }
	.matryoshka-filter-remove:hover { color: #c0392b; }
	.matryoshka-filter-search { margin-bottom: 8px; }
	.matryoshka-filter-options { max-height: 220px; overflow: auto; border: 1px solid #e6e9ec; }
	.matryoshka-filter-option { display: flex; align-items: center; gap: 8px; min-height: 34px; margin: 0; padding: 6px 9px; border-bottom: 1px solid #f0f2f4; font-weight: 400; cursor: pointer; }
	.matryoshka-filter-option:last-child { border-bottom: 0; }
	.matryoshka-filter-option:hover { background: #f7f7f7; }
	.matryoshka-filter-option input { flex: 0 0 auto; margin: 0; }
	.matryoshka-filter-option span { min-width: 0; }
	.matryoshka-filter-option small { margin-left: auto; color: #8b9299; font-size: 11px; font-weight: 400; white-space: nowrap; }
	.matryoshka-filter-option[hidden] { display: none !important; }
	.matryoshka-filter-count { margin: 8px 0 0; color: #73808c; font-size: 12px; }
	.matryoshka-filter-chips { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 8px; }
	.matryoshka-filter-chip { display: inline-flex; align-items: center; gap: 7px; max-width: 100%; padding: 5px 8px; border: 1px solid #dce2e8; background: #f5f6f7; color: #46515b; font-size: 12px; }
	.matryoshka-filter-chip span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
	.matryoshka-filter-chip button { padding: 0; border: 0; background: transparent; color: #66717b; line-height: 1; }
	.matryoshka-filter-actions { position: relative; display: inline-block; }
	.matryoshka-filter-menu { position: absolute; z-index: 20; top: calc(100% + 4px); left: 0; min-width: 160px; padding: 4px; border: 1px solid #dce2e8; background: #fff; box-shadow: 0 6px 18px rgba(0,0,0,.12); }
	.matryoshka-filter-menu button { display: block; width: 100%; padding: 8px 10px; border: 0; background: #fff; text-align: left; }
	.matryoshka-filter-menu button:hover { background: #f4f5f6; }
	.matryoshka-filter-empty { padding: 10px; color: #8b9299; }
	.matryoshka-tier-row { display: grid; grid-template-columns: minmax(180px, 1fr) minmax(180px, 1fr) 42px; gap: 12px; align-items: end; max-width: 760px; margin-bottom: 12px; }
	.matryoshka-tier-row .form-group { margin: 0; }
	.matryoshka-tier-row label { display: block; margin-bottom: 5px; }
	.matryoshka-tier-remove { height: 34px; }
	@media (max-width: 991px) { .matryoshka-filter-groups { grid-template-columns: 1fr; } .matryoshka-filter-group > p { min-height: 0; } }
	@media (max-width: 767px) { .matryoshka-section { padding: 14px; } .matryoshka-filter-group { padding: 12px; } .matryoshka-tier-row { grid-template-columns: 1fr 1fr 36px; gap: 8px; } }
</style>

<div class="page-bar">
	<ul class="page-breadcrumb">
		<li><i class="fa fa-home"></i><a href="/<?= ADM_CONTROLLER ?>/menu/"><?= lang('Home') ?></a><i class="fa fa-circle"></i></li>
		<li><span><?= html_escape($title) ?></span></li>
	</ul>
</div>

<h1 class="page-title"><?= html_escape($title) ?></h1>

<?php if (isset($_SESSION['success'])) : ?>
	<div class="alert alert-success fade in"><button type="button" class="close" data-dismiss="alert"></button><?= html_escape((string) $_SESSION['success']) ?></div>
	<?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error'])) : ?>
	<div class="alert alert-danger fade in">
		<button type="button" class="close" data-dismiss="alert"></button>
		<?php foreach ((array) $_SESSION['error'] as $error) : ?><?= html_escape((string) $error) ?><br><?php endforeach; ?>
	</div>
	<?php unset($_SESSION['error']); ?>
<?php endif; ?>

<?php if (!empty($migration_required)) : ?>
	<div class="alert alert-warning">Чтобы сохранять параметры, примените SQL-патч <code>database/patches/2026-12-09-create-matryoshka-settings.sql</code>.</div>
<?php else : ?>
	<div class="matryoshka-note">Матрёшка действует на подходящие товары без текущей скидки. Промокод или награда рулетки имеют приоритет.</div>
<?php endif; ?>

<div class="portlet light bordered">
	<div class="portlet-title"><div class="caption"><i class="fa fa-percent"></i><span class="caption-subject font-dark bold uppercase">Правила акции</span></div></div>
	<div class="portlet-body">
		<form method="post" action="/<?= ADM_CONTROLLER ?>/matryoshka/save" data-matryoshka-form>
			<section class="matryoshka-section">
				<h3>Статус</h3>
				<label><input type="checkbox" name="enabled" value="1" <?= !empty($settings['enabled']) ? 'checked' : '' ?>> Включить матрёшку</label>
				
			</section>

			<section class="matryoshka-section">
				<h3>Какие товары участвуют</h3>
				<p class="matryoshka-help">Без фильтров включения участвует весь каталог. Исключения имеют приоритет. Если фильтр бренда и фильтр категории добавлены вместе, товар должен совпасть с обоими. Несколько значений в одном фильтре работают по принципу «любое из выбранных».</p>
				<div class="matryoshka-filter-group" data-filter-group>
					<?php foreach ($filterGroups as $scope => $group) : ?>
						
							
							
							<?php foreach ($group['filters'] as $kind => $filter) :
								$panelId = $scope . '-' . $kind;
								$isActive = !empty($filter['selected']);
							?>
								<div class="matryoshka-filter-panel" data-filter-panel="<?= html_escape($panelId) ?>" <?= $isActive ? '' : 'hidden' ?>>
									<div class="matryoshka-filter-panel__head">
										<strong><?= $scope === 'exclude' ? 'Исключить: ' : '' ?><?= html_escape($filter['title']) ?></strong>
										<button type="button" class="matryoshka-filter-remove" data-remove-filter="<?= html_escape($panelId) ?>" aria-label="Удалить фильтр"><i class="fa fa-times"></i> Убрать</button>
									</div>
									<div class="matryoshka-filter-chips" data-selected-chips></div>
									<input type="search" class="form-control matryoshka-filter-search" data-filter-search placeholder="Найти <?= html_escape(mb_strtolower($filter['title'], 'UTF-8')) ?>" autocomplete="off">
									<div class="form-group">
<button type="button" class="btn default btn-sm" data-bulk="all">Выбрать все</button>
<button type="button" class="btn default btn-sm" data-bulk="clear">Снять все</button>
<?php if ($kind === 'category') : ?>
<label><input type="checkbox" data-cascade checked> Выбирать подкатегории вместе с родительской</label>
<?php endif; ?>
</div>
<div class="matryoshka-filter-options">
										<?php foreach ($filter['items'] as $item) :
										$id = (int) $item->id;
										$itemTitle = (string) $item->title;
										$checked = isset($filter['selected'][$id]);
										$isCategory = $kind === 'category';
										$step = $isCategory ? max(0, (int) ($item->step ?? 1) - 1) : 0;
										$hasChildren = $isCategory && !empty($categoriesHaveChildren[$id]);
										?>
										<label class="matryoshka-filter-option" data-filter-option <?= $isCategory ? 'data-category-id="' . $id . '" data-parent-id="' . (int) ($item->parent_id ?? 0) . '"' : '' ?> style="padding-left: <?= 9 + ($step * 17) ?>px">
											<input type="checkbox" name="<?= html_escape($filter['name']) ?>" value="<?= $id ?>" <?= $checked ? 'checked' : '' ?> <?= $isCategory ? 'data-category-checkbox' : '' ?>>
											<span><?= html_escape($itemTitle) ?></span>
											<?php if ($hasChildren) : ?><small>есть подкатегории</small><?php endif; ?>
										</label>
										<?php endforeach; ?>
										<div class="matryoshka-filter-empty" data-no-filter-results hidden>Ничего не найдено.</div>
									</div>
									<div class="matryoshka-filter-count" data-filter-count></div>
								</div>
							<?php endforeach; ?>

							<?php endforeach; ?>
<div class="matryoshka-filter-actions">
    <button type="button" class="btn default" data-toggle-filter-menu aria-expanded="false">+ Добавить фильтр</button>
    <div class="matryoshka-filter-menu" data-filter-menu hidden>
        <?php foreach ($filterGroups as $scope => $group) : ?>
            <?php foreach ($group['filters'] as $kind => $filter) : ?>
                <button type="button" data-add-filter="<?= $scope . '-' . $kind ?>"><?= $scope === 'exclude' ? 'Исключить: ' : '' ?><?= html_escape($filter['title']) ?></button>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
</div>
</div>
<p class="help-block" style="margin-top:12px">В фильтре категории можно отметить родительский пункт целиком или выбрать отдельные подкатегории. Снимите галочку над списком, чтобы выбирать категории по одной.</p>
			</section>

			<section class="matryoshka-section">
				<h3>Ступени скидки</h3>
				<p class="matryoshka-help">Укажите количество единиц товара и скидку для этого шага. Количество и процент в следующей строке должны быть выше предыдущих.</p>
				<div id="matryoshka-tiers">
					<?php foreach ($tiers as $tier) : ?>
						<div class="matryoshka-tier-row">
							<div class="form-group"><label>Количество товаров</label><input class="form-control" type="number" name="tier_quantity[]" min="1" max="999999" step="1" value="<?= (int) ($tier['quantity'] ?? 1) ?>" required></div>
							<div class="form-group"><label>Скидка, %</label><input class="form-control" type="number" name="tier_percent[]" min="0.01" max="100" step="0.01" value="<?= html_escape((string) ($tier['percent'] ?? 10)) ?>" required></div>
							<button type="button" class="btn default matryoshka-tier-remove" aria-label="Удалить ступень"><i class="fa fa-trash"></i></button>
						</div>
					<?php endforeach; ?>
				</div>
				<button type="button" class="btn blue" id="matryoshka-add-tier"><i class="fa fa-plus"></i> Добавить ступень</button>
			</section>

			<button type="submit" class="btn green" <?= !empty($migration_required) ? 'disabled' : '' ?>><i class="fa fa-check"></i> Сохранить настройки</button>
		</form>
	</div>
</div>

<script>
(function () {
	var form = document.querySelector('[data-matryoshka-form]');
	var tiers = document.getElementById('matryoshka-tiers');
	var addTierButton = document.getElementById('matryoshka-add-tier');
	if (!form || !tiers || !addTierButton) return;

	function normalizeText(value) {
		return String(value || '').toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
	}

	function findPanel(id) {
		return form.querySelector('[data-filter-panel="' + id + '"]');
	}

	function cascadeSelection(changed) {
    var panel = changed.closest('[data-filter-panel]');
    if (!panel.querySelector('[data-cascade]').checked) return;
    var rows = Array.from(panel.querySelectorAll('[data-category-id]'));
    var pending = [changed.value];
    var seen = new Set(pending);
    while (pending.length) {
        var id = pending.pop();
        rows.forEach(function (row) {
            if (row.dataset.parentId !== id || seen.has(row.dataset.categoryId)) return;
            seen.add(row.dataset.categoryId);
            pending.push(row.dataset.categoryId);
            row.querySelector('input').checked = changed.checked;
        });
    }
}

	function updatePanel(panel) {
		var checks = Array.prototype.slice.call(panel.querySelectorAll('.matryoshka-filter-option input[type="checkbox"]'));
		var chosen = checks.filter(function (checkbox) { return checkbox.checked; });
		var chips = panel.querySelector('[data-selected-chips]');
		var count = panel.querySelector('[data-filter-count]');
		chips.textContent = '';
		chosen.forEach(function (checkbox) {
			var row = checkbox.closest('[data-filter-option]');
			var chip = document.createElement('span');
			chip.className = 'matryoshka-filter-chip';
			var label = document.createElement('span');
			label.textContent = row.querySelector('span').textContent.trim();
			
			var remove = document.createElement('button');
			remove.type = 'button';
			remove.setAttribute('aria-label', 'Убрать ' + label.textContent);
			remove.dataset.removeValue = checkbox.value;
			remove.textContent = '×';
			chip.appendChild(label);
			chip.appendChild(remove);
			chips.appendChild(chip);
		});
		count.textContent = 'Выбрано: ' + chosen.length;
		
	}

	function updateFilterGroup(group) {
		var menu = group.querySelector('[data-filter-menu]');
		var toggle = group.querySelector('[data-toggle-filter-menu]');
		var available = 0;
		group.querySelectorAll('[data-add-filter]').forEach(function (button) {
			var panel = findPanel(button.dataset.addFilter);
			button.hidden = !!(panel && !panel.hidden);
			if (!button.hidden) available += 1;
		});
		toggle.hidden = available === 0;
		if (available === 0) {
			menu.hidden = true;
			toggle.setAttribute('aria-expanded', 'false');
		}
	}

	form.querySelectorAll('[data-filter-panel]').forEach(function (panel) {
		updatePanel(panel);
		updateFilterGroup(panel.closest('[data-filter-group]'));
	});

	form.addEventListener('input', function (event) {
		if (!event.target.matches('[data-filter-search]')) return;
		var panel = event.target.closest('[data-filter-panel]');
		var query = normalizeText(event.target.value);
		var visible = 0;
		panel.querySelectorAll('[data-filter-option]').forEach(function (row) {
			row.hidden = query !== '' && !normalizeText(row.textContent).includes(query);
			if (!row.hidden) visible += 1;
		});
		panel.querySelector('[data-no-filter-results]').hidden = visible > 0;
	});

	form.addEventListener('change', function (event) {
		if (!event.target.matches('.matryoshka-filter-option input[type="checkbox"]')) return;
		if (event.target.matches('[data-category-checkbox]')) cascadeSelection(event.target);
		var panel = event.target.closest('[data-filter-panel]');
		updatePanel(panel);
		updateFilterGroup(panel.closest('[data-filter-group]'));
	});

	form.addEventListener('click', function (event) {
		var bulk = event.target.closest('[data-bulk]');
        if (bulk) {
            var bulkPanel = bulk.closest('[data-filter-panel]');
            bulkPanel.querySelectorAll('[data-filter-option] input').forEach(function (input) {
                input.checked = bulk.dataset.bulk === 'all';
            });
            updatePanel(bulkPanel);
            return;
        }
        var addFilter = event.target.closest('[data-add-filter]');
		if (addFilter) {
			var group = addFilter.closest('[data-filter-group]');
			var panel = findPanel(addFilter.dataset.addFilter);
			panel.hidden = false;
			group.querySelector('[data-filter-menu]').hidden = true;
			group.querySelector('[data-toggle-filter-menu]').setAttribute('aria-expanded', 'false');
			updateFilterGroup(group);
			panel.querySelector('[data-filter-search]').focus();
			return;
		}

		var toggleMenu = event.target.closest('[data-toggle-filter-menu]');
		if (toggleMenu) {
			var group = toggleMenu.closest('[data-filter-group]');
			var menu = group.querySelector('[data-filter-menu]');
			menu.hidden = !menu.hidden;
			toggleMenu.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
			return;
		}

		var removeFilter = event.target.closest('[data-remove-filter]');
		if (removeFilter) {
			var panel = findPanel(removeFilter.dataset.removeFilter);
			panel.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) { checkbox.checked = false; });
			panel.querySelector('[data-filter-search]').value = '';
			panel.querySelectorAll('[data-filter-option]').forEach(function (row) { row.hidden = false; });
			panel.querySelector('[data-no-filter-results]').hidden = true;
			panel.hidden = true;
			updatePanel(panel);
			updateFilterGroup(panel.closest('[data-filter-group]'));
			return;
		}

		var removeValue = event.target.closest('[data-remove-value]');
		if (removeValue) {
			var panel = removeValue.closest('[data-filter-panel]');
			var input = Array.prototype.slice.call(panel.querySelectorAll('input[type="checkbox"]')).find(function (checkbox) { return checkbox.value === removeValue.dataset.removeValue; });
			if (input) input.checked = false;
			updatePanel(panel);
			return;
		}

		if (!event.target.closest('.matryoshka-filter-actions')) {
			form.querySelectorAll('[data-filter-menu]').forEach(function (menu) {
				menu.hidden = true;
				menu.closest('[data-filter-group]').querySelector('[data-toggle-filter-menu]').setAttribute('aria-expanded', 'false');
			});
		}
	});

	function updateRemoveButtons() {
		var buttons = tiers.querySelectorAll('.matryoshka-tier-remove');
		Array.prototype.forEach.call(buttons, function (button) { button.disabled = buttons.length <= 1; });
	}
	function makeTierRow() {
		var row = document.createElement('div');
		row.className = 'matryoshka-tier-row';
		row.innerHTML = '<div class="form-group"><label>Количество товаров</label><input class="form-control" type="number" name="tier_quantity[]" min="1" max="999999" step="1" required></div>'
			+ '<div class="form-group"><label>Скидка, %</label><input class="form-control" type="number" name="tier_percent[]" min="0.01" max="100" step="0.01" required></div>'
			+ '<button type="button" class="btn default matryoshka-tier-remove" aria-label="Удалить ступень"><i class="fa fa-trash"></i></button>';
		return row;
	}
	addTierButton.addEventListener('click', function () {
		if (tiers.querySelectorAll('.matryoshka-tier-row').length >= 30) return;
		tiers.appendChild(makeTierRow());
		updateRemoveButtons();
	});
	tiers.addEventListener('click', function (event) {
		var button = event.target.closest('.matryoshka-tier-remove');
		if (button && tiers.querySelectorAll('.matryoshka-tier-row').length > 1) {
			button.closest('.matryoshka-tier-row').remove();
			updateRemoveButtons();
		}
	});
	updateRemoveButtons();
}());
</script>



