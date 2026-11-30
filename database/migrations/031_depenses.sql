-- Dépenses de l'agence (docs/plan-refonte-gestion-4.md, étape 22), reprises du besoin de l'ancien système :
-- motif, montant, date, personne concernée ; jamais supprimées (annulation tracée).
-- Retour arrière : database/rollback/031_depenses.down.sql (refusé s'il existe des dépenses).
CREATE TABLE IF NOT EXISTS expenses (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id     TINYINT UNSIGNED NOT NULL,
    category      VARCHAR(40)  NOT NULL,
    label         VARCHAR(190) NOT NULL,
    amount        INT UNSIGNED NOT NULL,
    spent_on      DATE         NOT NULL,
    method        VARCHAR(20)  NULL,
    beneficiary   VARCHAR(150) NULL,
    request_id    BIGINT UNSIGNED NULL,
    notes         VARCHAR(500) NULL,
    created_by    BIGINT UNSIGNED NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelled_at  DATETIME NULL,
    cancelled_by  BIGINT UNSIGNED NULL,
    cancel_reason VARCHAR(300) NULL,
    KEY expenses_date_index (spent_on),
    KEY expenses_category_index (category, spent_on),
    CONSTRAINT expenses_agency_fk FOREIGN KEY (agency_id) REFERENCES agencies (id) ON DELETE RESTRICT,
    CONSTRAINT expenses_request_fk FOREIGN KEY (request_id) REFERENCES service_requests (id) ON DELETE RESTRICT,
    CONSTRAINT expenses_author_fk FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT expenses_canceller_fk FOREIGN KEY (cancelled_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
