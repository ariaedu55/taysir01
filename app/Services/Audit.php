<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

/**
 * Journal d'audit (table audit_log, docs/gestion-plan.md §8) : accès et modifications sensibles.
 * Jamais de contenu de pièce, de mot de passe ni de jeton dans le détail.
 */
final class Audit
{
    public const ACTIONS = [
        'connexion' => 'Connexion',
        'membre_ajoute' => 'Membre du personnel ajouté',
        'membre_supprime' => 'Membre révoqué supprimé ou anonymisé',
        'mot_de_passe_membre' => 'Mot de passe d’un membre changé par l’administrateur',
        'depense' => 'Dépense saisie ou annulée',
        'rendez_vous_cree' => 'Rendez-vous pris par l’équipe',
        'etablissement' => 'Établissement créé ou modifié',
        'campagne' => 'Campagne créée ou modifiée',
        'compte_rendu' => 'Compte rendu partagé',
        'dossier_ouvert' => 'Dossier ouvert',
        'etape' => 'Étape du dossier modifiée',
        'modele_cree' => 'Démarche créée',
        'modele_version' => 'Nouvelle version de démarche',
        'modele_enregistrer' => 'Démarche enregistrée',
        'modele_verifier' => 'Démarche vérifiée',
        'modele_publier' => 'Démarche publiée',
        'modele_retirer' => 'Démarche retirée',
        'modele_nouvelle_version' => 'Nouvelle version de démarche',
        'note_ecrite' => 'Note écrite',
        'pays_couvert' => 'Pays couvert modifié',
        'personne_creee' => 'Fiche personne créée',
        'personnes_fusionnees' => 'Fiches rapprochées',
        'piece_attendue_deposee' => 'Pièce déposée par le client',
        'suivi_dossier' => 'Suivi du dossier mis à jour',
        'visite_convertie' => 'Visite convertie en fiche',
        'acces_refuse' => 'Accès refusé',
        'piece_telechargee' => 'Pièce téléchargée',
        'acces_tuteur_accorde' => 'Accès tuteur accordé',
        'acces_tuteur_revoque' => 'Accès tuteur retiré',
        'affectation' => 'Affectation de dossier',
        'poste_change' => 'Changement de poste',
        'compte_desactive' => 'Compte désactivé',
        'compte_reactive' => 'Compte réactivé',
        'profil_modifie' => 'Profil modifié',
        'mot_de_passe_modifie' => 'Mot de passe modifié',
        'mission_attribuee' => 'Mission attribuée',
        'mission_retiree' => 'Mission retirée',
        'membre_invite' => 'Membre invité',
        'finance_dossier' => 'Opération financière',
        'prospect_cree' => 'Prospect enregistré',
        'prospects_importes' => 'Import de prospects',
        'suivi_prospect' => 'Suivi de prospection',
        'message_equipe' => 'Message de l’équipe ouvert',
        'modele_message' => 'Modèle de message enregistré',
        'export' => 'Export de données',
        'export_personne' => 'Export des données d’une personne',
        'anonymisation' => 'Fiche anonymisée',
        'assistant_parametres' => 'Configuration de l’assistant modifiée',
        'orientation_test_consulte' => 'Bilan d’orientation consulté',
        'orientation_test_piece' => 'Pièce de test d’orientation téléchargée',
        'vitrine_horaires' => 'Horaires de la vitrine modifiés',
        'vitrine_equipe' => 'Profil de l’équipe publique enregistré',
        'vitrine_contenu' => 'Contenu de la vitrine enregistré',
        'reglages_email' => 'Réglages e-mail (SMTP) modifiés ou testés',
        'pop_up' => 'Pop-up d’accueil modifié',
        'reglages_push' => 'Réglages des notifications push modifiés ou testés',
        'appareil_push' => 'Appareil de notifications push activé ou retiré',
    ];

    /** @param array<string, scalar|null> $detail */
    public static function log(string $action, ?string $subjectType = null, ?string $subjectRef = null, array $detail = [], ?int $userId = null, bool $required = false): void
    {
        try {
            Database::connection()->prepare(
                'INSERT INTO audit_log (user_id, action, subject_type, subject_ref, detail, ip) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([
                $userId ?? Auth::id(),
                $action,
                $subjectType,
                $subjectRef,
                $detail === [] ? null : json_encode($detail, JSON_UNESCAPED_UNICODE),
                substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
            ]);
        } catch (\PDOException $exception) {
            // Le journal ne doit jamais bloquer le service, mais l'échec doit se voir (revue 1B) : journaux du serveur
            // et fichier d'alerte dédié, à surveiller (storage/logs/audit-echecs.log, une ligne par échec).
            error_log('Journal d’audit indisponible : ' . $exception->getMessage());
            $dossier = BASE_PATH . '/storage/logs';
            if (is_dir($dossier) || @mkdir($dossier, 0770, true)) {
                @file_put_contents($dossier . '/audit-echecs.log', sprintf("%s\t%s\t%s\t%s\t%s\n",
                    date('c'), $action, (string) $subjectType, (string) $subjectRef, str_replace(["\n", "\t"], ' ', $exception->getMessage())), FILE_APPEND | LOCK_EX);
            }
            if ($required) {
                throw $exception;
            }
        }
    }

    /** Dernières lignes du journal, avec l'auteur. */
    public static function latest(?string $action = null, int $limit = 200): array
    {
        $sql = 'SELECT l.*, u.first_name, u.last_name, u.role FROM audit_log l LEFT JOIN users u ON u.id = l.user_id';
        $params = [];
        if ($action !== null && isset(self::ACTIONS[$action])) {
            $sql .= ' WHERE l.action = ?';
            $params[] = $action;
        }
        $statement = Database::connection()->prepare($sql . ' ORDER BY l.id DESC LIMIT ' . max(1, min(500, $limit)));
        $statement->execute($params);

        return $statement->fetchAll();
    }
}
