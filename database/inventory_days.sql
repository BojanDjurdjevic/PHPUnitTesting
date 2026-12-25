CREATE TABLE testing_inventory_days (
    room_key CHAR(32) NOT NULL,
    stay_date DATE NOT NULL,
    available_units INT UNSIGNED NOT NULL,
    is_closed TINYINT UNSIGNED NOT NULL DEFAULT 0,

    PRIMARY KEY (room_key, stay_date),

    CONSTRAINT chk_inventory_is_closed
        CHECK (is_closed IN (0, 1))
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;