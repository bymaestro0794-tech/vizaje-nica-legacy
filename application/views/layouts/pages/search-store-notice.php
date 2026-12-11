<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
$supportUrl = !empty($telegram_support['enabled']) ? ($telegram_support['url'] ?? '') : '';
if ($supportUrl === '') {
    $supportUrl = '/' . $lclang . '/' . ($menu['all'][11]->uri ?? ($ro ? 'contacte' : 'kontakty'));
}
$mapUrl = static function (array $location) {
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($location['name'] . ', ' . $location['address']);
};
?>
<?php foreach ($notices as $notice): ?>
    <section class="offline-search-brand" aria-label="<?= html_escape($notice['brand']) ?>">
        <div class="offline-search-brand__card">
            <p class="offline-search-brand__label"><?= $ro ? 'Brand în magazinele noastre' : 'Бренд в наших магазинах' ?></p>
            <h2><?= html_escape($notice['brand']) ?></h2>
            <p class="offline-search-brand__status"><?= $ro ? 'Momentan indisponibil pentru comenzi online' : 'Пока недоступен для заказа онлайн' ?></p>
            <p class="offline-search-brand__description"><?= $ro
                ? 'Brandul este disponibil în magazinele noastre fizice. Întreabă un consultant despre disponibilitatea produsului.'
                : 'Бренд представлен в наших физических магазинах. Уточнить наличие конкретного товара можно у консультанта.' ?></p>
            <ul class="offline-search-brand__stores">
                <?php foreach ($notice['locations'] as $location): ?>
                    <li>
                        <img width="18" height="20" src="/app/img/icons/search-store-location.svg" alt="">
                        <a href="<?= html_escape($mapUrl($location)) ?>" target="_blank" rel="noopener noreferrer">
                            <?= html_escape($location['name']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="offline-search-brand__actions">
                <a href="<?= html_escape($mapUrl($notice['locations'][0])) ?>" target="_blank" rel="noopener noreferrer">
                    <?= $ro ? 'Vezi pe hartă' : 'Посмотреть на карте' ?>
                </a>
                <a href="<?= html_escape($supportUrl) ?>"><?= $ro ? 'Contactează serviciul de asistență' : 'Связаться с поддержкой' ?></a>
            </div>
        </div>
        <p class="offline-search-brand__footnote"><?= $ro
            ? 'Sortimentul și disponibilitatea pot varia în funcție de magazin.'
            : 'Ассортимент и наличие в магазине могут отличаться.' ?></p>
    </section>
<?php endforeach; ?>
