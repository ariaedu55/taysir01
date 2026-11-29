-- Phase 11, étape 2 : notifications dans l'application, notifications push (Firebase) et surveillance préventive.
-- Retour arrière : database/rollback/027_notifications.down.sql (refusé s'il existe des notifications ou des appareils).

-- Notification d'un compte : toujours visible dans l'application (cloche). dedupe_key : une seule fois par compte
-- (rappels et surveillance : « piece:12:r1 », « rdv:8:h2 »…).
CREATE TABLE IF NOT EXISTS notifications (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    BIGINT UNSIGNED NOT NULL,
    kind       VARCHAR(40) NOT NULL,
    level      ENUM('info', 'action', 'alerte') NOT NULL DEFAULT 'info',
    title      VARCHAR(190) NOT NULL,
    body       VARCHAR(500) NOT NULL,
    url        VARCHAR(255) NULL,
    dedupe_key VARCHAR(120) NULL,
    read_at    DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY notifications_dedupe_unique (user_id, dedupe_key),
    KEY notifications_unread_index (user_id, read_at, created_at),
    CONSTRAINT notifications_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Appareils (navigateurs) où le compte a accepté les notifications push : jeton FCM, retiré s'il devient invalide.
CREATE TABLE IF NOT EXISTS push_devices (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      BIGINT UNSIGNED NOT NULL,
    token_hash   CHAR(64) NOT NULL,
    token        VARCHAR(1024) NOT NULL,
    label        VARCHAR(120) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY push_devices_token_unique (token_hash),
    KEY push_devices_user_index (user_id),
    CONSTRAINT push_devices_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- File d'envoi push : une ligne par notification à pousser, livrée tout de suite puis par la tâche planifiée.
CREATE TABLE IF NOT EXISTS push_outbox (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    notification_id BIGINT UNSIGNED NOT NULL,
    status          ENUM('en-attente', 'envoye', 'sans-appareil', 'echec') NOT NULL DEFAULT 'en-attente',
    attempts        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_error      VARCHAR(255) NULL,
    next_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at         DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY push_outbox_notification_unique (notification_id),
    KEY push_outbox_due_index (status, next_attempt_at),
    CONSTRAINT push_outbox_notification_fk FOREIGN KEY (notification_id) REFERENCES notifications (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Date de la demande d'une pièce : base des relances (J+3, J+7) et de l'alerte à l'équipe (J+14)
ALTER TABLE request_requirements ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
