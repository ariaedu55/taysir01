<?php

declare(strict_types=1);

namespace App\Services\Assistant;

use App\Core\Database;
use App\Models\Appointment;
use App\Models\Assignment;
use App\Models\CaseFinance;
use App\Models\ContactMessage;
use App\Models\MailOutbox;
use App\Models\Person;
use App\Models\Prospect;
use App\Models\RequestRequirement;
use App\Models\ServiceRequest;
use App\Models\Task;
use App\Services\Access;
use App\Services\Notifications;

final class WorkspaceAnswers
{
    private const REFERENCE = '/\b(?:TAY|RDV)-[A-Z0-9]{3,12}-[A-Z0-9]{1,12}\b/i';

    private const GUIDES = [
        'dossiers' => ['affect|transmet|traiter|ouvrir un dossier|clotur|fermer|termin|statut|piece|valider|refuser', 'Dans **Demandes (dossiers)**, ouvrez le dossier :

- **Pièces attendues** : demandez une pièce, puis **Valider** ou **Refuser** avec un motif que le client lira ;
- **Traiter le dossier** : changez le statut (choisissez **Terminée** pour clôturer) et ajoutez une note, visible du client si vous cochez la case ;
- **Affectation** : transmettez au poste suivant (conseiller, orientation, traitement).

Les pièces déposées par les clients sont regroupées dans **Service traitement → Pièces à vérifier**.'],
        'visiteurs' => ['visiteur|accueil|file d.attente|recevoir', 'Dans **Visiteurs → Liste des visiteurs**, ouvrez la visite : **Recevoir** quand l’entretien commence, **Terminer la visite** à la fin, puis rattachez-la à la bonne fiche client.'],
        'rendez-vous' => ['rendez[ -]?vous|agenda', 'Ouvrez **Rendez-vous** pour consulter votre agenda et le statut des demandes. La fiche d’un rendez-vous présente les options disponibles pour votre poste.'],
        'equipe' => ['equipe|collaborateur|inviter|mission|\brole', 'Dans **Équipe**, consultez les comptes, leurs postes et les missions qui complètent leurs droits. L’administrateur peut y inviter un membre.'],
        'prospects' => ['prospect|relanc|campagne', 'Dans **Prospection**, consultez les campagnes et filtrez vos prospects par état. Ouvrez une fiche pour lire son suivi et la date de relance.'],
        'personnes' => ['personne|fiche client', 'Dans **Personnes**, recherchez la fiche dans votre périmètre. Ouvrez-la pour retrouver les dossiers associés auxquels vous avez accès.'],
        'finance' => ['finance|devis|paiement|facture|depense', 'Dans **Finance**, consultez les devis, les soldes et les dépenses. Pour vérifier un dossier précis ici, indiquez sa référence TAY.'],
        'exports' => ['export|csv', 'Dans **Exports**, sélectionnez le type d’export accessible à votre poste, puis les filtres proposés.'],
        'journal' => ['journal|audit|tracabilite', 'Dans **Paramètres**, ouvrez le journal pour consulter les événements enregistrés par la plateforme.'],
        'modeles' => ['modele|procedure', 'Dans **Paramètres**, ouvrez **Modèles de procédure** pour consulter les modèles et les étapes configurés pour les dossiers.'],
        'pilotage' => ['pilotage|indicateur|statistique', 'Dans **Pilotage**, consultez les indicateurs et utilisez les filtres proposés pour choisir votre période.'],
    ];

    public static function suggestions(array $actor): array
    {
        return Access::isStaff($actor)
            ? ['Quels modules puis-je consulter ?', 'Quelles tâches restent à faire ?', 'Combien de dossiers sont dans mon périmètre ?']
            : ['Où en sont mes dossiers ?', 'Quels sont mes rendez-vous ?', 'Comment déposer une pièce demandée ?'];
    }

    public static function answer(array $actor, string $question, array $history): string
    {
        $staff = Access::isStaff($actor);
        $topic = mb_strtolower($question);
        $topic = strtr($topic, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'ô' => 'o', 'î' => 'i', 'ç' => 'c', 'û' => 'u']);
        preg_match(self::REFERENCE, $question, $reference);
        if (!$reference && preg_match('/^(oui|vas-y|continue|et\b|\bson\b|\bses\b|\bce dossier\b)/u', $topic)) {
            foreach (array_reverse($history) as $turn) {
                if ($turn['role'] === 'user' && preg_match(self::REFERENCE, $turn['content'], $reference)) {
                    break;
                }
            }
        }
        if ($reference) {
            $ref = strtoupper($reference[0]);
            return str_starts_with($ref, 'RDV-') ? self::appointment($actor, $ref) : self::dossier($actor, $ref, $topic);
        }

        if (preg_match('/profil|mot de passe/u', $topic)) {
            return 'Ouvrez **Mon profil** depuis votre espace pour modifier vos coordonnées ou changer votre mot de passe.';
        }
        if (str_contains($topic, 'notification')) {
            return 'Vous avez **' . Notifications::unreadCount((int) $actor['id']) . '** notification(s) non lue(s).';
        }
        if ($staff && preg_match('/\b(comment|ou|peut|peux|puis|utiliser|quel|quels|quelle|quelles|dois|faire)\b/u', $topic)) {
            foreach (self::GUIDES as $module => [$pattern, $guide]) {
                if (preg_match('/' . $pattern . '/u', $topic)) {
                    return Access::peut($actor, $module) ? $guide : 'Ce module n’est pas accessible à votre poste.';
                }
            }
        }
        if (preg_match('/campus france|visa|admission|inscription|universite|bourse|procedure/u', $topic)
            && ($staff === false || !preg_match('/dossier|statut|suivi/u', $topic))) {
            $passage = KnowledgeBase::search($question, 1)[0] ?? null;
            if ($passage && $passage['score'] >= 4) {
                return '### ' . $passage['title'] . "\n\n" . mb_strimwidth($passage['text'], 0, 950, '…');
            }
        }
        if (preg_match('/rendez[ -]?vous|agenda|\brdv\b/u', $topic)) {
            if ($staff && !Access::peut($actor, 'rendez-vous')) {
                return 'Votre compte ne peut pas consulter le module des rendez-vous.';
            }
            if ($staff) {
                return self::counts('Rendez-vous visibles', Appointment::countsByStatus($actor), Appointment::statusLabel(...));
            }
            $appointments = Appointment::forUser((int) $actor['id']);
            return self::counts('Mes rendez-vous', array_count_values(array_column($appointments, 'status')), Appointment::statusLabel(...))
                . self::lines(array_map(static fn (array $row): string => $row['reference'] . ' · ' . Appointment::statusLabel($row['status'])
                    // Recette du parcours complet : la date (heure de Dakar) est la première chose que le client cherche
                    . ($row['scheduled_at'] ? ' · le ' . (new \DateTimeImmutable($row['scheduled_at'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Africa/Dakar'))->format('d/m/Y à H:i')
                        : ($row['preferred_date'] ? ' · souhaité le ' . date('d/m/Y', strtotime($row['preferred_date'])) : '')), array_slice($appointments, 0, 8)));
        }
        if (!$staff) {
            if (preg_match('/deposer|televerser|document|piece/u', $topic) && !str_contains($topic, 'manqu')) {
                return 'Dans **Mes demandes**, ouvrez le dossier concerné et choisissez la ligne de la pièce attendue. Utilisez le bouton de dépôt si votre compte y est autorisé. Vous pouvez me donner la référence du dossier pour vérifier son état.';
            }
            if (preg_match('/dossier|demande|suivi|statut|piece|etape|manqu|paiement|payer|paye|solde|devis|facture|reste|montant|cout|prix|recu/u', $topic)) {
                $counts = ServiceRequest::countsByStatus((int) $actor['id']);
                $recent = ServiceRequest::dashboardForUser((int) $actor['id']);
                // Recette du parcours complet : avec un seul dossier, la référence est inutile ; on répond sur ce dossier
                if (array_sum($counts) === 1 && isset($recent[0]['reference'])) {
                    return self::dossier($actor, (string) $recent[0]['reference'], $topic);
                }
                return self::counts('Mes dossiers', $counts, ServiceRequest::statusLabel(...))
                    . self::lines(array_map(static fn (array $row): string => $row['reference'] . ' · ' . ServiceRequest::statusLabel($row['status']), $recent));
            }
            return 'Je peux vous aider à suivre un dossier, vérifier une pièce attendue ou consulter vos rendez-vous. Pour une procédure, indiquez le pays et la démarche concernée.';
        }

        if (preg_match('/tache|a faire/u', $topic)) {
            $tasks = array_values(array_filter(Task::forStaff($actor), static fn (array $task): bool => !$task['done_at']));
            return '### Tâches ouvertes · ' . count($tasks) . self::lines(array_map(
                static fn (array $task): string => $task['title'] . ($task['due_date'] ? ' · ' . $task['due_date'] : ''),
                array_slice($tasks, 0, 10),
            ));
        }
        if (preg_match('/finance|compta|devis|paiement|solde|echeance|depense/u', $topic)) {
            if (!Access::peut($actor, 'finance')) {
                return 'Votre compte ne peut pas consulter les données de finance.';
            }
            if (str_contains($topic, 'depense')) {
                return 'Dans **Finance → Dépenses**, vous pouvez consulter les montants par mois et catégorie. Pour un montant lié à un dossier, indiquez sa référence.';
            }
            return 'Il y a **' . CaseFinance::quoteCount() . '** dossier(s) avec un devis. Donnez une référence TAY pour consulter les montants du dossier.';
        }
        if (preg_match('/prospect|campagne/u', $topic)) {
            if (!Access::peut($actor, 'prospects')) {
                return 'Votre compte ne peut pas consulter la prospection.';
            }
            $stats = Prospect::stats($actor);
            return '### Prospection dans votre périmètre' . self::lines([
                'Prospects · ' . (int) $stats['total'], 'Relances échues · ' . (int) $stats['relances'], 'Transmis · ' . (int) $stats['transmis'],
            ]);
        }
        if (preg_match('/personne|fiche client/u', $topic)) {
            if (!Access::peut($actor, 'personnes')) {
                return 'Votre compte ne peut pas consulter les fiches personnes.';
            }
            [, $total] = Person::searchScoped($actor, null, 1, 1);
            return 'Il y a **' . (int) $total . '** fiche(s) personne dans votre périmètre.';
        }
        if (preg_match('/boite|e.mail|message/u', $topic)) {
            $mail = (bool) preg_match('/e.mail|courriel/u', $topic);
            if (!Access::peut($actor, $mail ? 'e-mails' : 'messages')) {
                return 'Votre compte ne peut pas consulter cette boîte.';
            }
            $counts = $mail ? MailOutbox::countsByStatus() : ContactMessage::countsByStatus();
            return self::counts($mail ? 'E-mails par état' : 'Messages par état', $counts, static fn (string $status): string => ucfirst($status));
        }
        if (preg_match('/dossier|demande|statut|traitement|orientation/u', $topic)) {
            if (!Access::peut($actor, 'dossiers')) {
                return 'Votre compte ne peut pas consulter les dossiers.';
            }
            return self::counts('Dossiers de votre périmètre', ServiceRequest::countsScoped($actor), ServiceRequest::statusLabel(...))
                . "\n\nPour le détail, indiquez la référence TAY du dossier.";
        }

        $modules = [];
        foreach (Access::navigation($actor) as [$name, , $items]) {
            $modules[] = ($name !== '' ? $name . ' · ' : '') . implode(', ', array_column($items, 0));
        }
        return '### Modules accessibles à votre compte' . self::lines($modules)
            . "\n\nPrécisez le module, la référence du dossier ou la situation à vérifier.";
    }

    private static function dossier(array $actor, string $reference, string $topic): string
    {
        $row = ServiceRequest::findByReference($reference);
        $staff = Access::isStaff($actor);
        $permissions = $row && !$staff ? ServiceRequest::clientPermissions($row, (int) $actor['id']) : null;
        if (!$row || ($staff ? !Access::peut($actor, 'dossiers') || !Access::peutOuvrir($actor, $row) : $permissions === null)) {
            return 'Ce dossier est introuvable dans votre périmètre.';
        }

        $id = (int) $row['id'];
        $lines = ['Statut · ' . ServiceRequest::statusLabel($row['status'])];
        if ($row['destination']) {
            $lines[] = 'Destination · ' . $row['destination'];
        }
        if (preg_match('/finance|solde|paiement|payer|paye|reste|montant|cout|prix|devis|facture|recu/u', $topic)) {
            // Les reçus du portail sont réservés au titulaire.
            if ($staff ? Access::peut($actor, 'finance') : $permissions['owner']) {
                $finance = CaseFinance::forRequest($id);
                $paid = array_sum(array_column(array_filter(
                    $finance['payments'], static fn (array $payment): bool => $payment['cancelled_at'] === null,
                ), 'amount'));
                if ($finance['quote']) {
                    $quoted = (int) $finance['quote']['amount'];
                    $lines[] = 'Devis · ' . number_format($quoted, 0, ',', ' ') . ' FCFA';
                    $lines[] = 'Réglé · ' . number_format($paid, 0, ',', ' ') . ' FCFA';
                    $lines[] = 'Reste à régler · ' . number_format(max(0, $quoted - $paid), 0, ',', ' ') . ' FCFA';
                } else {
                    $lines[] = 'Aucun devis enregistré.';
                }
            } else {
                $lines[] = 'Les montants du dossier ne sont pas accessibles à votre compte.';
            }
        }

        if (!$staff || Access::estResponsable($actor, Assignment::forRequest($id))) {
            // Lecture directe des métadonnées, car forRequest() peut initialiser les pièces.
            $read = Database::connection()->prepare("SELECT title, status, expires_on FROM request_requirements WHERE request_id = ? AND status <> 'non-demandee' ORDER BY id LIMIT 12");
            $read->execute([$id]);
            foreach ($read->fetchAll() as $piece) {
                $lines[] = $piece['title'] . ' · ' . ($piece['expires_on'] && RequestRequirement::isExpired($piece) ? 'à renouveler'
                    : match ($piece['status']) { 'deposee' => 'déposée, en cours de vérification', 'validee' => 'validée', 'refusee' => 'à corriger', default => 'à fournir' });
            }
        }
        if ($staff && array_intersect(Access::postes($actor), ['admin', 'conseiller', 'orientation', 'traitement', 'comptable'])) {
            $read = Database::connection()->prepare('SELECT title, done_at FROM request_steps WHERE request_id = ? ORDER BY position LIMIT 12');
            $read->execute([$id]);
            foreach ($read->fetchAll() as $step) {
                $lines[] = $step['title'] . ' · ' . ($step['done_at'] ? 'terminée' : 'à faire');
            }
        }

        return '### Dossier ' . $reference . self::lines($lines);
    }

    private static function appointment(array $actor, string $reference): string
    {
        if (Access::isStaff($actor)) {
            if (!Access::peut($actor, 'rendez-vous')) {
                return 'Ce rendez-vous est introuvable dans votre périmètre.';
            }
            [$scope, $params] = Access::rendezVousSql($actor);
            $read = Database::connection()->prepare("SELECT status, starts_at_utc, agency_id, preferred_date FROM appointments a WHERE a.reference = ? AND {$scope}");
            $read->execute([$reference, ...$params]);
            $row = $read->fetch();
        } else {
            $row = Appointment::belongsToUser($reference, (int) $actor['id']) ? Appointment::findByReference($reference) : null;
        }
        if (!$row) {
            return 'Ce rendez-vous est introuvable dans votre périmètre.';
        }
        $date = $row['starts_at_utc'] ? Appointment::local($row['starts_at_utc'], Appointment::zone($row['agency_id'] ? (int) $row['agency_id'] : null), 'd/m/Y à H:i') : null;
        return '### Rendez-vous ' . $reference . self::lines([
            'Statut · ' . Appointment::statusLabel($row['status']),
            $date ? 'Créneau · ' . $date . ' (heure de l’agence)' : 'Date souhaitée · ' . $row['preferred_date'],
        ]);
    }

    private static function counts(string $title, array $counts, callable $label): string
    {
        return '### ' . $title . ' · ' . array_sum($counts) . self::lines(array_map(
            static fn (string $key): string => $label($key) . ' · ' . (int) $counts[$key],
            array_keys($counts),
        ));
    }

    private static function lines(array $items): string
    {
        return $items ? "\n\n- " . implode("\n- ", array_map(static fn (string $item): string => str_replace(["\r", "\n"], ' ', $item), $items)) : '';
    }
}
