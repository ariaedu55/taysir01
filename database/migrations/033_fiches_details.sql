-- Lot 6 (docs/plan-refonte-gestion-6.md) : informations complémentaires de l'ancien système
-- (numéro du parent, adresse, profession, école, classe, filière, destination, type de visa…)
-- sur les visites de l'accueil et sur les fiches clients. Une colonne JSON, lue par App\Services\FicheDetails.
ALTER TABLE reception_visits ADD COLUMN details JSON NULL AFTER purpose;
ALTER TABLE people ADD COLUMN details JSON NULL AFTER profile;
