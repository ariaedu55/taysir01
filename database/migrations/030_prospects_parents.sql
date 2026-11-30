-- Troisième passe de la gestion (docs/plan-refonte-gestion-3.md, étape 13) : contact du parent de l'élève prospecté.
-- Le téléphone de l'élève reste sur sa fiche (people.phone) ; tous les numéros sont enregistrés au format E.164.
-- Retour arrière : database/rollback/030_prospects_parents.down.sql
ALTER TABLE prospects
    ADD COLUMN parent_name  VARCHAR(120) NULL AFTER level,
    ADD COLUMN parent_phone VARCHAR(20)  NULL AFTER parent_name;
