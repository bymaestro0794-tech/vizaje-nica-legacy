<details class="header-language-picker">
    <summary aria-label="<?= $lclang === 'ro' ? 'Alegeți limba' : 'Выберите язык' ?>">
        <svg width="17" height="17" viewBox="0 0 17 17" fill="none" stroke="currentColor" aria-hidden="true">
            <circle cx="8.5" cy="8.5" r="7.08"/>
            <ellipse cx="8.5" cy="8.5" rx="2.83" ry="7.08"/>
            <path d="M1.42 8.5h14.16"/>
        </svg>
        <?= htmlspecialchars(strtoupper($lclang), ENT_QUOTES, 'UTF-8') ?>
    </summary>
    <div class="header-language-picker__options">
        <?php select_language($clang, $lang_urls); ?>
    </div>
</details>
