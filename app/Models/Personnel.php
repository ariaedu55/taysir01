<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Services\Access;
use DomainException;
use PDOException;

/**
 * Personnel de l'agence (docs/plan-refonte-gestion-5.md, étapes 25 à 27) : ajout direct avec mot de passe et photo,
 * liste des membres actifs, révocation tracée, personnel révoqué (réintégrer, supprimer ou anonymiser).
 */
final class Personnel extends Model
{
    public const PHOTO_MAX = 2 * 1024 * 1024;
    private const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Ce que chaque rôle voit et fait (repris de l'ancien système, adapté aux sections du nouveau menu). */
    public const ACCES = [
        'admin' => 'Accès à tout : toutes les sections, la gestion du personnel, le pilotage et les paramètres.',
        'secretaire' => 'Accueil agence, clients et familles, agenda et rendez-vous, messages, vue d’ensemble des dossiers.',
        'prospection' => 'Prospects, établissements, campagnes et import des listes collectées.',
        'commerciale' => 'Ses prospects attribués : appels, relances et propositions de rendez-vous.',
        'conseiller' => 'Les dossiers qui lui sont confiés, les fiches clients et son agenda de rendez-vous.',
        'orientation' => 'Service orientation : élèves à orienter, élèves orientés, rendez-vous d’orientation.',
        'traitement' => 'Service traitement : clients en traitement et pièces à vérifier.',
        'comptable' => 'Soldes et échéances, dépenses, exports comptables, vue d’ensemble des dossiers.',
    ];

    private const COLONNES = "u.id, u.first_name, u.last_name, u.email, u.phone, u.photo, u.role, u.agency_id, u.active, u.last_login_at, u.created_at,
        u.deactivated_at, u.deactivation_reason, a.name AS agency,
        (SELECT COUNT(*) FROM request_assignments ra JOIN service_requests r ON r.id = ra.request_id WHERE ra.user_id = u.id AND r.status NOT IN ('terminee', 'annulee')) AS dossiers";

    public static function actifs(): array
    {
        return static::query('SELECT ' . self::COLONNES . " FROM users u LEFT JOIN agencies a ON a.id = u.agency_id
            WHERE u.role <> 'client' AND u.active = 1 AND u.anonymized_at IS NULL
            ORDER BY FIELD(u.role, 'admin', 'secretaire', 'prospection', 'commerciale', 'conseiller', 'orientation', 'traitement', 'comptable'), u.first_name")->fetchAll();
    }

    public static function revoques(): array
    {
        return static::query('SELECT ' . self::COLONNES . ", CONCAT(d.first_name, ' ', d.last_name) AS revoque_par
            FROM users u LEFT JOIN agencies a ON a.id = u.agency_id LEFT JOIN users d ON d.id = u.deactivated_by
            WHERE u.role <> 'client' AND u.active = 0 AND u.anonymized_at IS NULL ORDER BY u.deactivated_at DESC, u.id DESC")->fetchAll();
    }

    public static function trouver(int $id): ?array
    {
        $m = static::query("SELECT * FROM users WHERE id = ? AND role <> 'client' AND anonymized_at IS NULL", [$id])->fetch();

        return $m ?: null;
    }

    /** Contrôle du mot de passe choisi par l'administrateur (10 caractères au moins, lettres et chiffres). */
    public static function verifierMotDePasse(string $mdp, string $confirmation): ?string
    {
        if (mb_strlen($mdp) < 10 || !preg_match('/[A-Za-z]/', $mdp) || !preg_match('/\d/', $mdp)) {
            return 'Le mot de passe doit compter au moins 10 caractères, avec des lettres et des chiffres.';
        }
        if (mb_strlen($mdp) > 200) {
            return 'Le mot de passe est trop long.';
        }

        return $mdp === $confirmation ? null : 'Les deux mots de passe ne sont pas identiques.';
    }

    /** Membre actif tout de suite, avec le mot de passe choisi (aucune invitation). */
    public static function creer(array $d, string $role, string $mdp, int $actor, ?int $agence): int
    {
        if (!isset(Access::POSTES[$role])) {
            throw new DomainException('Choisissez un rôle.');
        }
        static::query("INSERT INTO users (first_name, last_name, email, phone, profile, role, agency_id, invited_by, password_hash, consent_at, email_verified_at, active)
            VALUES (?, ?, ?, ?, 'particulier', ?, COALESCE(?, (SELECT id FROM agencies WHERE is_head = 1 LIMIT 1)), ?, ?, NOW(), NOW(), 1)",
            [$d['first_name'], $d['last_name'], User::normalizeEmail($d['email']), $d['phone'] !== '' ? $d['phone'] : null, $role, $agence, $actor,
                password_hash($mdp, PASSWORD_DEFAULT)]);

        return (int) static::db()->lastInsertId();
    }

    /**
     * Enregistre la photo envoyée (type vérifié sur le contenu, 2 Mo au plus) dans le dossier privé du personnel.
     * Renvoie le nom du fichier, ou null si aucun fichier n'a été envoyé.
     */
    public static function enregistrerPhoto(int $id, mixed $fichier): ?string
    {
        if (!is_array($fichier) || ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($fichier['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $fichier['tmp_name'])) {
            throw new DomainException('La photo n’a pas pu être reçue. Réessayez.');
        }
        if ((int) $fichier['size'] > self::PHOTO_MAX) {
            throw new DomainException('La photo dépasse 2 Mo.');
        }
        $type = (string) (new \finfo(FILEINFO_MIME_TYPE))->file((string) $fichier['tmp_name']);
        if (!isset(self::PHOTO_TYPES[$type]) || @getimagesize((string) $fichier['tmp_name']) === false) {
            throw new DomainException('La photo doit être une image JPEG, PNG ou WebP.');
        }
        $dossier = BASE_PATH . '/storage/uploads/personnel';
        if (!is_dir($dossier) && !mkdir($dossier, 0750, true) && !is_dir($dossier)) {
            throw new DomainException('Le dossier des photos est indisponible.');
        }
        $nom = $id . '-' . bin2hex(random_bytes(8)) . '.' . self::PHOTO_TYPES[$type];
        if (!move_uploaded_file((string) $fichier['tmp_name'], $dossier . '/' . $nom)) {
            throw new DomainException('La photo n’a pas pu être enregistrée.');
        }
        $ancienne = static::query('SELECT photo FROM users WHERE id = ?', [$id])->fetchColumn();
        static::query('UPDATE users SET photo = ? WHERE id = ?', [$nom, $id]);
        if ($ancienne && is_file($dossier . '/' . basename((string) $ancienne))) {
            @unlink($dossier . '/' . basename((string) $ancienne));
        }

        return $nom;
    }

    public static function cheminPhoto(?string $photo): ?string
    {
        $chemin = BASE_PATH . '/storage/uploads/personnel/' . basename((string) $photo);

        return $photo && is_file($chemin) ? $chemin : null;
    }

    public static function revoquer(int $id, int $actor, string $motif): void
    {
        static::query('UPDATE users SET active = 0, deactivated_at = NOW(), deactivated_by = ?, deactivation_reason = ? WHERE id = ?', [$actor, $motif !== '' ? $motif : null, $id]);
    }

    public static function reintegrer(int $id): void
    {
        static::query('UPDATE users SET active = 1, deactivated_at = NULL, deactivated_by = NULL, deactivation_reason = NULL WHERE id = ?', [$id]);
    }

    /**
     * Suppression définitive d'un membre révoqué : effacé s'il n'a aucun historique, sinon anonymisé (nom, e-mail,
     * téléphone et photo effacés, connexion impossible) pour garder la traçabilité des actions passées.
     *
     * @return string 'supprime' ou 'anonymise'
     */
    public static function supprimer(int $id): string
    {
        $m = self::trouver($id);
        if ($m === null || (int) $m['active'] === 1) {
            throw new DomainException('Seul un membre révoqué peut être supprimé.');
        }
        $photo = self::cheminPhoto($m['photo']);
        $db = static::db();
        $db->beginTransaction();
        try {
            static::query('DELETE FROM users WHERE id = ?', [$id]);
            $db->commit();
            $resultat = 'supprime';
        } catch (PDOException $e) {
            $db->rollBack();
            if ((int) ($e->errorInfo[1] ?? 0) !== 1451) {
                throw $e;
            }
            static::query("UPDATE users SET first_name = 'Ancien membre', last_name = ?, email = ?, phone = NULL, photo = NULL,
                password_hash = ?, anonymized_at = NOW() WHERE id = ?", ['n° ' . $id, 'ancien-membre-' . $id . '@supprime.invalid', password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $id]);
            $resultat = 'anonymise';
        }
        if ($photo !== null) {
            @unlink($photo);
        }

        return $resultat;
    }
}
