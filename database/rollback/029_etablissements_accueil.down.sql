-- Retour arrière de 029_etablissements_accueil.sql : les compléments saisis (contacts d'établissements, types de visite,
-- horaires d'accueil) sont perdus ; les établissements, campagnes et visites eux-mêmes sont conservés.
ALTER TABLE reception_visits
    DROP FOREIGN KEY reception_assigned_fk,
    DROP FOREIGN KEY reception_appointment_fk;
ALTER TABLE reception_visits
    DROP COLUMN visit_type, DROP COLUMN assigned_to, DROP COLUMN appointment_id, DROP COLUMN received_at, DROP COLUMN ended_at;
ALTER TABLE prospect_campaigns DROP COLUMN description, DROP COLUMN target;
ALTER TABLE prospect_schools
    DROP COLUMN school_type, DROP COLUMN address, DROP COLUMN phone, DROP COLUMN contact_name, DROP COLUMN contact_role,
    DROP COLUMN notes, DROP COLUMN active, DROP COLUMN created_at, DROP COLUMN updated_at;
DELETE FROM migrations WHERE name = '029_etablissements_accueil.sql';
