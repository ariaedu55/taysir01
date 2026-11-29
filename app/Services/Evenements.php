<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use App\Models\ServiceRequest;
use Throwable;

/**
 * Événements de la plateforme → notifications (application + push). Une méthode par événement : quoi dire, à qui,
 * avec quel niveau (info, action, alerte) et où mène le clic. Les e-mails restent envoyés par Notifier.
 * Appelé depuis Notifier (événements qui envoient déjà un e-mail) et depuis les contrôleurs (les autres).
 * Jamais bloquant : une erreur est journalisée et l'action continue.
 */
final class Evenements
{
    private const POSTES_ACCUEIL = ['admin', 'secretaire'];

    /* ---------- Dossiers ---------- */

    public static function demandeRecue(array $request): void
    {
        self::sur(static function () use ($request): void {
            $service = self::service($request);
            $pieces = self::nombrePieces((int) $request['id']);
            Notifications::notify(Notifications::clients($request), 'demande-recue', 'Demande reçue : ' . $service,
                'Votre demande ' . $request['reference'] . ' est enregistrée.' . ($pieces > 0 ? ' ' . $pieces . ' pièce(s) à déposer dans votre espace.' : ' Un conseiller l’étudie.'),
                self::client($request), $pieces > 0 ? 'action' : 'info');
            Notifications::notify(Notifications::staff(['admin', 'secretaire', 'conseiller']), 'nouvelle-demande', 'Nouvelle demande : ' . $service,
                $request['first_name'] . ' ' . $request['last_name'] . ' · ' . $request['reference'] . ($request['destination'] ? ' · ' . $request['destination'] : ''),
                self::equipe($request), 'action');
        });
    }

    public static function demandeMiseAJour(array $request, string $statut, bool $message): void
    {
        self::sur(static function () use ($request, $statut, $message): void {
            $change = $statut !== $request['status'];
            if (!$change && !$message) {
                return;
            }
            $attente = $statut === 'attente-client';
            Notifications::notify(Notifications::clients($request), 'dossier-avance',
                $change ? self::service($request) . ' : ' . ServiceRequest::statusLabel($statut) : 'Nouveau message de votre conseiller',
                $attente ? 'Votre conseiller attend des éléments de votre part sur ' . $request['reference'] . '.' : 'Votre dossier ' . $request['reference'] . ' a avancé : consultez-le dans votre espace.',
                self::client($request), $attente ? 'action' : 'info');
        });
    }

    public static function clientARepondu(array $request, int $documents): void
    {
        self::sur(static fn () => Notifications::notify(Notifications::responsables((int) $request['id'], self::POSTES_ACCUEIL), 'client-repond',
            'Le client a répondu · ' . $request['reference'],
            $request['first_name'] . ' ' . $request['last_name'] . ($documents > 0 ? ' a joint ' . $documents . ' document(s).' : ' a envoyé un message.'),
            self::equipe($request), 'action'));
    }

    public static function dossierAttribue(array $request, array $responsable, string $par): void
    {
        self::sur(static fn () => Notifications::notify([(int) $responsable['id']], 'dossier-attribue', 'Dossier attribué · ' . $request['reference'],
            $par . ' vous a confié le dossier de ' . $request['first_name'] . ' ' . $request['last_name'] . ' (' . self::service($request) . ').',
            self::equipe($request), 'action'));
    }

    /* ---------- Pièces ---------- */

    public static function pieceDemandee(int $requestId, string $titre): void
    {
        self::sur(static function () use ($requestId, $titre): void {
            $request = ServiceRequest::find($requestId);
            if ($request !== null) {
                Notifications::notify(Notifications::clients($request), 'piece-demandee', 'Pièce demandée : ' . $titre,
                    'Votre conseiller a besoin de cette pièce pour le dossier ' . $request['reference'] . '. Déposez-la dans votre espace.', self::client($request), 'action');
            }
        });
    }

    public static function pieceExaminee(int $requestId, int $requirementId, string $decision): void
    {
        self::sur(static function () use ($requestId, $requirementId, $decision): void {
            $request = ServiceRequest::find($requestId);
            $titre = self::titrePiece($requirementId);
            if ($request === null) {
                return;
            }
            $refusee = $decision === 'refusee';
            Notifications::notify(Notifications::clients($request), 'piece-' . $decision, ($refusee ? 'Pièce à corriger : ' : 'Pièce validée : ') . $titre,
                $refusee ? 'Votre conseiller vous indique ce qui est à corriger. Déposez une nouvelle version.' : 'Votre pièce est validée pour le dossier ' . $request['reference'] . '.',
                self::client($request), $refusee ? 'alerte' : 'info');
        });
    }

    public static function pieceDeposee(array $request, int $requirementId, int $fichiers): void
    {
        self::sur(static fn () => Notifications::notify(Notifications::responsables((int) $request['id'], self::POSTES_ACCUEIL), 'piece-deposee',
            'Pièce à vérifier · ' . $request['reference'], '« ' . self::titrePiece($requirementId) . ' » déposée par ' . $request['first_name'] . ' ' . $request['last_name']
            . ($fichiers > 1 ? ' (' . $fichiers . ' fichiers)' : '') . '.', self::equipe($request) . '#pieces-attendues', 'action'));
    }

    /* ---------- Rendez-vous ---------- */

    public static function rdvDemande(array $rdv): void
    {
        self::sur(static function () use ($rdv): void {
            Notifications::notify(Notifications::staff(self::POSTES_ACCUEIL), 'rdv-a-confirmer', 'Rendez-vous à confirmer',
                $rdv['first_name'] . ' ' . $rdv['last_name'] . ' · ' . (Appointment::MOTIVES[$rdv['motive']] ?? '') . ' · ' . $rdv['reference'],
                '/gestion/rendez-vous/?statut=demande', 'action', 'rdv-demande:' . $rdv['reference']);
            Notifications::notify(Notifications::clientDe(isset($rdv['user_id']) ? (int) $rdv['user_id'] : null, isset($rdv['person_id']) ? (int) $rdv['person_id'] : null),
                'rdv-demande', 'Rendez-vous demandé', 'Un conseiller vous contacte pour confirmer l’heure (' . $rdv['reference'] . ').', '/mon-espace/demandes/#rdv-titre');
        });
    }

    /** confirme, deplace, annule, rappel (la veille) : client et responsable du rendez-vous. */
    public static function rdvClient(array $rdv, string $quoi): void
    {
        self::sur(static function () use ($rdv, $quoi): void {
            $agence = isset($rdv['agency_id']) ? (int) $rdv['agency_id'] : null;
            $debut = ($rdv['starts_at_utc'] ?? null) ?: ($rdv['scheduled_at'] ?? null);
            $quand = $debut ? Appointment::local($debut, Appointment::zone($agence), 'd/m/Y à H:i') : '';
            [$titre, $niveau] = match ($quoi) {
                'confirme' => ['Rendez-vous confirmé', 'info'],
                'deplace' => ['Rendez-vous déplacé', 'action'],
                'annule' => ['Rendez-vous annulé', 'alerte'],
                default => ['Rappel : rendez-vous demain', 'action'],
            };
            $client = Notifications::clientDe(isset($rdv['user_id']) ? (int) $rdv['user_id'] : null, isset($rdv['person_id']) ? (int) $rdv['person_id'] : null);
            Notifications::notify($client, 'rdv-' . $quoi, $titre, ($quand !== '' ? 'Le ' . $quand . ' · ' : '') . (Appointment::MODES[$rdv['mode']] ?? '') . ' · ' . $rdv['reference'],
                '/mon-espace/demandes/#rdv-titre', $niveau, $quoi === 'rappel' ? 'rdv:' . $rdv['id'] . ':j1' : null);
            if (!empty($rdv['assigned_to']) && $quoi !== 'annule') {
                Notifications::notify([(int) $rdv['assigned_to']], 'rdv-equipe-' . $quoi, $quoi === 'rappel' ? 'Demain : rendez-vous' : $titre,
                    $rdv['first_name'] . ' ' . $rdv['last_name'] . ($quand !== '' ? ' · ' . $quand : '') . ' · ' . $rdv['reference'],
                    '/gestion/rendez-vous/', 'info', $quoi === 'rappel' ? 'rdv-equipe:' . $rdv['id'] . ':j1' : null);
            }
        });
    }

    /* ---------- Autres ---------- */

    public static function compteRendu(int $personId): void
    {
        self::sur(static fn () => Notifications::notify(Notifications::clientDe(null, $personId), 'compte-rendu', 'Nouveau compte rendu',
            'Votre conseiller a partagé un compte rendu avec vous.', '/mon-espace/#comptes-rendus'));
    }

    public static function echeanceDossier(string $reference, int $userId, string $date): void
    {
        self::sur(static function () use ($reference, $userId, $date): void {
            $role = \App\Core\Database::connection()->prepare('SELECT role FROM users WHERE id = ?');
            $role->execute([$userId]);
            $client = $role->fetchColumn() === 'client';
            Notifications::notify([$userId], 'echeance', 'Échéance demain · ' . $reference,
                ($client ? 'Une échéance de votre dossier' : 'Une échéance du dossier') . ' est prévue le ' . date('d/m/Y', strtotime($date)) . '.',
                ($client ? '/mon-espace/demandes/' : '/gestion/dossiers/') . $reference . '/', 'action', 'echeance:' . $reference . ':' . $date);
        });
    }

    public static function contactRecu(array $message): void
    {
        self::sur(static fn () => Notifications::notify(Notifications::staff(self::POSTES_ACCUEIL), 'contact', 'Nouveau message de contact',
            $message['name'] . ' · ' . mb_substr((string) $message['message'], 0, 120), '/gestion/messages/?statut=nouveau', 'action'));
    }

    public static function tacheConfiee(string $titre, int $responsable, int $auteur, string $par): void
    {
        if ($responsable === $auteur) {
            return;
        }
        self::sur(static fn () => Notifications::notify([$responsable], 'tache', 'Nouvelle tâche', $par . ' vous a confié : « ' . $titre . ' ».', '/gestion/', 'action'));
    }

    public static function prospectsAttribues(int $commerciale, int $nombre): void
    {
        self::sur(static fn () => Notifications::notify([$commerciale], 'prospects', $nombre . ' prospect(s) attribué(s)',
            'De nouveaux prospects vous sont confiés : planifiez vos appels.', '/gestion/prospects/?vue=relances', 'action'));
    }

    public static function reglement(int $requestId, string $recu): void
    {
        self::sur(static function () use ($requestId, $recu): void {
            $request = ServiceRequest::find($requestId);
            if ($request !== null) {
                Notifications::notify(Notifications::clients($request), 'reglement', 'Règlement enregistré',
                    'Votre reçu ' . $recu . ' est disponible dans votre dossier ' . $request['reference'] . '.', self::client($request));
            }
        });
    }

    /* ---------- Outils ---------- */

    private static function sur(callable $action): void
    {
        try {
            $action();
        } catch (Throwable $exception) {
            error_log('Événement de notification ignoré : ' . $exception->getMessage());
        }
    }

    private static function service(array $request): string
    {
        return ServiceRequest::service($request['service'])['short'] ?? 'Demande';
    }

    private static function client(array $request): string
    {
        return '/mon-espace/demandes/' . $request['reference'] . '/';
    }

    private static function equipe(array $request): string
    {
        return '/gestion/dossiers/' . $request['reference'] . '/';
    }

    private static function nombrePieces(int $requestId): int
    {
        $s = \App\Core\Database::connection()->prepare("SELECT COUNT(*) FROM request_requirements WHERE request_id = ? AND status = 'manquante'");
        $s->execute([$requestId]);

        return (int) $s->fetchColumn();
    }

    private static function titrePiece(int $requirementId): string
    {
        $s = \App\Core\Database::connection()->prepare('SELECT title FROM request_requirements WHERE id = ?');
        $s->execute([$requirementId]);

        return (string) ($s->fetchColumn() ?: 'Pièce');
    }
}
