CREATE TABLE IF NOT EXISTS public_opening_hours (
    weekday TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    opens_at TIME NULL,
    closes_at TIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS public_team_members (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    role_label VARCHAR(140) NOT NULL,
    description TEXT NOT NULL,
    missions TEXT NOT NULL,
    position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    published TINYINT(1) NOT NULL DEFAULT 0,
    photo MEDIUMBLOB NULL,
    INDEX public_team_display (published, position, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
