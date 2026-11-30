-- Retour arrière de 032_personnel.sql : les photos (fichiers conservés), dates et motifs de révocation sont perdus.
ALTER TABLE users DROP COLUMN photo, DROP COLUMN deactivated_at, DROP COLUMN deactivated_by, DROP COLUMN deactivation_reason, DROP COLUMN anonymized_at;
DELETE FROM migrations WHERE name = '032_personnel.sql';
