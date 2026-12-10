CREATE TABLE IF NOT EXISTS box_raffle_ticket_numbers (
    number INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (number),
    UNIQUE KEY uq_box_raffle_ticket_token (ticket)
) ENGINE=InnoDB;
