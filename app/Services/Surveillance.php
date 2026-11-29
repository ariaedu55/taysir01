<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Appointment;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

/**
 * Surveillance préventive (phase 11, étape 2) : lancée toutes les 15 minutes par bin/surveillance.php.
 * Chaque règle cherche ce qui risque de bloquer un dossier et prévient la bonne personne, une seule fois par période
 * (clé de déduplication des notifications). Clients : application + push + e-mail. Équipe : application + push, et
 * un résumé quotidien par e-mail. Les seuils sont réglables dans config/gestion.php (« surveillance »).
 */
final class Surveillance
{
    private PDO $db;
    private DateTimeImmutable $now;
    private string $today;
    /** @var array<string, int> */
    private array $compte = [];

    public function __construct(?DateTimeImmutable $now = null)
    {
        $this->db = Database::connection();
        $this->now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->today = $this->now->setTimezone(Appointment::zone(null))->format('Y-m-d');
    }

    /** @return array<string, int> Notifications créées par règle */
    public function run(): array
    {
        foreach (['piecesManquantes', 'piecesACorriger', 'piecesQuiExpirent', 'attenteClient', 'echeancesPaiement', 'retardsPaiement',
            'rdvBientot', 'rdvAConfirmer', 'dossiersNonPris', 'filesEnAttente', 'dossiersInactifs', 'piecesAVerifier', 'tachesEnRetard',
            'prospectsARappeler', 'emailsEnEchec', 'contactsNonTraites', 'resumeQuotidien'] as $regle) {
            try {
                $this->compte[$regle] = (int) $this->$regle();
            } catch (Throwable $exception) {
                $this->compte[$regle] = -1;
                error_log('Surveillance ' . $regle . ' : ' . $exception->getMessage());
            }
        }

        return $this->compte;
    }

    private function seuil(string $cle, int $defaut): int
    {
        return max(1, (int) config('gestion.surveillance.' . $cle, $defaut));
    }

    private function avant(int $heures): string
    {
        return $this->now->modify("-{$heures} hours")->format('Y-m-d H:i:s');
    }

    private function lignes(string $sql, array $params = []): array
    {
        $s = $this->db->prepare($sql);
        $s->execute($params);

        return $s->fetchAll();
    }

    /** Notification au client du dossier, et e-mail la première fois seulement. */
    private function client(array $dossier, string $kind, string $titre, string $corps, string $dedupe, string $niveau, string $sujetEmail, string $bouton): int
    {
        $ids = Notifications::clients($dossier);
        $cree = Notifications::notify($ids, $kind, $titre, $corps, '/mon-espace/demandes/' . $dossier['reference'] . '/', $niveau, $dedupe);
        if ($cree > 0 && $ids !== []) {
            foreach ($this->lignes('SELECT id, email, first_name, last_name FROM users WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')') as $user) {
                Notifier::rappel($user, 'rappel-' . $kind, $sujetEmail . ' · ' . $dossier['reference'], $titre, [$corps], $bouton, '/mon-espace/demandes/' . $dossier['reference'] . '/');
            }
        }

        return $cree;
    }

    private const OUVERT = "r.status NOT IN ('terminee', 'annulee')";

    /* ---------- Clients ---------- */

    /** Pièce à fournir : relance à J+3 et J+7, puis l'équipe est alertée à J+14. */
    private function piecesManquantes(): int
    {
        $n = 0;
        foreach ($this->lignes("SELECT q.id, q.title, q.created_at, r.id AS request_id, r.reference, r.user_id, r.person_id
            FROM request_requirements q JOIN service_requests r ON r.id = q.request_id
            WHERE q.status = 'manquante' AND q.optional = 0 AND " . self::OUVERT . ' AND q.created_at <= ?', [$this->avant(72)]) as $p) {
            $dossier = ['id' => $p['request_id'], 'reference' => $p['reference'], 'user_id' => $p['user_id'], 'person_id' => $p['person_id']];
            $age = (int) floor(($this->now->getTimestamp() - strtotime($p['created_at'] . ' UTC')) / 86400);
            $etape = $age >= 7 ? 'r2' : 'r1';
            $n += $this->client($dossier, 'piece-a-deposer', 'Pièce à déposer : ' . $p['title'],
                'Cette pièce est attendue depuis ' . $age . ' jours pour votre dossier ' . $p['reference'] . '. Déposez-la dans votre espace pour ne pas retarder la démarche.',
                'piece:' . $p['id'] . ':' . $etape, $age >= 7 ? 'alerte' : 'action', 'Pièce à déposer', 'Déposer la pièce');
            if ($age >= $this->seuil('piece_equipe_jours', 14)) {
                $n += Notifications::notify(Notifications::responsables((int) $p['request_id'], ['admin', 'secretaire']), 'piece-bloquee',
                    'Pièce toujours manquante · ' . $p['reference'], '« ' . $p['title'] . ' » attendue depuis ' . $age . ' jours : relancez le client par téléphone.',
                    '/gestion/dossiers/' . $p['reference'] . '/#pieces-attendues', 'alerte', 'piece-equipe:' . $p['id']);
            }
        }

        return $n;
    }

    /** Pièce refusée non corrigée depuis 3 jours. */
    private function piecesACorriger(): int
    {
        $n = 0;
        foreach ($this->lignes("SELECT q.id, q.title, q.document_id, r.id AS request_id, r.reference, r.user_id, r.person_id,
                (SELECT MAX(d.created_at) FROM request_documents d WHERE d.id = q.document_id) AS depose
            FROM request_requirements q JOIN service_requests r ON r.id = q.request_id
            WHERE q.status = 'refusee' AND " . self::OUVERT) as $p) {
            if ($p['depose'] === null || $p['depose'] > $this->avant(72)) {
                continue;
            }
            $n += $this->client(['id' => $p['request_id'], 'reference' => $p['reference'], 'user_id' => $p['user_id'], 'person_id' => $p['person_id']],
                'piece-a-corriger', 'Pièce à corriger : ' . $p['title'], 'Votre conseiller attend une nouvelle version de cette pièce. Consultez le motif dans votre dossier.',
                'piece:' . $p['id'] . ':corr:' . $p['document_id'], 'alerte', 'Pièce à corriger', 'Voir la pièce');
        }

        return $n;
    }

    /** Pièce validée qui expire dans 30 jours, puis expirée : client et responsables. */
    private function piecesQuiExpirent(): int
    {
        $n = 0;
        $limite = (new DateTimeImmutable($this->today))->modify('+' . $this->seuil('expiration_jours', 30) . ' days')->format('Y-m-d');
        foreach ($this->lignes("SELECT q.id, q.title, q.expires_on, r.id AS request_id, r.reference, r.user_id, r.person_id
            FROM request_requirements q JOIN service_requests r ON r.id = q.request_id
            WHERE q.status = 'validee' AND q.expires_on IS NOT NULL AND q.expires_on <= ? AND " . self::OUVERT, [$limite]) as $p) {
            $expiree = $p['expires_on'] < $this->today;
            $dossier = ['id' => $p['request_id'], 'reference' => $p['reference'], 'user_id' => $p['user_id'], 'person_id' => $p['person_id']];
            $quand = date('d/m/Y', strtotime($p['expires_on']));
            $n += $this->client($dossier, 'piece-expire', ($expiree ? 'Pièce expirée : ' : 'Pièce bientôt expirée : ') . $p['title'],
                ($expiree ? 'Elle a expiré le ' : 'Elle expire le ') . $quand . ' : déposez une version à jour pour garder votre dossier complet.',
                'exp:' . $p['id'] . ':' . $p['expires_on'] . ($expiree ? ':x' : ''), $expiree ? 'alerte' : 'action', $expiree ? 'Pièce expirée' : 'Pièce à renouveler', 'Renouveler la pièce');
            $n += Notifications::notify(Notifications::responsables((int) $p['request_id'], ['admin']), 'piece-expire-equipe',
                ($expiree ? 'Pièce expirée · ' : 'Pièce bientôt expirée · ') . $p['reference'], '« ' . $p['title'] . ' » ' . ($expiree ? 'a expiré le ' : 'expire le ') . $quand . '.',
                '/gestion/dossiers/' . $p['reference'] . '/#pieces-attendues', $expiree ? 'alerte' : 'info', 'exp-equipe:' . $p['id'] . ':' . $p['expires_on'] . ($expiree ? ':x' : ''));
        }

        return $n;
    }

    /** Dossier en attente du client depuis 5 jours. */
    private function attenteClient(): int
    {
        $n = 0;
        foreach ($this->lignes("SELECT r.id, r.reference, r.user_id, r.person_id, r.updated_at FROM service_requests r
            WHERE r.status = 'attente-client' AND r.updated_at <= ?", [$this->avant(24 * $this->seuil('attente_client_jours', 5))]) as $r) {
            $n += $this->client($r, 'attente-client', 'Votre conseiller attend votre réponse',
                'Le dossier ' . $r['reference'] . ' attend des éléments de votre part : répondez depuis votre espace pour qu’il avance.',
                'attente:' . $r['id'] . ':' . substr($r['updated_at'], 0, 10), 'action', 'Votre réponse est attendue', 'Répondre');
        }

        return $n;
    }

    /** Échéance de paiement dans 3 jours, non encore couverte par les règlements. */
    private function echeancesPaiement(): int
    {
        $n = 0;
        $limite = (new DateTimeImmutable($this->today))->modify('+3 days')->format('Y-m-d');
        foreach ($this->lignes("SELECT i.id, i.due_date, i.amount, r.id AS request_id, r.reference, r.user_id, r.person_id,
                (SELECT COALESCE(SUM(j.amount), 0) FROM finance_installments j WHERE j.request_id = i.request_id AND j.due_date <= i.due_date) AS du,
                (SELECT COALESCE(SUM(p.amount), 0) FROM finance_payments p LEFT JOIN finance_cancellations c ON c.payment_id = p.id
                 WHERE p.request_id = i.request_id AND c.payment_id IS NULL) AS paye
            FROM finance_installments i JOIN service_requests r ON r.id = i.request_id
            WHERE i.due_date >= ? AND i.due_date <= ? AND " . self::OUVERT, [$this->today, $limite]) as $e) {
            if ((int) $e['paye'] >= (int) $e['du']) {
                continue;
            }
            $n += $this->client(['id' => $e['request_id'], 'reference' => $e['reference'], 'user_id' => $e['user_id'], 'person_id' => $e['person_id']],
                'echeance-paiement', 'Échéance de paiement le ' . date('d/m/Y', strtotime($e['due_date'])),
                'Montant restant attendu : ' . number_format((int) $e['du'] - (int) $e['paye'], 0, ',', ' ') . ' FCFA pour le dossier ' . $e['reference'] . '.',
                'inst:' . $e['id'] . ':j3', 'action', 'Échéance de paiement', 'Voir mon dossier');
        }

        return $n;
    }

    /** Montant échu non payé : client et comptables, une fois par semaine. */
    private function retardsPaiement(): int
    {
        $n = 0;
        $semaine = (new DateTimeImmutable($this->today))->format('o-W');
        foreach (\App\Models\CaseFinance::synthese($this->today, 'retard', '', 1000) as $l) {
            $dossier = $this->lignes('SELECT id, reference, user_id, person_id FROM service_requests WHERE reference = ?', [$l['reference']])[0] ?? null;
            if ($dossier === null) {
                continue;
            }
            $montant = number_format((int) $l['overdue'], 0, ',', ' ') . ' FCFA';
            $n += $this->client($dossier, 'paiement-retard', 'Paiement en retard', 'Un montant de ' . $montant . ' est échu sur le dossier ' . $l['reference'] . '. Contactez l’agence pour régulariser.',
                'retard:' . $dossier['id'] . ':' . $semaine, 'alerte', 'Paiement en retard', 'Voir mon dossier');
            $n += Notifications::notify(Notifications::staff(['comptable', 'admin']), 'paiement-retard-equipe', 'Paiement en retard · ' . $l['reference'],
                $l['first_name'] . ' ' . $l['last_name'] . ' : ' . $montant . ' échus.', '/gestion/dossiers/' . $l['reference'] . '/finance/', 'alerte', 'retard-equipe:' . $dossier['id'] . ':' . $semaine);
        }

        return $n;
    }

    /** Rendez-vous confirmé qui commence dans les 2 heures : client et responsable (la veille est déjà couverte). */
    private function rdvBientot(): int
    {
        $n = 0;
        foreach ($this->lignes("SELECT * FROM appointments WHERE status = 'confirme' AND starts_at_utc > ? AND starts_at_utc <= ?",
            [$this->now->format('Y-m-d H:i:s'), $this->now->modify('+2 hours')->format('Y-m-d H:i:s')]) as $rdv) {
            $heure = Appointment::local($rdv['starts_at_utc'], Appointment::zone($rdv['agency_id'] ? (int) $rdv['agency_id'] : null), 'H:i');
            $n += Notifications::notify(Notifications::clientDe($rdv['user_id'] ? (int) $rdv['user_id'] : null, $rdv['person_id'] ? (int) $rdv['person_id'] : null),
                'rdv-bientot', 'Votre rendez-vous à ' . $heure, (Appointment::MODES[$rdv['mode']] ?? '') . ' · ' . $rdv['reference'], '/mon-espace/demandes/#rdv-titre', 'action', 'rdv:' . $rdv['id'] . ':h2');
            if ($rdv['assigned_to']) {
                $n += Notifications::notify([(int) $rdv['assigned_to']], 'rdv-bientot-equipe', 'Rendez-vous à ' . $heure,
                    $rdv['first_name'] . ' ' . $rdv['last_name'] . ' · ' . (Appointment::MOTIVES[$rdv['motive']] ?? ''), '/gestion/rendez-vous/', 'action', 'rdv-equipe:' . $rdv['id'] . ':h2');
            }
        }

        return $n;
    }

    /* ---------- Équipe ---------- */

    private function rdvAConfirmer(): int
    {
        $n = 0;
        foreach ($this->lignes("SELECT reference, first_name, last_name FROM appointments WHERE status = 'demande' AND created_at <= ?", [$this->avant(24)]) as $rdv) {
            $n += Notifications::notify(Notifications::staff(['admin', 'secretaire']), 'rdv-en-attente', 'Rendez-vous toujours à confirmer',
                $rdv['first_name'] . ' ' . $rdv['last_name'] . ' attend depuis plus de 24 h (' . $rdv['reference'] . ').', '/gestion/rendez-vous/?statut=demande', 'alerte', 'rdv-attente:' . $rdv['reference']);
        }

        return $n;
    }

    /** Demande du site sans aucun responsable depuis 48 h. */
    private function dossiersNonPris(): int
    {
        $n = 0;
        foreach ($this->lignes("SELECT r.reference, r.first_name, r.last_name FROM service_requests r
            WHERE r.status = 'nouvelle' AND r.created_at <= ? AND NOT EXISTS (SELECT 1 FROM request_assignments a WHERE a.request_id = r.id)", [$this->avant(48)]) as $r) {
            $n += Notifications::notify(Notifications::staff(['admin', 'secretaire', 'conseiller']), 'dossier-non-pris', 'Demande sans responsable depuis 48 h',
                $r['first_name'] . ' ' . $r['last_name'] . ' · ' . $r['reference'] . ' : attribuez-la.', '/gestion/dossiers/' . $r['reference'] . '/', 'alerte', 'non-pris:' . $r['reference']);
        }

        return $n;
    }

    /** Dossier dans la file d'un poste depuis 48 h. */
    private function filesEnAttente(): int
    {
        $n = 0;
        foreach ($this->lignes('SELECT a.poste, r.reference, r.first_name, r.last_name FROM request_assignments a JOIN service_requests r ON r.id = a.request_id
            WHERE a.user_id IS NULL AND a.queued_at IS NOT NULL AND a.queued_at <= ? AND ' . self::OUVERT, [$this->avant(48)]) as $f) {
            $n += Notifications::notify(array_merge(Notifications::staff([$f['poste']]), Notifications::staff(['admin'])), 'file-en-attente',
                'Dossier à prendre depuis 48 h · ' . (Access::AFFECTATIONS[$f['poste']] ?? $f['poste']),
                $f['first_name'] . ' ' . $f['last_name'] . ' · ' . $f['reference'] . ' attend dans la file.', '/gestion/dossiers/?vue=a-prendre', 'alerte', 'file:' . $f['reference'] . ':' . $f['poste']);
        }

        return $n;
    }

    private function dossiersInactifs(): int
    {
        $n = 0;
        foreach ($this->lignes('SELECT r.id, r.reference, r.first_name, r.last_name, r.updated_at FROM service_requests r
            WHERE ' . self::OUVERT . " AND r.status <> 'attente-client' AND r.updated_at <= ?", [$this->avant(24 * $this->seuil('inactif_jours', 10))]) as $r) {
            $n += Notifications::notify(Notifications::responsables((int) $r['id'], ['admin']), 'dossier-inactif', 'Dossier sans activité · ' . $r['reference'],
                $r['first_name'] . ' ' . $r['last_name'] . ' : aucune mise à jour depuis le ' . date('d/m/Y', strtotime($r['updated_at'])) . '.',
                '/gestion/dossiers/' . $r['reference'] . '/', 'action', 'inactif:' . $r['id'] . ':' . substr($r['updated_at'], 0, 10));
        }

        return $n;
    }

    private function piecesAVerifier(): int
    {
        $n = 0;
        foreach ($this->lignes("SELECT q.id, q.title, q.document_id, r.id AS request_id, r.reference, d.created_at
            FROM request_requirements q JOIN service_requests r ON r.id = q.request_id JOIN request_documents d ON d.id = q.document_id
            WHERE q.status = 'deposee' AND d.created_at <= ? AND " . self::OUVERT, [$this->avant(48)]) as $p) {
            $n += Notifications::notify(Notifications::responsables((int) $p['request_id'], ['admin', 'secretaire']), 'piece-a-verifier',
                'Pièce à vérifier depuis 48 h · ' . $p['reference'], '« ' . $p['title'] . ' » attend votre validation.',
                '/gestion/dossiers/' . $p['reference'] . '/#pieces-attendues', 'alerte', 'verif:' . $p['id'] . ':' . $p['document_id']);
        }

        return $n;
    }

    private function tachesEnRetard(): int
    {
        $n = 0;
        foreach ($this->lignes('SELECT id, title, due_date, assigned_to FROM tasks WHERE done_at IS NULL AND due_date IS NOT NULL AND due_date < ?', [$this->today]) as $t) {
            $n += Notifications::notify([(int) $t['assigned_to']], 'tache-retard', 'Tâche en retard', '« ' . $t['title'] . ' » était prévue le ' . date('d/m/Y', strtotime($t['due_date'])) . '.',
                '/gestion/', 'action', 'tache:' . $t['id'] . ':retard');
        }

        return $n;
    }

    /** Relances du jour pour chaque commerciale (une notification par jour). */
    private function prospectsARappeler(): int
    {
        $n = 0;
        foreach ($this->lignes("SELECT assigned_to, COUNT(*) AS nombre FROM prospects WHERE assigned_to IS NOT NULL AND follow_up_on IS NOT NULL AND follow_up_on <= ?
            AND state NOT IN ('non-interesse', 'transmis') GROUP BY assigned_to", [$this->today]) as $p) {
            $n += Notifications::notify([(int) $p['assigned_to']], 'prospects-a-rappeler', $p['nombre'] . ' prospect(s) à rappeler aujourd’hui',
                'Vos relances du jour vous attendent.', '/gestion/prospects/?vue=relances', 'action', 'prospects:' . $this->today);
        }

        return $n;
    }

    private function emailsEnEchec(): int
    {
        $n = 0;
        foreach ($this->lignes("SELECT id, recipient, subject FROM mail_outbox WHERE status = 'echec' AND created_at >= ?", [$this->avant(24 * 7)]) as $m) {
            $n += Notifications::notify(Notifications::staff(['admin']), 'email-echec', 'E-mail non distribué',
                '« ' . mb_substr($m['subject'], 0, 80) . ' » à ' . $m['recipient'] . ' : vérifiez les réglages e-mail ou l’adresse.', '/gestion/e-mails/?statut=echec', 'alerte', 'mail-echec:' . $m['id']);
        }

        return $n;
    }

    private function contactsNonTraites(): int
    {
        $n = 0;
        foreach ($this->lignes("SELECT id, name FROM contact_messages WHERE status = 'nouveau' AND created_at <= ?", [$this->avant(24)]) as $c) {
            $n += Notifications::notify(Notifications::staff(['admin', 'secretaire']), 'contact-en-attente', 'Message de contact sans réponse',
                $c['name'] . ' attend une réponse depuis plus de 24 h.', '/gestion/messages/?statut=nouveau', 'alerte', 'contact:' . $c['id']);
        }

        return $n;
    }

    /** Résumé quotidien par e-mail pour chaque membre de l'équipe (à partir de 8 h, heure de l'agence), s'il a des points ouverts. */
    private function resumeQuotidien(): int
    {
        if ($this->now->setTimezone(Appointment::zone(null))->format('H') < (string) config('gestion.surveillance.resume_heure', '08')) {
            return 0;
        }
        $n = 0;
        $existe = $this->db->prepare('SELECT 1 FROM mail_outbox WHERE related = ? LIMIT 1');
        foreach ($this->lignes("SELECT u.id, u.email, u.first_name, u.last_name, COUNT(n.id) AS nombre FROM users u
            JOIN notifications n ON n.user_id = u.id AND n.read_at IS NULL AND n.level IN ('action', 'alerte') AND n.created_at >= ?
            WHERE u.active = 1 AND u.role <> 'client' GROUP BY u.id, u.email, u.first_name, u.last_name", [$this->avant(24)]) as $u) {
            $cle = 'resume:' . $u['id'] . ':' . $this->today;
            $existe->execute([$cle]);
            if ($existe->fetchColumn()) {
                continue;
            }
            $points = array_map(static fn (array $l): string => '• ' . $l['title'], $this->lignes("SELECT title FROM notifications WHERE user_id = ? AND read_at IS NULL
                AND level IN ('action', 'alerte') AND created_at >= ? ORDER BY level = 'alerte' DESC, id DESC LIMIT 12", [$u['id'], $this->avant(24)]));
            [$html, $texte] = $this->resumeCorps($u, $points);
            \App\Models\MailOutbox::queue('resume-quotidien', $u['email'], $u['first_name'] . ' ' . $u['last_name'], 'Vos points du jour · ' . $u['nombre'] . ' à traiter',
                $html, $texte, (string) config('mail.agency'), $cle);
            $n++;
        }

        return $n;
    }

    /** @return array{0: string, 1: string} HTML et texte du résumé */
    private function resumeCorps(array $u, array $points): array
    {
        $html = '<p>Bonjour ' . e($u['first_name']) . ',</p><p>Voici les points qui demandent votre attention :</p><p>' . implode('<br>', array_map('e', $points))
            . '</p><p><a href="' . e(absolute_url('/gestion/notifications/')) . '">Ouvrir mes notifications</a></p>';
        $texte = "Bonjour {$u['first_name']},\n\nVoici les points qui demandent votre attention :\n" . implode("\n", $points) . "\n\n" . absolute_url('/gestion/notifications/');

        return [$html, $texte];
    }
}
