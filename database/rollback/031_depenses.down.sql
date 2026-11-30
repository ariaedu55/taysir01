-- Retour arrière de 031_depenses.sql.
-- Garde-fou : refusé (erreur 1242) s'il existe des dépenses (elles seraient perdues).
SELECT (SELECT 1 FROM expenses UNION ALL SELECT 1 FROM expenses LIMIT 2) AS garde_fou;
DROP TABLE IF EXISTS expenses;
DELETE FROM migrations WHERE name = '031_depenses.sql';
