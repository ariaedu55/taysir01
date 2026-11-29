-- Retour arrière de 027_notifications.sql.
-- Garde-fou : refusé (erreur 1242) s'il existe des notifications ou des appareils enregistrés (ils seraient perdus).
SELECT (SELECT 1 FROM notifications UNION ALL SELECT 1 FROM notifications
        UNION ALL SELECT 1 FROM push_devices UNION ALL SELECT 1 FROM push_devices LIMIT 2) AS garde_fou;
ALTER TABLE request_requirements DROP COLUMN created_at;
DROP TABLE IF EXISTS push_outbox;
DROP TABLE IF EXISTS push_devices;
DROP TABLE IF EXISTS notifications;
DELETE FROM migrations WHERE name = '027_notifications.sql';
