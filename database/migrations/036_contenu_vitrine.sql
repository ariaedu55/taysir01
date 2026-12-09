CREATE TABLE IF NOT EXISTS showcase_content (
    category VARCHAR(30) NOT NULL,
    slug VARCHAR(150) NOT NULL,
    payload JSON NOT NULL,
    published TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (category, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS showcase_images (
    token CHAR(32) NOT NULL PRIMARY KEY,
    bytes MEDIUMBLOB NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE articles MODIFY type ENUM('metier','ecole','offre-emploi','offre-stage','bourse','formation','salon','actualite','avis-recruteur','avis-professionnel') NOT NULL;
