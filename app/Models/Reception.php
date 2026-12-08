<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Services\Audit;
use DomainException;
use Throwable;

final class Reception extends Model
{
    public const STATES = ['attente' => 'En attente', 'recu' => 'En entretien', 'termine' => 'Terminé'];

    /** Motifs de passage au guichet (repris de l'ancien système et complétés), docs/plan-refonte-gestion-2.md, étape 8. */
    public const TYPES = [
        'renseignement' => 'Renseignement', 'orientation' => 'Entretien d’orientation', 'rendez-vous' => 'Rendez-vous prévu',
        'depot-pieces' => 'Dépôt de pièces', 'fed-cabinet' => 'Frais d’étude de dossier (cabinet)', 'fed-ecole' => 'Frais d’étude de dossier (école)',
        'versement-service' => 'Versement des frais de service', 'versement-visa' => 'Versement des frais de visa', 'caq' => 'Versement CAQ',
        'permis-etudes' => 'Versement permis d’études', 'prise-en-charge' => 'Prise en charge', 'logement' => 'Hébergement', 'assurance' => 'Assurance',
        'billet' => 'Billet d’avion', 'autre' => 'Autre',
    ];

    public const PAR_PAGE = 30;
    public const PERIODES = ['jour' => 'Aujourd’hui', '7' => '7 derniers jours', '30' => '30 derniers jours', 'tout' => 'Toute la période'];

    /**
     * Liste des visiteurs (docs/plan-refonte-affichage.md, étape 1) : recherche (nom, téléphone, e-mail), état, période,
     * 30 par page. $debutJourUtc = minuit local de l'agence en UTC.
     *
     * @return array{lignes: list<array>, total: int, page: int, pages: int}
     */
    public static function rechercher(string $q, string $etat, string $periode, int $page, string $debutJourUtc): array
    {
        $where = ['1 = 1'];
        $p = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $chiffres = preg_replace('/\D/', '', $q);
            $where[] = "(CONCAT(v.first_name, ' ', v.last_name) LIKE ? OR CONCAT(v.last_name, ' ', v.first_name) LIKE ? OR v.email LIKE ?"
                . ($chiffres !== '' ? ' OR v.phone LIKE ?' : '') . ')';
            array_push($p, $like, $like, $like);
            if ($chiffres !== '') {
                $p[] = '%' . $chiffres . '%';
            }
        }
        if (isset(self::STATES[$etat])) {
            $where[] = 'v.state = ?';
            $p[] = $etat;
        }
        if ($periode !== 'tout') {
            $where[] = 'v.created_at >= ' . ($periode === 'jour' ? '?' : 'DATE_SUB(?, INTERVAL ' . ($periode === '30' ? 29 : 6) . ' DAY)');
            $p[] = $debutJourUtc;
        }
        $sql = ' FROM reception_visits v LEFT JOIN users u ON u.id = v.assigned_to WHERE ' . implode(' AND ', $where);
        $total = (int) static::query('SELECT COUNT(*)' . $sql, $p)->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min(max(1, $page), $pages);
        $lignes = static::query("SELECT v.*, CONCAT(u.first_name, ' ', u.last_name) AS conseiller" . $sql
            . " ORDER BY FIELD(v.state, 'attente', 'recu', 'termine'), v.created_at DESC, v.id DESC LIMIT " . self::PAR_PAGE . ' OFFSET ' . (($page - 1) * self::PAR_PAGE), $p)->fetchAll();

        return ['lignes' => $lignes, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public static function trouver(int $id): ?array
    {
        $v = static::query("SELECT v.*, CONCAT(u.first_name, ' ', u.last_name) AS conseiller, a.reference AS rdv_reference
            FROM reception_visits v LEFT JOIN users u ON u.id = v.assigned_to LEFT JOIN appointments a ON a.id = v.appointment_id WHERE v.id = ?", [$id])->fetch();

        return $v ?: null;
    }

    /** Visites d'une journée (bornes UTC de la journée locale de l'agence), avec le conseiller destinataire. */
    public static function visits(string $fromUtc, string $untilUtc): array
    {
        return static::query("SELECT v.*, CONCAT(u.first_name, ' ', u.last_name) AS conseiller, a.reference AS rdv_reference
            FROM reception_visits v LEFT JOIN users u ON u.id = v.assigned_to LEFT JOIN appointments a ON a.id = v.appointment_id
            WHERE v.created_at >= ? AND v.created_at < ? ORDER BY FIELD(v.state, 'attente', 'recu', 'termine'), v.created_at, v.id", [$fromUtc, $untilUtc])->fetchAll();
    }

    /** Visites des jours précédents (historique du guichet). */
    public static function historique(string $avantUtc, int $jours = 14): array
    {
        return static::query("SELECT v.*, CONCAT(u.first_name, ' ', u.last_name) AS conseiller FROM reception_visits v LEFT JOIN users u ON u.id = v.assigned_to
            WHERE v.created_at < ? AND v.created_at >= DATE_SUB(?, INTERVAL ? DAY) ORDER BY v.created_at DESC LIMIT 40", [$avantUtc, $avantUtc, $jours])->fetchAll();
    }

    public static function nouvellesFiches(string $fromUtc, string $untilUtc): int
    {
        return (int) static::query("SELECT COUNT(*) FROM people WHERE origin = 'visite' AND created_at >= ? AND created_at < ?", [$fromUtc, $untilUtc])->fetchColumn();
    }

    public static function register(string $first, string $last, string $purpose, int $actor, ?string $phone = null, ?string $email = null,
        ?string $type = null, ?int $assignedTo = null, ?int $appointmentId = null, ?int $personId = null, ?string $details = null): int
    {
        static::query('INSERT INTO reception_visits (first_name, last_name, phone, email, purpose, details, visit_type, assigned_to, appointment_id, person_id, created_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())', [$first, $last, $phone, $email, $purpose, $details, $type, $assignedTo, $appointmentId, $personId, $actor]);

        return (int) static::db()->lastInsertId();
    }

    /** Arrivée d'une personne attendue en rendez-vous : la visite est créée depuis le rendez-vous, une seule fois. */
    public static function arrivee(int $appointmentId, int $actor): int
    {
        $rdv = static::query('SELECT * FROM appointments WHERE id = ?', [$appointmentId])->fetch();
        if (!$rdv) {
            throw new DomainException('Rendez-vous introuvable.');
        }
        if (static::query('SELECT id FROM reception_visits WHERE appointment_id = ?', [$appointmentId])->fetchColumn()) {
            throw new DomainException('L’arrivée de cette personne est déjà enregistrée.');
        }

        return self::register($rdv['first_name'], $rdv['last_name'], 'Rendez-vous ' . $rdv['reference'] . ' · ' . (Appointment::MOTIVES[$rdv['motive']] ?? ''),
            $actor, $rdv['phone'] ?: null, $rdv['email'] ?: null, 'rendez-vous', $rdv['assigned_to'] ? (int) $rdv['assigned_to'] : null, $appointmentId,
            $rdv['person_id'] ? (int) $rdv['person_id'] : null);
    }

    /**
     * Fiches existantes qui ressemblent à la visite (revue du 28/11, écart 3) : même nom et prénom, ou même téléphone,
     * ou même e-mail ; fiches non rapprochées seulement ; 5 au plus. L'accueil choisit, rien n'est rattaché d'office.
     */
    public static function suggestions(array $visit): array
    {
        $telephone = preg_replace('/\D/', '', (string) ($visit['phone'] ?? ''));
        $email = mb_strtolower(trim((string) ($visit['email'] ?? '')));

        return static::query(
            "SELECT id, first_name, last_name, phone, email, created_at FROM people
             WHERE merged_into IS NULL AND (
                 (LOWER(TRIM(last_name)) = ? AND LOWER(TRIM(first_name)) = ?)
                 OR (? <> '' AND REPLACE(REPLACE(phone, ' ', ''), '+', '') LIKE CONCAT('%', ?))
                 OR (? <> '' AND LOWER(TRIM(email)) = ?))
             ORDER BY id DESC LIMIT 5",
            [mb_strtolower(trim($visit['last_name'])), mb_strtolower(trim($visit['first_name'])),
                strlen($telephone) >= 8 ? substr($telephone, -9) : '', strlen($telephone) >= 8 ? substr($telephone, -9) : '', $email, $email]
        )->fetchAll();
    }

    public static function handleVisit(int $id, string $action, int $personId, int $actor, ?int $agency): void
    {
        $db = static::db();
        $db->beginTransaction();
        try {
            $visit = static::query('SELECT * FROM reception_visits WHERE id = ? FOR UPDATE', [$id])->fetch();
            if (!$visit) {
                throw new DomainException('Visite introuvable.');
            }
            if ($action === 'convertir' && !$visit['person_id']) {
                if ($personId) {
                    if (!static::query('SELECT id FROM people WHERE id = ? AND merged_into IS NULL FOR UPDATE', [$personId])->fetchColumn()) {
                        throw new DomainException('La fiche sélectionnée est introuvable ou a été rapprochée.');
                    }
                } else {
                    $person = Person::create(['first_name' => $visit['first_name'], 'last_name' => $visit['last_name'], 'phone' => $visit['phone'] ?? '',
                        'email' => $visit['email'] ?? '', 'agency_id' => $agency, 'details' => $visit['details'] ?? null], 'visite', $actor, Person::emailConnu($visit['email'] ?? null));
                    $personId = (int) $person['id'];
                }
                static::query('UPDATE reception_visits SET person_id = ? WHERE id = ?', [$personId, $id]);
                Audit::log('visite_convertie', 'visite', (string) $id, ['personne' => $personId]);
            } elseif ($action === 'recu' && $visit['state'] === 'attente') {
                static::query("UPDATE reception_visits SET state = 'recu', received_at = UTC_TIMESTAMP() WHERE id = ?", [$id]);
            } elseif ($action === 'termine' && $visit['state'] !== 'termine') {
                static::query("UPDATE reception_visits SET state = 'termine', received_at = COALESCE(received_at, UTC_TIMESTAMP()), ended_at = UTC_TIMESTAMP() WHERE id = ?", [$id]);
            }
            $db->commit();
        } catch (Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
    }

    public static function matchingSql(): string
    {
        return "((a.email IS NOT NULL AND a.email <> '' AND a.email = b.email)
            OR (a.first_name = b.first_name AND a.last_name = b.last_name AND a.birth_date = b.birth_date)
            OR (a.last_name = b.last_name AND a.phone IS NOT NULL AND a.phone <> '' AND a.phone = b.phone))";
    }

    public static function candidates(): array
    {
        return static::query('SELECT a.id AS first_id, b.id AS second_id, a.first_name AS first_given, a.last_name AS first_family,
            b.first_name AS second_given, b.last_name AS second_family
            FROM people a JOIN people b ON b.id > a.id AND ' . self::matchingSql() . '
            WHERE a.merged_into IS NULL AND b.merged_into IS NULL ORDER BY a.to_reconcile DESC, a.id DESC, b.id DESC LIMIT 40')->fetchAll();
    }

    public static function compare(int $first, int $second): array
    {
        if ($first === $second || !static::query('SELECT 1 FROM people a JOIN people b ON ' . self::matchingSql()
            . ' WHERE a.id = ? AND b.id = ? AND a.merged_into IS NULL AND b.merged_into IS NULL', [$first, $second])->fetchColumn()) {
            return [];
        }
        return [Person::find($first), Person::find($second)];
    }

    public static function merge(int $source, int $target, int $actor): void
    {
        if (!$source || !$target || $source === $target) {
            throw new DomainException('Choisissez deux fiches distinctes.');
        }
        $db = static::db();
        $db->beginTransaction();
        try {
            $rows = static::query('SELECT * FROM people WHERE id IN (?, ?) ORDER BY id FOR UPDATE', [$source, $target])->fetchAll();
            if (count($rows) !== 2 || self::compare($source, $target) === []) {
                throw new DomainException('Le rapprochement n’est plus disponible.');
            }
            // Recette du parcours complet : une fiche créée par la prospection ou l'accueil doit pouvoir rejoindre le compte
            // ouvert ensuite par la personne ; le compte suit la fiche conservée. Deux comptes restent un cas dédié.
            $comptes = static::query('SELECT id FROM users WHERE person_id IN (?, ?) FOR UPDATE', [$source, $target])->fetchAll(\PDO::FETCH_COLUMN);
            if (count($comptes) > 1
                || static::query('SELECT r.id FROM service_requests r JOIN request_tutor_access a ON a.request_id = r.id
                    WHERE r.person_id IN (?, ?) AND a.revoked_at IS NULL LIMIT 1 FOR UPDATE', [$source, $target])->fetchColumn()) {
                throw new DomainException('Deux comptes, ou un accès tuteur actif : ces fiches nécessitent un traitement dédié.');
            }
            if ((int) static::query('SELECT COUNT(*) FROM prospects WHERE person_id IN (?, ?)', [$source, $target])->fetchColumn() > 1) {
                throw new DomainException('Les deux fiches ont un suivi commercial. Leurs historiques nécessitent un rapprochement dédié.');
            }
            foreach (['service_requests', 'appointments', 'notes', 'tasks', 'reception_visits', 'prospects'] as $table) {
                static::query("UPDATE {$table} SET person_id = ? WHERE person_id = ?", [$target, $source]);
            }
            static::query('UPDATE users SET person_id = ? WHERE person_id = ?', [$target, $source]);
            static::query('UPDATE people SET merged_into = ? WHERE merged_into = ?', [$target, $source]);
            static::query('UPDATE people SET merged_into = ?, to_reconcile = 0 WHERE id = ?', [$target, $source]);
            Audit::log('personnes_fusionnees', 'personne', (string) $target, ['ancienne_fiche' => $source], $actor);
            $db->commit();
        } catch (Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
    }
}
