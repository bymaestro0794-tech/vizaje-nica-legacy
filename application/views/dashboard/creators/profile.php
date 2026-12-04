<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<h1 class="page-title">Профиль креатора</h1>
<?php if ($profile_error !== '') : ?><p class="alert alert-danger" role="alert"><?= html_escape($profile_error) ?></p><?php endif; ?>
<p><a href="/<?= ADM_CONTROLLER ?>/creators">Все креаторы</a> · <a href="#creator-collections">Подборки</a></p>
<section class="portlet light">
    <h2>Публичный профиль</h2>
    <form method="post" action="<?= html_escape($profile_path) ?>">
        <input type="hidden" name="csrf" value="<?= html_escape($profile_csrf) ?>">
        <input type="hidden" name="section" value="profile">
        <label class="form-group" style="display:block">Имя
            <input class="form-control" name="display_name" maxlength="100" required value="<?= html_escape($profile['display_name'] ?? $creator->name) ?>">
        </label>
        <label class="form-group" style="display:block">Адрес после /creators/
            <input class="form-control" name="slug" maxlength="80" required pattern="[a-z0-9]+(-[a-z0-9]+)*"
                value="<?= html_escape($profile['slug'] ?? ('creator-' . (int) $creator->id)) ?>" <?= !empty($profile['referral_link_id']) ? 'readonly' : '' ?>>
        </label>
        <label class="form-group" style="display:block">Описание
            <textarea class="form-control" name="description" maxlength="500"><?= html_escape($profile['description'] ?? '') ?></textarea>
        </label>
        <?php foreach (array('photo_url' => 'Ссылка на фото', 'instagram_url' => 'Ссылка на Instagram') as $field => $label) : ?>
            <label class="form-group" style="display:block"><?= $label ?>
                <input class="form-control" name="<?= $field ?>" type="url" maxlength="2048" value="<?= html_escape($profile[$field] ?? '') ?>">
            </label>
        <?php endforeach; ?>
        <label><input type="checkbox" name="published" value="1" <?= !empty($profile['published']) ? 'checked' : '' ?>> Публичный профиль доступен покупателям</label>
        <div><button class="btn blue">Сохранить профиль</button></div>
    </form>
    <?php if ($profile) : ?>
        <details style="margin-top:16px">
            <summary>Мобильный предпросмотр сохранённых данных</summary>
            <iframe title="Предпросмотр профиля" loading="lazy" src="/<?= ADM_CONTROLLER ?>/creators/preview/<?= (int) $creator->id ?>"
                style="width:390px;max-width:100%;height:680px;border:1px solid #ddd"></iframe>
        </details>
    <?php endif; ?>
    <?php if (!empty($profile['published'])) :
        $shareUrl = rtrim((string) $this->config->item('base_url'), '/') . '/creators/' . $profile['slug']; ?>
        <label class="form-group" style="display:block">Ссылка для шапки Instagram
            <input class="form-control" type="url" readonly value="<?= html_escape($shareUrl) ?>" id="creator-public-link">
        </label>
        <button type="button" class="btn btn-default" data-copy-creator-link>Скопировать ссылку</button>
    <?php endif; ?>
</section>
<section class="portlet light" id="creator-collections">
    <h2>Подборки</h2>
    <?php if (!$profile) : ?><p>Сначала сохраните профиль.</p><?php else : ?>
        <?php foreach (array_merge(array(array()), $collections) as $collection) : ?>
            <details style="margin:12px 0">
                <summary><?= !$collection ? 'Новая подборка' : html_escape($collection['title']) . (empty($collection['published']) ? ' · скрыта' : (empty($collection['pinned']) ? ' · опубликована' : ' · закреплена')) ?></summary>
                <?php if ($collection) : ?>
                    <p>Открытия: <?= (int) $collection['open_count'] ?> · Переходы к товарам: <?= (int) $collection['product_click_count'] ?></p>
                <?php endif; ?>
                <form method="post" action="<?= html_escape($profile_path) ?>#creator-collections" data-creator-collection>
                    <input type="hidden" name="csrf" value="<?= html_escape($profile_csrf) ?>">
                    <input type="hidden" name="section" value="collection">
                    <input type="hidden" name="collection_id" value="<?= (int) ($collection['id'] ?? 0) ?>">
                    <label class="form-group" style="display:block">Название
                        <input class="form-control" name="title" maxlength="160" required value="<?= html_escape($collection['title'] ?? '') ?>">
                    </label>
                    <?php foreach (array('cover_url' => 'Ссылка на обложку', 'video_url' => 'Ссылка на ролик') as $field => $label) : ?>
                        <label class="form-group" style="display:block"><?= $label ?>
                            <input class="form-control" name="<?= $field ?>" type="url" maxlength="2048" value="<?= html_escape($collection[$field] ?? '') ?>">
                        </label>
                    <?php endforeach; ?>
                    <label class="form-group" style="display:block">Найти товар по названию, ID или артикулу
                        <input type="search" class="form-control" data-creator-product-search
                            data-url="/<?= ADM_CONTROLLER ?>/creators/products/<?= (int) $creator->id ?>">
                    </label>
                    <div data-creator-product-results aria-live="polite"></div>
                    <label class="form-group" style="display:block">ID товаров через запятую, в порядке показа
                        <input class="form-control" name="product_ids" maxlength="400" required
                            value="<?= html_escape(implode(', ', json_decode($collection['product_ids'] ?? '[]', true) ?: array())) ?>">
                    </label>
                    <label><input type="checkbox" name="published" value="1" <?= !empty($collection['published']) ? 'checked' : '' ?>> Опубликовать</label>
                    <label><input type="checkbox" name="pinned" value="1" <?= !empty($collection['pinned']) ? 'checked' : '' ?>> Закрепить сверху</label>
                    <div><button class="btn blue">Сохранить подборку</button></div>
                </form>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<script>
document.querySelector('[data-copy-creator-link]')?.addEventListener('click', async event => {
    const field = document.querySelector('#creator-public-link');
    field.select();
    try {
        await navigator.clipboard.writeText(field.value);
        event.target.textContent = 'Скопировано';
    } catch (_) {
        field.focus();
    }
});
document.querySelectorAll('[data-creator-collection]').forEach(form => {
    const search = form.querySelector('[data-creator-product-search]');
    const results = form.querySelector('[data-creator-product-results]');
    const selected = form.elements.product_ids;
    let timer;
    search.addEventListener('input', () => {
        clearTimeout(timer);
        const query = search.value.trim();
        results.replaceChildren();
        if (query.length < 2) return;
        timer = setTimeout(async () => {
            try {
                const response = await fetch(search.dataset.url + '?q=' + encodeURIComponent(query));
                if (!response.ok) throw new Error('search failed');
                const products = await response.json();
                if (search.value.trim() !== query) return;
                if (!products.length) results.textContent = 'Товары не найдены.';
                products.forEach(product => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'btn btn-sm btn-default';
                    button.textContent = '+ ' + product.title + ' · ' + (product.SKU || product.id);
                    button.addEventListener('click', () => {
                        const ids = selected.value.split(/[\s,]+/).filter(Boolean);
                        const id = String(product.id);
                        if (!ids.includes(id)) selected.value = ids.concat(id).join(', ');
                        button.disabled = true;
                    });
                    results.append(button);
                });
            } catch (_) {
                if (search.value.trim() === query) results.textContent = 'Поиск временно недоступен.';
            }
        }, 250);
    });
});
</script>
