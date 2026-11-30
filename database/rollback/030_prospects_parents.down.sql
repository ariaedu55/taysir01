-- Retour arrière de 030_prospects_parents.sql : les contacts des parents saisis sont perdus.
ALTER TABLE prospects DROP COLUMN parent_name, DROP COLUMN parent_phone;
DELETE FROM migrations WHERE name = '030_prospects_parents.sql';
