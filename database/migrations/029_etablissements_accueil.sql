-- Deuxième passe de la gestion (docs/plan-refonte-gestion-2.md, étapes 7 et 8).
-- Établissements : fiche complète (type, adresse, téléphone, contact, notes, état), reprise de l'ancien système.
-- Campagnes : description et objectif de prospects. Accueil : type de visite, conseiller, rendez-vous lié, horaires.
-- Retour arrière : database/rollback/029_etablissements_accueil.down.sql
ALTER TABLE prospect_schools
    ADD COLUMN school_type  VARCHAR(40)  NULL AFTER name,
    ADD COLUMN address      VARCHAR(190) NULL AFTER city,
    ADD COLUMN phone        VARCHAR(30)  NULL AFTER address,
    ADD COLUMN contact_name VARCHAR(120) NULL AFTER phone,
    ADD COLUMN contact_role VARCHAR(80)  NULL AFTER contact_name,
    ADD COLUMN notes        VARCHAR(500) NULL AFTER contact_role,
    ADD COLUMN active       TINYINT(1)   NOT NULL DEFAULT 1 AFTER notes,
    ADD COLUMN created_at   DATETIME     NULL DEFAULT CURRENT_TIMESTAMP AFTER active,
    ADD COLUMN updated_at   DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

ALTER TABLE prospect_campaigns
    ADD COLUMN description VARCHAR(500) NULL AFTER ends_on,
    ADD COLUMN target      INT UNSIGNED NULL AFTER description;

ALTER TABLE reception_visits
    ADD COLUMN visit_type     VARCHAR(40)     NULL AFTER purpose,
    ADD COLUMN assigned_to    BIGINT UNSIGNED NULL AFTER visit_type,
    ADD COLUMN appointment_id BIGINT UNSIGNED NULL AFTER assigned_to,
    ADD COLUMN received_at    DATETIME        NULL AFTER created_at,
    ADD COLUMN ended_at       DATETIME        NULL AFTER received_at,
    ADD CONSTRAINT reception_assigned_fk FOREIGN KEY (assigned_to) REFERENCES users (id) ON DELETE SET NULL,
    ADD CONSTRAINT reception_appointment_fk FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE SET NULL;
