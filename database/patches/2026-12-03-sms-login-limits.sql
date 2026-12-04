CREATE TABLE IF NOT EXISTS sms_login_limits (
    bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    hits INT UNSIGNED NOT NULL,
    expires_at INT UNSIGNED NOT NULL,
    PRIMARY KEY (bucket),
    KEY sms_login_limits_expiry (expires_at)
) ENGINE=InnoDB;
