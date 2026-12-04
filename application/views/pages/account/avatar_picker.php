<?php
defined('BASEPATH') or exit('No direct script access allowed');
$ro = $lclang === 'ro';
$avatarId = (int) ($accountAvatarId ?? 1);
$avatarId = $avatarId >= 1 && $avatarId <= 5 ? $avatarId : 1;
$startIndex = $avatarId - 1;
$avatarNames = $ro
    ? ['Pisică', 'Mielușel', 'Iepuraș', 'Ursuleț', 'Vulpiță']
    : ['Котик', 'Овечка', 'Кролик', 'Мишка', 'Лисёнок'];
$avatarImages = [
    '/app/img/account/avatars/mascot-1.png',
    '/app/img/account/avatars/mascot-2.png',
    '/app/img/account/avatars/mascot-3.png',
    '/app/img/account/avatars/mascot-4.png',
    '/app/img/account/avatars/mascot-5.png',
];
?>
<dialog class="account-avatar-picker" id="account-avatar-picker" data-account-avatar-picker aria-labelledby="account-avatar-picker-title">
    <form class="account-avatar-picker__content" method="post" action="<?= html_escape($accountUri) ?>" data-account-avatar-form>
        <input type="hidden" name="account_avatar_csrf" value="<?= html_escape((string) ($account_avatar_csrf ?? '')) ?>">
        <input type="hidden" name="avatar_id" value="<?= $startIndex + 1 ?>" data-account-avatar-value>
        <button class="account-avatar-picker__close" type="button" data-account-avatar-close aria-label="<?= $ro ? 'Închide' : 'Закрыть' ?>">
            <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
        </button>
        <h2 class="account-avatar-picker__title" id="account-avatar-picker-title">
            <?php if ($ro) : ?><span>Alege-ți</span><span>personajul</span><?php else : ?><span>Выберите своего</span><span>персонажа</span><?php endif; ?>
        </h2>
        <div class="account-avatar-picker__stage" data-account-avatar-stage data-avatar-names="<?= html_escape(json_encode($avatarNames, JSON_UNESCAPED_UNICODE)) ?>" data-avatar-images="<?= html_escape(json_encode($avatarImages)) ?>" data-avatar-index="<?= $startIndex ?>">
            <button class="account-avatar-picker__preview account-avatar-picker__preview--previous" type="button" data-account-avatar-step="-1" aria-label="<?= $ro ? 'Personajul anterior' : 'Предыдущий персонаж' ?>">
                <img src="<?= html_escape($avatarImages[($startIndex + 4) % 5]) ?>" alt="" data-account-avatar-previous>
            </button>
            <div class="account-avatar-picker__current" data-account-avatar-current role="img" aria-label="<?= html_escape($avatarNames[$startIndex]) ?>">
                <img src="<?= html_escape($avatarImages[$startIndex]) ?>" alt="" data-account-avatar-image>
            </div>
            <button class="account-avatar-picker__preview account-avatar-picker__preview--next" type="button" data-account-avatar-step="1" aria-label="<?= $ro ? 'Personajul următor' : 'Следующий персонаж' ?>">
                <img src="<?= html_escape($avatarImages[($startIndex + 1) % 5]) ?>" alt="" data-account-avatar-next>
            </button>
            <button class="account-avatar-picker__arrow account-avatar-picker__arrow--previous" type="button" data-account-avatar-step="-1" aria-label="<?= $ro ? 'Personajul anterior' : 'Предыдущий персонаж' ?>">
                <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path d="m15 18-6-6 6-6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <button class="account-avatar-picker__arrow account-avatar-picker__arrow--next" type="button" data-account-avatar-step="1" aria-label="<?= $ro ? 'Personajul următor' : 'Следующий персонаж' ?>">
                <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path d="m9 18 6-6-6-6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
        <output class="account-avatar-picker__count" data-account-avatar-count aria-live="polite"><?= $startIndex + 1 ?>/5</output>
        <button class="account-avatar-picker__save" type="submit"><?= $ro ? 'SALVEAZĂ' : 'СОХРАНИТЬ' ?></button>
    </form>
</dialog>

<?php if (!empty($account_avatar_notice)) : ?>
    <p class="account-avatar-notice<?= !empty($account_avatar_notice_error) ? ' account-avatar-notice--error' : '' ?>" role="status"><?= html_escape($account_avatar_notice) ?></p>
<?php endif; ?>
