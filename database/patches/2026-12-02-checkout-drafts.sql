CREATE TABLE IF NOT EXISTS checkout_drafts (
    draft_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    expires_at INT UNSIGNED NOT NULL,
    fields TEXT NOT NULL,
    PRIMARY KEY (draft_key),
    KEY checkout_drafts_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
