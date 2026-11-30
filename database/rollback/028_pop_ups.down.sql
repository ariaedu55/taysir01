-- Retour arrière de 028_pop_ups.sql.
-- Garde-fou : refusé (erreur 1242) s'il existe des modèles de pop-up (ils seraient perdus).
SELECT (SELECT 1 FROM popup_messages UNION ALL SELECT 1 FROM popup_messages LIMIT 2) AS garde_fou;
DROP TABLE IF EXISTS popup_messages;
DELETE FROM migrations WHERE name = '028_pop_ups.sql';
