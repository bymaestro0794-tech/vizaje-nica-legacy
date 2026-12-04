<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<main class="creator-storefront" data-creator-activity-url="/creators/<?= html_escape($public_creator['slug']) ?>/activity"
    data-creator-activity-token="<?= html_escape($creator_profile_activity_token) ?>">
    <?php $this->load->view('partials/creator-profile-content'); ?>
</main>
<script>
(() => {
    const profile = document.querySelector('[data-creator-activity-url]');
    const send = (activity, collection, product = '') => {
        if (!navigator.sendBeacon) return;
        navigator.sendBeacon(profile.dataset.creatorActivityUrl, new URLSearchParams({
            token: profile.dataset.creatorActivityToken, activity, collection, product
        }));
    };
    profile.querySelectorAll('details[data-creator-collection-id]').forEach(collection => {
        collection.addEventListener('toggle', () => {
            if (collection.open) send('open', collection.dataset.creatorCollectionId);
        });
        collection.addEventListener('click', event => {
            const product = event.target.closest('[data-creator-product-id]');
            if (product) send('product', collection.dataset.creatorCollectionId, product.dataset.creatorProductId);
        });
    });
})();
</script>
