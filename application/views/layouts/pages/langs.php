<?php if (!empty($langs_array)) : ?>
    <?php foreach ($langs_array as $lang => $link): ?>
        <?php if ($lang === 'en' || (!empty($direct_toggle) && $lang === $current_lang)) continue; ?>
        <?php
        $langLink = $protocol . $host . '/' . \strtolower($lang);
        $langLink .= (isset($page_uri)) ? '/' . $page_uri : '';
        if (is_array($link)) {
            foreach ($link as $item) {
                $langLink .= (!empty($item)) ? '/' . $item : '';
            }
        } else {
            $langLink .= (!empty($link)) ? '/' . $link : '';
        }
        if ($langLink === $protocol . $host . '/ro') {
            $langLink = $protocol . $host . '/';
        }
        $data_link_without_get = $langLink;
        $langLink .= (!empty($get_data)) ? '?' . $get_data : '';
        ?>
        <?php if (!empty($direct_toggle)): ?>
            <a class="header-language-picker" href="<?= htmlspecialchars($data_link_without_get, ENT_QUOTES, 'UTF-8') ?>"
               lang="<?= $lang ?>" aria-label="<?= $lang === 'ro' ? 'Română' : 'Русский' ?>">
                <svg width="17" height="17" viewBox="0 0 17 17" fill="none" stroke="currentColor" aria-hidden="true">
                    <circle cx="8.5" cy="8.5" r="7.08"/>
                    <ellipse cx="8.5" cy="8.5" rx="2.83" ry="7.08"/>
                    <path d="M1.42 8.5h14.16"/>
                </svg>
                <?= $lang_title[$lang] ?>
            </a>
        <?php else: ?>
        <a href="<?= htmlspecialchars($langLink, ENT_QUOTES, 'UTF-8') ?>"
           class="language-main-header__item <?= uri(1) == $lang || $_SESSION['lang'] == $lang ? '_active' : '' ?>"
           data-link="<?= $data_link_without_get ?>"
           title="<?= $lang ?>" onclick="changeLangue(this); return false;">
            <?= $lang_title[$lang] ?>
        </a>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
