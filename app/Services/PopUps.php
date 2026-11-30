<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Models\Appointment;
use App\Models\ServiceRequest;
use App\Models\Task;
use DateTimeImmutable;
use PDO;
use Throwable;

/**
 * Pop-ups d'accueil (docs/plan-push-et-pop-ups.md) : à la première page de la journée dans son espace, la personne
 * voit sa situation résumée en cartes, de la plus urgente à la plus légère. Tout est calculé ici, côté serveur, et
 * inclus dans la page : l'affichage est instantané.
 *
 * Carte : type (alerte, rappel, action, dossier, info, conseil, bienvenue, annonce, succes), ton (rouge, orange,
 * bleu, vert, violet), icone, etiquette, titre, texte, details (liste courte), avancement (0-100 ou null),
 * bouton [libellé, chemin interne] ou null.
 */
final class PopUps
{
    private const MAX = 7;
    private const SESSION = 'popups_vus';

    /** Cartes à montrer maintenant : une fois par jour et par compte, ou sur demande (?point-du-jour). */
    public static function aMontrer(?array $user): array
    {
        if ($user === null) {
            return [];
        }
        $cle = $user['id'] . ':' . gmdate('Y-m-d');
        $force = isset($_GET['point-du-jour']);
        if (!$force && Session::get(self::SESSION) === $cle) {
            return [];
        }
        Session::set(self::SESSION, $cle);
        try {
            return self::pour($user);
        } catch (Throwable $e) {
            error_log('[pop-ups] ' . $e->getMessage());

            return [];
        }
    }

    public static function pour(array $user): array
    {
        $cartes = $user['role'] === 'client' ? self::client($user) : self::equipe($user);

        return array_slice($cartes, 0, self::MAX);
    }

    /* ---------- Client ---------- */

    private static function client(array $user): array
    {
        $db = Database::connection();
        $id = (int) $user['id'];
        $today = gmdate('Y-m-d');
        $alertes = $rappels = $actions = $dossiers = [];

        $demandes = self::rows("SELECT r.id, r.reference, r.service, r.status, r.destination, r.updated_at,
                (SELECT COUNT(*) FROM request_requirements q WHERE q.request_id = r.id AND q.status <> 'non-demandee') AS total,
                (SELECT COUNT(*) FROM request_requirements q WHERE q.request_id = r.id AND q.status IN ('deposee', 'validee')) AS recues
            FROM service_requests r WHERE " . ServiceRequest::CLIENT_SCOPE . '
            ORDER BY r.status IN (\'terminee\', \'annulee\'), r.updated_at DESC', [$id, $id]);
        $ouvertes = array_values(array_filter($demandes, static fn (array $r): bool => !in_array($r['status'], ['terminee', 'annulee'], true)));
        $ids = array_map(static fn (array $r): int => (int) $r['id'], $ouvertes);
        $parId = array_column($ouvertes, null, 'id');

        if ($ids !== []) {
            $liste = implode(',', $ids);
            $pieces = self::rows("SELECT q.request_id, q.title, q.status, q.expires_on FROM request_requirements q
                WHERE q.request_id IN ({$liste}) AND (q.status = 'refusee' OR (q.status = 'manquante' AND q.optional = 0)
                OR (q.status = 'validee' AND q.expires_on IS NOT NULL AND q.expires_on <= ?)) ORDER BY q.id", [date('Y-m-d', strtotime('+30 days'))]);
            $aCorriger = array_values(array_filter($pieces, static fn (array $p): bool => $p['status'] === 'refusee'));
            $expirees = array_values(array_filter($pieces, static fn (array $p): bool => $p['status'] === 'validee'));
            $manquantes = array_values(array_filter($pieces, static fn (array $p): bool => $p['status'] === 'manquante'));

            if ($aCorriger !== []) {
                $ref = $parId[$aCorriger[0]['request_id']]['reference'];
                $alertes[] = self::carte('alerte', 'rouge', 'alert', 'À corriger', count($aCorriger) > 1 ? count($aCorriger) . ' pièces à corriger' : 'Une pièce à corriger',
                    'Votre conseiller a besoin d’une nouvelle version. Le motif est indiqué dans votre dossier.',
                    self::titres($aCorriger), ['Corriger maintenant', '/mon-espace/demandes/' . $ref . '/#pieces-attendues']);
            }
            if ($expirees !== []) {
                $p = $expirees[0];
                $expiree = $p['expires_on'] < $today;
                $alertes[] = self::carte($expiree ? 'alerte' : 'rappel', $expiree ? 'rouge' : 'orange', 'clock', $expiree ? 'Pièce expirée' : 'À renouveler',
                    $p['title'] . ($expiree ? ' a expiré' : ' expire bientôt'),
                    ($expiree ? 'Elle a expiré le ' : 'Elle expire le ') . date('d/m/Y', strtotime($p['expires_on'])) . ' : déposez une version à jour pour garder votre dossier complet.',
                    [], ['Renouveler la pièce', '/mon-espace/demandes/' . $parId[$p['request_id']]['reference'] . '/#pieces-attendues']);
            }
            if ($manquantes !== []) {
                $ref = $parId[$manquantes[0]['request_id']]['reference'];
                $actions[] = self::carte('action', 'orange', 'upload', 'À faire', count($manquantes) > 1 ? count($manquantes) . ' pièces à déposer' : 'Une pièce à déposer',
                    (count($manquantes) > 1 ? 'Déposez-les' : 'Déposez-la') . ' dans votre espace : photo ou PDF, plusieurs fichiers à la fois si besoin.',
                    self::titres($manquantes), ['Déposer mes pièces', '/mon-espace/demandes/' . $ref . '/#pieces-attendues']);
            }

            foreach (self::rows("SELECT i.request_id, i.due_date,
                    (SELECT COALESCE(SUM(j.amount), 0) FROM finance_installments j WHERE j.request_id = i.request_id AND j.due_date <= i.due_date) AS du,
                    (SELECT COALESCE(SUM(p.amount), 0) FROM finance_payments p LEFT JOIN finance_cancellations c ON c.payment_id = p.id
                     WHERE p.request_id = i.request_id AND c.payment_id IS NULL) AS paye
                FROM finance_installments i WHERE i.request_id IN ({$liste}) AND i.due_date <= ? ORDER BY i.due_date", [date('Y-m-d', strtotime('+7 days'))]) as $e) {
                $reste = (int) $e['du'] - (int) $e['paye'];
                if ($reste <= 0) {
                    continue;
                }
                $retard = $e['due_date'] < $today;
                $carte = self::carte($retard ? 'alerte' : 'rappel', $retard ? 'rouge' : 'orange', 'wallet', $retard ? 'Paiement en retard' : 'Échéance proche',
                    number_format($reste, 0, ',', ' ') . ' FCFA ' . ($retard ? 'à régulariser' : 'attendus le ' . date('d/m/Y', strtotime($e['due_date']))),
                    ($retard ? 'Échéance du ' . date('d/m/Y', strtotime($e['due_date'])) . ' dépassée. ' : '') . 'Dossier ' . $parId[$e['request_id']]['reference'] . ' : contactez l’agence pour toute question.',
                    [], ['Voir mon dossier', '/mon-espace/demandes/' . $parId[$e['request_id']]['reference'] . '/']);
                $retard ? $alertes[] = $carte : $rappels[] = $carte;
                break;
            }

            foreach ($ouvertes as $r) {
                if ($r['status'] === 'attente-client') {
                    $actions[] = self::carte('action', 'violet', 'chat', 'Réponse attendue', 'Votre conseiller attend votre réponse',
                        'Le dossier ' . $r['reference'] . ' avance dès que vous répondez. Un message ou un document suffit.', [],
                        ['Répondre', '/mon-espace/demandes/' . $r['reference'] . '/#repondre-titre']);
                }
            }
            foreach (array_slice($ouvertes, 0, 2) as $r) {
                $service = ServiceRequest::service((string) $r['service']);
                $ratio = (int) $r['total'] > 0 ? (int) $r['recues'] / (int) $r['total'] : 0;
                $avancement = (int) round(match ($r['status']) {
                    'nouvelle' => 10 + 20 * $ratio,
                    default => 35 + 55 * $ratio,
                });
                $details = ['Statut : ' . ServiceRequest::statusLabel((string) $r['status'])];
                if ((int) $r['total'] > 0) {
                    $details[] = 'Pièces reçues : ' . $r['recues'] . ' sur ' . $r['total'];
                }
                if (!empty($r['destination'])) {
                    $details[] = 'Destination : ' . $r['destination'];
                }
                $details[] = 'Dernière mise à jour : ' . date('d/m/Y', strtotime($r['updated_at']));
                $dossiers[] = self::carte('dossier', 'bleu', 'folder', 'Mon dossier · ' . $r['reference'], $service['title'] ?? 'Votre dossier',
                    $r['status'] === 'nouvelle' ? 'Votre demande est reçue : un conseiller la prend en charge très vite.' : 'Votre dossier progresse. Voici où il en est aujourd’hui.',
                    $details, ['Ouvrir le dossier', '/mon-espace/demandes/' . $r['reference'] . '/'], $avancement);
            }
        }

        $maintenant = gmdate('Y-m-d H:i:s');
        $limite = gmdate('Y-m-d H:i:s', strtotime('+7 days'));
        foreach (Appointment::forUser($id) as $rdv) {
            $debut = $rdv['starts_at_utc'] ?? null;
            if ($rdv['status'] === 'confirme' && $debut !== null && $debut >= $maintenant && $debut <= $limite) {
                $zone = Appointment::zone($rdv['agency_id'] ? (int) $rdv['agency_id'] : null);
                $quand = Appointment::local($debut, $zone, 'Y-m-d') === Appointment::local($maintenant, $zone, 'Y-m-d') ? 'aujourd’hui' : 'le ' . Appointment::local($debut, $zone, 'd/m/Y');
                $rappels[] = self::carte('rappel', 'vert', 'calendar', 'Rendez-vous', 'Rendez-vous ' . $quand . ' à ' . Appointment::local($debut, $zone, 'H:i'),
                    (Appointment::MODES[$rdv['mode']] ?? 'Entretien') . ' · ' . (Appointment::MOTIVES[$rdv['motive']] ?? 'Accompagnement') . '. Préparez vos questions et vos documents.',
                    ['Référence : ' . $rdv['reference']], ['Voir mes rendez-vous', '/mon-espace/demandes/#rdv-titre']);
                break;
            }
        }

        $cartes = array_merge($alertes, $rappels, $actions, $dossiers);
        $nonLues = (int) self::valeur('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$id]);
        if ($nonLues > 0) {
            $cartes[] = self::carte('info', 'bleu', 'bell', 'Notifications', $nonLues > 1 ? $nonLues . ' notifications non lues' : 'Une notification non lue',
                'Retrouvez tout ce qui a changé depuis votre dernière visite.', [], ['Voir mes notifications', '/mon-espace/notifications/']);
        }
        if ($demandes === []) {
            array_unshift($cartes, self::carte('bienvenue', 'bleu', 'sparkle', 'Bienvenue', 'Bienvenue ' . $user['first_name'] . ' !',
                'Votre espace Taysir est prêt. Lancez votre première démarche ou prenez rendez-vous avec un conseiller : nous vous accompagnons à chaque étape.',
                ['Admission, visa, logement, billet d’avion…', 'Suivi en temps réel de votre dossier', 'Dépôt de documents en ligne'], ['Lancer une démarche', '/mon-espace/demandes/#nouvelle-titre']));
        }
        $cartes = array_merge($cartes, self::annonces('clients'));
        $cartes[] = self::conseil('clients', $ouvertes[0]['service'] ?? 'general', $id);

        return $cartes;
    }

    /* ---------- Équipe ---------- */

    private static function equipe(array $user): array
    {
        $alertes = $journee = $infos = [];
        $id = (int) $user['id'];
        $compteurs = Coquille::compteurs($user);

        if (Access::peut($user, 'rendez-vous')) {
            $zone = Appointment::zone(isset($user['agency_id']) ? (int) $user['agency_id'] : null);
            $jour = new DateTimeImmutable('today', $zone);
            $utc = new \DateTimeZone('UTC');
            $rdv = Appointment::calendar($user, $jour->setTimezone($utc)->format('Y-m-d H:i:s'), $jour->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s'));
            if ($rdv !== []) {
                $journee[] = self::carte('rappel', 'vert', 'calendar', 'Aujourd’hui', count($rdv) > 1 ? count($rdv) . ' rendez-vous aujourd’hui' : 'Un rendez-vous aujourd’hui',
                    'Votre agenda du jour, dans l’ordre.', array_map(static fn (array $a): string => Appointment::local($a['starts_at_utc'], $zone, 'H:i') . ' · '
                        . $a['first_name'] . ' ' . $a['last_name'] . ' · ' . (Appointment::MOTIVES[$a['motive']] ?? ''), array_slice($rdv, 0, 4)), ['Ouvrir l’agenda', '/gestion/rendez-vous/']);
            }
            if (($compteurs['rendez-vous'] ?? 0) > 0) {
                $n = $compteurs['rendez-vous'];
                $alertes[] = self::carte('action', 'orange', 'clock', 'À confirmer', $n > 1 ? $n . ' demandes de rendez-vous' : 'Une demande de rendez-vous',
                    'Confirmez-les dans la journée : un rendez-vous confirmé vite réduit les absences.', [], ['Confirmer', '/gestion/rendez-vous/?statut=demande']);
            }
        }

        if (Access::peut($user, 'dossiers')) {
            $affectable = array_intersect(Access::postes($user), array_keys(Access::AFFECTATIONS)) !== [];
            $aPrendre = $affectable ? ServiceRequest::searchScoped($user, null, null, 'a-prendre', 50) : [];
            if ($aPrendre !== []) {
                $alertes[] = self::carte('action', 'orange', 'queue', 'File d’attente', count($aPrendre) > 1 ? count($aPrendre) . ' dossiers à prendre' : 'Un dossier à prendre',
                    'Ils attendent un responsable à votre poste.', array_map(static fn (array $r): string => $r['reference'] . ' · ' . $r['first_name'] . ' ' . $r['last_name'], array_slice($aPrendre, 0, 4)),
                    ['Prendre un dossier', '/gestion/dossiers/?vue=a-prendre']);
            }
            [$perimetre, $params] = Access::perimetre($user, 'r');
            $verifier = self::rows("SELECT r.reference, q.title FROM request_requirements q JOIN service_requests r ON r.id = q.request_id
                WHERE q.status = 'deposee' AND r.status NOT IN ('terminee', 'annulee') AND {$perimetre} ORDER BY q.id LIMIT 30", $params);
            if ($verifier !== []) {
                $journee[] = self::carte('action', 'violet', 'check', 'À vérifier', count($verifier) > 1 ? count($verifier) . ' pièces déposées à vérifier' : 'Une pièce déposée à vérifier',
                    'Validez ou demandez une correction : le client est prévenu aussitôt.', array_map(static fn (array $p): string => $p['reference'] . ' · ' . $p['title'], array_slice($verifier, 0, 4)),
                    ['Voir les dossiers', '/gestion/dossiers/' . $verifier[0]['reference'] . '/#pieces-attendues']);
            }
        }

        $today = gmdate('Y-m-d');
        $taches = array_values(array_filter(Task::forStaff($user), static fn (array $t): bool => $t['done_at'] === null && $t['due_date'] !== null && $t['due_date'] <= $today
            && (int) $t['assigned_to'] === (int) $user['id']));
        if ($taches !== []) {
            $retard = count(array_filter($taches, static fn (array $t): bool => $t['due_date'] < $today));
            $carte = self::carte($retard > 0 ? 'alerte' : 'rappel', $retard > 0 ? 'rouge' : 'orange', 'flag', 'Mes tâches',
                count($taches) . ' tâche' . (count($taches) > 1 ? 's' : '') . ' pour aujourd’hui' . ($retard > 0 ? ' (' . $retard . ' en retard)' : ''),
                'Cochez-les dès qu’elles sont faites.', array_map(static fn (array $t): string => $t['title'] . ($t['due_date'] < $today ? ' · prévue le ' . date('d/m', strtotime($t['due_date'])) : ''), array_slice($taches, 0, 4)),
                ['Voir ma journée', '/gestion/']);
            $retard > 0 ? $alertes[] = $carte : $journee[] = $carte;
        }

        if (($compteurs['prospects'] ?? 0) > 0) {
            $n = $compteurs['prospects'];
            $journee[] = $user['role'] === 'commerciale'
                ? self::carte('rappel', 'orange', 'phone', 'Relances', $n . ' prospect' . ($n > 1 ? 's' : '') . ' à rappeler', 'Vos relances du jour vous attendent.', [], ['Ouvrir mes relances', '/gestion/prospects/?vue=relances'])
                : self::carte('action', 'bleu', 'target', 'Prospects', $n . ' prospect' . ($n > 1 ? 's' : '') . ' à attribuer', 'Attribuez-les aux commerciales pour un premier appel rapide.', [], ['Attribuer', '/gestion/prospects/?vue=libres']);
        }
        if (Access::peut($user, 'finance')) {
            $retards = \App\Models\CaseFinance::synthese($today, 'retard', '', 1000);
            if ($retards !== []) {
                $total = array_sum(array_map(static fn (array $l): int => (int) $l['overdue'], $retards));
                $alertes[] = self::carte('alerte', 'rouge', 'wallet', 'Paiements', count($retards) . ' dossier' . (count($retards) > 1 ? 's' : '') . ' en retard de paiement',
                    number_format($total, 0, ',', ' ') . ' FCFA échus au total.', array_map(static fn (array $l): string => $l['reference'] . ' · ' . number_format((int) $l['overdue'], 0, ',', ' ') . ' FCFA', array_slice($retards, 0, 4)),
                    ['Ouvrir la finance', '/gestion/finance/?vue=retard']);
            }
        }
        if (($compteurs['messages'] ?? 0) > 0) {
            $n = $compteurs['messages'];
            $journee[] = self::carte('action', 'bleu', 'inbox', 'Messages', $n . ' message' . ($n > 1 ? 's' : '') . ' de contact sans réponse', 'Un premier contact rapide fait souvent un nouveau client.', [], ['Répondre', '/gestion/messages/?statut=nouveau']);
        }
        if (($compteurs['e-mails'] ?? 0) > 0) {
            $alertes[] = self::carte('alerte', 'rouge', 'send', 'E-mails', $compteurs['e-mails'] . ' e-mail(s) non distribué(s)', 'Vérifiez les réglages SMTP ou l’adresse du destinataire.', [], ['Voir les e-mails', '/gestion/e-mails/?statut=echec']);
        }

        $nonLues = self::rows("SELECT title FROM notifications WHERE user_id = ? AND read_at IS NULL AND level = 'alerte' ORDER BY id DESC LIMIT 4", [$id]);
        $totalNonLues = (int) self::valeur('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$id]);
        if ($totalNonLues > 0) {
            $infos[] = self::carte('info', 'bleu', 'bell', 'Notifications', $totalNonLues . ' notification' . ($totalNonLues > 1 ? 's' : '') . ' non lue' . ($totalNonLues > 1 ? 's' : ''),
                $nonLues !== [] ? 'Dont ces alertes :' : 'Tout ce qui a changé depuis votre dernier passage.', array_column($nonLues, 'title'), ['Voir mes notifications', '/gestion/notifications/']);
        }

        $cartes = array_merge($alertes, $journee, $infos);
        if ($cartes === []) {
            $cartes[] = self::carte('succes', 'vert', 'check', 'Tout est à jour', 'Bonjour ' . $user['first_name'] . ', rien d’urgent ce matin',
                'Aucune alerte ni tâche en attente sur votre périmètre. Belle journée !', [], ['Ouvrir ma journée', '/gestion/']);
        } else {
            array_unshift($cartes, self::carte('bienvenue', 'bleu', 'sun', 'Votre point du jour', 'Bonjour ' . $user['first_name'] . ' !',
                'Voici ce qui demande votre attention aujourd’hui, du plus urgent au plus léger.', array_map(static fn (array $c): string => $c['titre'], array_slice($cartes, 0, 5)), null));
        }
        $cartes = array_merge($cartes, self::annonces('equipe'));
        $cartes[] = self::conseil('equipe', (string) $user['role'], $id);

        return $cartes;
    }

    /* ---------- Modèles de l'administrateur et conseils ---------- */

    private static function annonces(string $public): array
    {
        $tons = ['info' => ['bleu', 'megaphone', 'Annonce'], 'conseil' => ['violet', 'bulb', 'Conseil'], 'succes' => ['vert', 'sparkle', 'Bonne nouvelle'], 'attention' => ['orange', 'alert', 'Important']];
        $today = date('Y-m-d');

        return array_map(static function (array $m) use ($tons): array {
            [$ton, $icone, $etiquette] = $tons[$m['tone']] ?? $tons['info'];
            $bouton = $m['button_label'] && $m['button_url'] ? [$m['button_label'], $m['button_url']] : null;

            return self::carte('annonce', $ton, $icone, $etiquette, $m['title'], $m['body'], [], $bouton);
        }, self::rows("SELECT * FROM popup_messages WHERE active = 1 AND audience IN (?, 'tous')
            AND (starts_on IS NULL OR starts_on <= ?) AND (ends_on IS NULL OR ends_on >= ?) ORDER BY id DESC LIMIT 3", [$public, $today, $today]));
    }

    private static function conseil(string $public, string $contexte, int $userId): array
    {
        $liste = config('pop-ups.' . $public . '.' . $contexte) ?: config('pop-ups.' . $public . '.general') ?: [['Bonne journée', '']];
        [$titre, $texte] = $liste[((int) date('z') + $userId) % count($liste)];

        return self::carte('conseil', 'violet', 'bulb', $public === 'clients' ? 'Conseil d’expert' : 'Conseil du jour', $titre, $texte, [], null);
    }

    /* ---------- Outils ---------- */

    private static function carte(string $type, string $ton, string $icone, string $etiquette, string $titre, string $texte, array $details, ?array $bouton, ?int $avancement = null): array
    {
        if ($bouton !== null && (!str_starts_with($bouton[1], '/') || str_starts_with($bouton[1], '//'))) {
            $bouton = null;
        }

        return ['type' => $type, 'ton' => $ton, 'icone' => $icone, 'etiquette' => $etiquette, 'titre' => $titre, 'texte' => $texte,
            'details' => array_values($details), 'bouton' => $bouton, 'avancement' => $avancement === null ? null : max(0, min(100, $avancement))];
    }

    private static function titres(array $pieces): array
    {
        $titres = array_map(static fn (array $p): string => $p['title'], array_slice($pieces, 0, 4));
        if (count($pieces) > 4) {
            $titres[] = 'et ' . (count($pieces) - 4) . ' autre(s)';
        }

        return $titres;
    }

    private static function rows(string $sql, array $params = []): array
    {
        $s = Database::connection()->prepare($sql);
        $s->execute($params);

        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function valeur(string $sql, array $params): mixed
    {
        $s = Database::connection()->prepare($sql);
        $s->execute($params);

        return $s->fetchColumn();
    }
}
