<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Services\Push\FcmClient;
use App\Services\Push\PushSettings;
use PDO;
use Throwable;

/**
 * Notifications (phase 11, étape 2 ; docs/gestion-phase-11.md) : point central pour l'application (cloche), les
 * notifications push (Firebase) et le choix des destinataires.
 * - notify() : une notification par compte actif ; avec une clé de déduplication, jamais deux fois la même ;
 * - la notification push part juste après la réponse (fastcgi_finish_request), puis par la tâche planifiée en cas
 *   d'échec ; un appareil dont le jeton n'existe plus est retiré ;
 * - jamais bloquant : une erreur de notification n'empêche aucune action.
 */
final class Notifications
{
    public const LEVELS = ['info', 'action', 'alerte'];
    private static bool $livraisonPrevue = false;

    /**
     * @param list<int> $userIds
     * @return int Notifications créées
     */
    public static function notify(array $userIds, string $kind, string $title, string $body, ?string $url = null, string $level = 'info', ?string $dedupe = null): int
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if ($userIds === []) {
            return 0;
        }
        $created = 0;
        try {
            $db = Database::connection();
            $actifs = $db->query('SELECT id FROM users WHERE active = 1 AND id IN (' . implode(',', $userIds) . ')')->fetchAll(PDO::FETCH_COLUMN);
            $insert = $db->prepare('INSERT IGNORE INTO notifications (user_id, kind, level, title, body, url, dedupe_key) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $file = $db->prepare('INSERT IGNORE INTO push_outbox (notification_id) SELECT ? FROM push_devices WHERE user_id = ? LIMIT 1');
            foreach ($actifs as $userId) {
                $insert->execute([(int) $userId, mb_substr($kind, 0, 40), in_array($level, self::LEVELS, true) ? $level : 'info',
                    mb_substr($title, 0, 190), mb_substr($body, 0, 500), $url !== null ? mb_substr($url, 0, 255) : null, $dedupe !== null ? mb_substr($dedupe, 0, 120) : null]);
                if ($insert->rowCount() === 1) {
                    $created++;
                    $file->execute([(int) $db->lastInsertId(), (int) $userId]);
                }
            }
        } catch (Throwable $exception) {
            error_log('Notification ' . $kind . ' non créée : ' . $exception->getMessage());

            return $created;
        }
        if ($created > 0 && PHP_SAPI !== 'cli') {
            self::planifierLivraison();
        }

        return $created;
    }

    /** Livraison des notifications push en attente ; renvoie [envoyées, échecs]. */
    public static function deliver(int $limit = 50): array
    {
        if (!PushSettings::enabled() && !self::recette()) {
            return [0, 0];
        }
        $db = Database::connection();
        $rows = $db->query("SELECT o.id, o.attempts, n.id AS notification_id, n.user_id, n.kind, n.level, n.title, n.body, n.url
            FROM push_outbox o JOIN notifications n ON n.id = o.notification_id
            WHERE o.status = 'en-attente' AND o.next_attempt_at <= UTC_TIMESTAMP() ORDER BY o.id LIMIT " . max(1, $limit))->fetchAll();
        $sent = $failed = 0;
        $devices = $db->prepare('SELECT id, token FROM push_devices WHERE user_id = ?');
        $remove = $db->prepare('DELETE FROM push_devices WHERE id = ?');
        $update = $db->prepare('UPDATE push_outbox SET status = ?, attempts = ?, last_error = ?, next_attempt_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? MINUTE), sent_at = ? WHERE id = ?');
        foreach ($rows as $row) {
            // Réservation : une seule livraison à la fois pour cette ligne
            $claim = $db->prepare("UPDATE push_outbox SET next_attempt_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 MINUTE) WHERE id = ? AND status = 'en-attente' AND next_attempt_at <= UTC_TIMESTAMP()");
            $claim->execute([$row['id']]);
            if ($claim->rowCount() !== 1) {
                continue;
            }
            $devices->execute([$row['user_id']]);
            $liste = $devices->fetchAll();
            if ($liste === []) {
                $update->execute(['sans-appareil', (int) $row['attempts'], null, 0, null, $row['id']]);
                continue;
            }
            $ok = false;
            $erreur = null;
            foreach ($liste as $device) {
                try {
                    $r = FcmClient::send($device['token'], [
                        'title' => $row['title'], 'body' => $row['body'], 'url' => $row['url'] ? absolute_url($row['url']) : absolute_url('/'),
                        'tag' => $row['kind'] . '-' . $row['notification_id'], 'level' => $row['level'], 'id' => (string) $row['notification_id'],
                    ]);
                } catch (Throwable $exception) {
                    $r = ['ok' => false, 'invalid' => false, 'error' => mb_substr($exception->getMessage(), 0, 250)];
                }
                if ($r['invalid']) {
                    $remove->execute([$device['id']]);
                }
                $ok = $ok || $r['ok'];
                $erreur = $r['ok'] ? $erreur : ($r['error'] ?? $erreur);
            }
            $essais = (int) $row['attempts'] + 1;
            if ($ok) {
                $update->execute(['envoye', $essais, null, 0, gmdate('Y-m-d H:i:s'), $row['id']]);
                $sent++;
            } else {
                $final = $essais >= 3;
                $update->execute([$final ? 'echec' : 'en-attente', $essais, $erreur, $essais === 1 ? 5 : 30, null, $row['id']]);
                $failed++;
            }
        }

        return [$sent, $failed];
    }

    /** Après l'envoi de la page au navigateur : la personne n'attend pas Google. */
    private static function planifierLivraison(): void
    {
        if (self::$livraisonPrevue) {
            return;
        }
        self::$livraisonPrevue = true;
        register_shutdown_function(static function (): void {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            try {
                self::deliver(20);
            } catch (Throwable $exception) {
                error_log('Livraison push : ' . $exception->getMessage());
            }
        });
    }

    /* ---------- Destinataires ---------- */

    /** @return list<int> Comptes de l'équipe actifs qui ont l'un de ces postes (rôle ou mission). */
    public static function staff(array $postes): array
    {
        if ($postes === []) {
            return [];
        }
        $missions = array_keys(array_filter(Access::MISSIONS, static fn (array $m): bool => in_array($m[1], $postes, true)));
        $in = implode(',', array_fill(0, count($postes), '?'));
        $sql = "SELECT id FROM users WHERE active = 1 AND role <> 'client' AND (role IN ({$in})";
        $params = $postes;
        if ($missions !== []) {
            $sql .= ' OR id IN (SELECT user_id FROM user_missions WHERE revoked_at IS NULL AND mission IN (' . implode(',', array_fill(0, count($missions), '?')) . '))';
            array_push($params, ...$missions);
        }
        $s = Database::connection()->prepare($sql . ')');
        $s->execute($params);

        return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return list<int> Responsables nommés du dossier (tous postes), sinon les postes de la file et l'administrateur. */
    public static function responsables(int $requestId, array $siPersonne = ['admin']): array
    {
        $s = Database::connection()->prepare('SELECT a.user_id FROM request_assignments a JOIN users u ON u.id = a.user_id AND u.active = 1 WHERE a.request_id = ? AND a.user_id IS NOT NULL');
        $s->execute([$requestId]);
        $ids = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));

        return $ids !== [] ? $ids : self::staff($siPersonne);
    }

    /** @return list<int> Compte client du dossier (titulaire) et parents ayant un accès tuteur actif. */
    public static function clients(array $request): array
    {
        $s = Database::connection()->prepare("SELECT id FROM users WHERE active = 1 AND role = 'client' AND (id = ? OR (person_id IS NOT NULL AND person_id = ?))
            UNION SELECT parent_user_id FROM request_tutor_access WHERE request_id = ? AND revoked_at IS NULL");
        $s->execute([(int) ($request['user_id'] ?? 0), (int) ($request['person_id'] ?? 0), (int) ($request['id'] ?? 0)]);

        return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return list<int> Compte client d'une personne ou d'un rendez-vous. */
    public static function clientDe(?int $userId, ?int $personId): array
    {
        $s = Database::connection()->prepare("SELECT id FROM users WHERE active = 1 AND role = 'client' AND (id = ? OR (person_id IS NOT NULL AND person_id = ?)) LIMIT 1");
        $s->execute([(int) $userId, (int) $personId]);

        return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    }

    /* ---------- Lecture ---------- */

    public static function unreadCount(int $userId): int
    {
        try {
            $s = Database::connection()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
            $s->execute([$userId]);

            return (int) $s->fetchColumn();
        } catch (Throwable) {
            return 0; // base pas encore migrée en 027
        }
    }

    public static function recentes(int $userId, int $limit = 60): array
    {
        $s = Database::connection()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY read_at IS NULL DESC, id DESC LIMIT ' . max(1, min(200, $limit)));
        $s->execute([$userId]);

        return $s->fetchAll();
    }

    /** @return array|null La notification de ce compte, marquée lue */
    public static function ouvrir(int $userId, int $id): ?array
    {
        $db = Database::connection();
        $s = $db->prepare('SELECT * FROM notifications WHERE id = ? AND user_id = ?');
        $s->execute([$id, $userId]);
        $row = $s->fetch();
        if ($row === false) {
            return null;
        }
        $db->prepare('UPDATE notifications SET read_at = COALESCE(read_at, UTC_TIMESTAMP()) WHERE id = ?')->execute([$id]);

        return $row;
    }

    public static function toutLire(int $userId): void
    {
        Database::connection()->prepare('UPDATE notifications SET read_at = UTC_TIMESTAMP() WHERE user_id = ? AND read_at IS NULL')->execute([$userId]);
    }

    private static function recette(): bool
    {
        return (require BASE_PATH . '/config/recette.php') !== null;
    }
}
