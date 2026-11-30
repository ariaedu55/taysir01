-- Pop-ups d'accueil (docs/plan-push-et-pop-ups.md) : annonces et conseils rédigés par l'administrateur,
-- montrés à l'entrée dans l'espace avec les pop-ups calculés selon la situation (app/Services/PopUps.php).
-- Retour arrière : database/rollback/028_pop_ups.down.sql (refusé s'il existe des modèles).
CREATE TABLE IF NOT EXISTS popup_messages (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title        VARCHAR(120) NOT NULL,
    body         VARCHAR(600) NOT NULL,
    audience     ENUM('clients', 'equipe', 'tous') NOT NULL DEFAULT 'tous',
    tone         ENUM('info', 'conseil', 'succes', 'attention') NOT NULL DEFAULT 'info',
    button_label VARCHAR(60) NULL,
    button_url   VARCHAR(255) NULL,
    starts_on    DATE NULL,
    ends_on      DATE NULL,
    active       TINYINT(1) NOT NULL DEFAULT 1,
    created_by   BIGINT UNSIGNED NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY popup_messages_diffusion_index (active, audience, starts_on, ends_on),
    CONSTRAINT popup_messages_author_fk FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
