-- Gestion du personnel (docs/plan-refonte-gestion-5.md, étapes 25 à 27) : photo de profil, révocation tracée
-- (date, auteur, motif) et anonymisation d'un compte révoqué qui a un historique.
-- Retour arrière : database/rollback/032_personnel.down.sql
ALTER TABLE users
    ADD COLUMN photo               VARCHAR(190) NULL AFTER phone,
    ADD COLUMN deactivated_at      DATETIME NULL AFTER active,
    ADD COLUMN deactivated_by      BIGINT UNSIGNED NULL AFTER deactivated_at,
    ADD COLUMN deactivation_reason VARCHAR(300) NULL AFTER deactivated_by,
    ADD COLUMN anonymized_at       DATETIME NULL AFTER deactivation_reason;
-- Les comptes déjà désactivés sont datés de leur dernière mise à jour
UPDATE users SET deactivated_at = updated_at WHERE active = 0 AND role <> 'client' AND deactivated_at IS NULL;
