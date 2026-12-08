<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Models\Assignment;
use App\Models\Personnel;
use App\Models\User;
use App\Services\Access;
use App\Services\Audit;
use App\Services\FormInput;
use DomainException;

/**
 * Gestion du personnel (/gestion/equipe/, administrateur), docs/plan-refonte-gestion-5.md, étapes 25 à 27 :
 * ajout direct (mot de passe et photo, sans invitation), liste du personnel actif, modification, révocation tracée,
 * personnel révoqué (réintégrer, supprimer ou anonymiser). Journal d'audit (/gestion/journal/).
 */
final class EquipeController extends EspaceController
{
    private const LISTE = '/gestion/equipe/';
    private const REVOQUES = '/gestion/equipe/revoques/';

    public function index(bool $ouvrirAjout = false): void
    {
        $missions = [];
        foreach (Database::connection()->query('SELECT m.* FROM user_missions m WHERE m.revoked_at IS NULL')->fetchAll() as $row) {
            $missions[(int) $row['user_id']][] = $row;
        }
        $actifs = Personnel::actifs();
        $role = isset(Access::POSTES[$_GET['role'] ?? '']) ? (string) $_GET['role'] : '';
        $liste = $this->listeDynamique($actifs, static fn (array $m): string => $m['first_name'] . ' ' . $m['last_name'] . ' ' . $m['email'] . ' ' . $m['phone'],
            $role === '' ? null : static fn (array $m): bool => $m['role'] === $role, 'equipe-liste',
            ['postes' => Access::POSTES, 'missions' => $missions, 'missionLabels' => Access::MISSIONS]);
        $this->page('equipe', 'equipe', 'Liste du personnel', $liste + [
            'role' => $role,
            'members' => $actifs,
            'revoques' => count(Personnel::revoques()),
            'missions' => $missions,
            'postes' => Access::POSTES,
            'missionLabels' => Access::MISSIONS,
            'agences' => Database::connection()->query('SELECT id, name FROM agencies WHERE active = 1 ORDER BY is_head DESC, name')->fetchAll(),
            'ouvrirAjout' => $ouvrirAjout,
        ]);
    }

    /** Lien « Ajouter un membre » du menu : la liste, avec la modale d'ajout ouverte. */
    public function ajouter(): void
    {
        $this->index(true);
    }

    public function revoques(): void
    {
        $this->page('equipe-revoques', 'equipe', 'Personnel révoqué', ['members' => Personnel::revoques(), 'postes' => Access::POSTES]);
    }

    /** Photo d'un membre, servie aux seuls membres de l'équipe connectés (dossier privé). */
    public function photo(string $id): void
    {
        $m = ctype_digit($id) ? Personnel::trouver((int) $id) : null;
        $chemin = $m ? Personnel::cheminPhoto($m['photo']) : null;
        if ($chemin === null) {
            $this->abort(404);
        }
        header('Content-Type: ' . ((string) (new \finfo(FILEINFO_MIME_TYPE))->file($chemin)));
        header('Cache-Control: private, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        readfile($chemin);
        exit;
    }

    public function store(): void
    {
        $data = [
            'first_name' => FormInput::text('first_name', 80),
            'last_name' => FormInput::text('last_name', 80),
            'email' => User::normalizeEmail(FormInput::text('email', 190)),
            'phone' => FormInput::e164(FormInput::text('phone', 30)) ?? '',
        ];
        $role = FormInput::text('role', 20);
        $mdp = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $errors = [];
        if ($data['first_name'] === '' || $data['last_name'] === '') {
            $errors['ajout'] = 'Indiquez le prénom et le nom.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['ajout'] = 'Indiquez une adresse e-mail valide.';
        } elseif (User::emailExists($data['email'])) {
            $errors['ajout'] = 'Un compte existe déjà avec cette adresse (peut-être un compte client).';
        } elseif (!isset(Access::POSTES[$role])) {
            $errors['ajout'] = 'Choisissez un rôle.';
        } elseif (($erreurMdp = Personnel::verifierMotDePasse($mdp, is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '')) !== null) {
            $errors['ajout'] = $erreurMdp;
        }
        if ($errors !== []) {
            $this->back($errors, self::LISTE);
        }
        $agence = ctype_digit((string) ($_POST['agency_id'] ?? '')) ? (int) $_POST['agency_id'] : null;
        $id = Personnel::creer($data, $role, $mdp, (int) Auth::id(), $agence);
        $photo = '';
        try {
            Personnel::enregistrerPhoto($id, $_FILES['photo'] ?? null);
        } catch (DomainException $e) {
            $photo = ' La photo n’a pas été enregistrée : ' . $e->getMessage();
        }
        Audit::log('membre_ajoute', 'compte', (string) $id, ['poste' => $role]);
        Session::flash('_success', $data['first_name'] . ' ' . $data['last_name'] . ' fait partie du personnel (' . Access::libelle($role) . ') et peut se connecter dès maintenant.' . $photo);
        redirect_to(self::LISTE);
    }

    /** Modifier, missions, révoquer, réintégrer, supprimer. */
    public function update(string $id): void
    {
        $member = ctype_digit($id) ? Personnel::trouver((int) $id) : null;
        if ($member === null || !isset(Access::POSTES[$member['role']])) {
            $this->abort(404);
        }
        $me = Auth::user();
        $self = (int) $member['id'] === (int) $me['id'];
        $isLastAdmin = $member['role'] === 'admin' && $member['active'] && User::activeAdminCount() <= 1;
        $name = $member['first_name'] . ' ' . $member['last_name'];
        $ref = (string) $member['id'];
        $retour = $member['active'] ? self::LISTE : self::REVOQUES;
        $error = null;
        $message = null;

        switch ((string) ($_POST['action'] ?? '')) {
            case 'modifier':
                $changes = [];
                $role = (string) ($_POST['role'] ?? $member['role']);
                if (isset(Access::POSTES[$role]) && $role !== $member['role']) {
                    if ($self) {
                        $error = 'Vous ne pouvez pas changer votre propre rôle.';
                        break;
                    }
                    if ($isLastAdmin) {
                        $error = 'Il faut au moins un administrateur actif.';
                        break;
                    }
                    $avant = Access::postes($member);
                    User::setRole((int) $member['id'], $role);
                    Access::oublier();
                    // Les dossiers des postes perdus retournent dans leur file (revue 1B, point 2)
                    $remis = Assignment::remettreEnFile((int) $member['id'], (int) $me['id'], array_values(array_diff($avant, Access::postes(User::find((int) $member['id'])))));
                    Audit::log('poste_change', 'compte', $ref, ['de' => $member['role'], 'vers' => $role, 'dossiers_remis' => count($remis)]);
                    $changes[] = 'rôle : ' . mb_strtolower(Access::libelle($role)) . self::remis($remis);
                }
                $telephone = FormInput::e164(FormInput::text('phone', 30));
                if ($telephone !== null && $telephone !== (string) ($member['phone'] ?? '')) {
                    Database::connection()->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$telephone !== '' ? $telephone : null, $member['id']]);
                    $changes[] = 'téléphone';
                }
                $mdp = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                if ($mdp !== '') {
                    $erreurMdp = Personnel::verifierMotDePasse($mdp, is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '');
                    if ($erreurMdp !== null) {
                        $error = $erreurMdp;
                        break;
                    }
                    User::updatePassword((int) $member['id'], $mdp);
                    Audit::log('mot_de_passe_membre', 'compte', $ref);
                    $changes[] = 'mot de passe';
                }
                try {
                    if (Personnel::enregistrerPhoto((int) $member['id'], $_FILES['photo'] ?? null) !== null) {
                        $changes[] = 'photo';
                    }
                } catch (DomainException $e) {
                    $error = $e->getMessage();
                    break;
                }
                $message = $changes === [] ? 'Aucune modification.' : $name . ' : ' . implode(', ', $changes) . ' mis à jour.';
                break;
            case 'revoquer':
                if ($self) {
                    $error = 'Vous ne pouvez pas révoquer votre propre compte.';
                } elseif ($isLastAdmin) {
                    $error = 'Il faut au moins un administrateur actif.';
                } else {
                    Personnel::revoquer((int) $member['id'], (int) $me['id'], FormInput::text('reason', 300));
                    // Ses dossiers en cours retournent dans la file de leur poste (revue 1B, point 2)
                    $remis = Assignment::remettreEnFile((int) $member['id'], (int) $me['id']);
                    Audit::log('compte_desactive', 'compte', $ref, ['dossiers_remis' => count($remis)]);
                    $message = $name . ' est révoqué(e) : il ne peut plus se connecter. Retrouvez-le dans « Personnel révoqué ».' . self::remis($remis);
                }
                break;
            case 'reintegrer':
                Personnel::reintegrer((int) $member['id']);
                Audit::log('compte_reactive', 'compte', $ref);
                $message = $name . ' est réintégré(e) et peut de nouveau se connecter.';
                $retour = self::LISTE;
                break;
            case 'supprimer':
                try {
                    $resultat = Personnel::supprimer((int) $member['id']);
                } catch (DomainException $e) {
                    $error = $e->getMessage();
                    break;
                }
                Audit::log('membre_supprime', 'compte', $ref, ['resultat' => $resultat]);
                $message = $resultat === 'supprime'
                    ? 'Le compte de ' . $name . ' est supprimé définitivement.'
                    : 'Le compte de ' . $name . ' a un historique (dossiers, journal…) : il est anonymisé (nom, e-mail, téléphone et photo effacés) pour garder la traçabilité.';
                $retour = self::REVOQUES;
                break;
            case 'mission':
                $mission = (string) ($_POST['mission'] ?? '');
                if (!isset(Access::MISSIONS[$mission])) {
                    $error = 'Choisissez une mission.';
                    break;
                }
                $db = Database::connection();
                $active = $db->prepare('SELECT id FROM user_missions WHERE user_id = ? AND mission = ? AND revoked_at IS NULL');
                $active->execute([$member['id'], $mission]);
                $missionId = $active->fetchColumn();
                if ($missionId) {
                    $avant = Access::postes($member);
                    $db->prepare('UPDATE user_missions SET revoked_at = NOW(), revoked_by = ? WHERE id = ?')->execute([$me['id'], $missionId]);
                    Access::oublier();
                    $remis = Assignment::remettreEnFile((int) $member['id'], (int) $me['id'], array_values(array_diff($avant, Access::postes($member))));
                    Audit::log('mission_retiree', 'compte', $ref, ['mission' => $mission, 'dossiers_remis' => count($remis)]);
                    $message = 'Mission « ' . Access::MISSIONS[$mission][0] . ' » retirée à ' . $name . '.' . self::remis($remis);
                } else {
                    $db->prepare('INSERT INTO user_missions (user_id, mission, granted_by) VALUES (?, ?, ?)')->execute([$member['id'], $mission, $me['id']]);
                    Audit::log('mission_attribuee', 'compte', $ref, ['mission' => $mission]);
                    $message = 'Mission « ' . Access::MISSIONS[$mission][0] . ' » attribuée à ' . $name . ', datée et inscrite au journal.';
                }
                Access::oublier();
                break;
        }
        if ($error !== null) {
            $this->back(['member_' . $member['id'] => $error], $retour);
        }
        if ($message !== null) {
            Session::flash('_success', $message);
        }
        redirect_to($retour);
    }

    public function journal(): void
    {
        $action = $this->filter('action');

        $liste = $this->listeDynamique(Audit::latest($action, 500), static fn (array $l): string => $l['first_name'] . ' ' . $l['last_name'] . ' ' . $l['subject_type'] . ' '
            . $l['subject_ref'] . ' ' . $l['ip'] . ' ' . (Audit::ACTIONS[$l['action']] ?? $l['action']), null, 'journal-liste', ['actions' => Audit::ACTIONS]);
        $this->page('journal', 'journal', 'Journal d’audit', $liste + [
            'action' => $action,
            'actions' => Audit::ACTIONS,
        ]);
    }

    /** Phrase ajoutée au message de confirmation quand des dossiers retournent dans la file. */
    private static function remis(array $references): string
    {
        $n = count($references);

        return $n === 0 ? '' : ' ' . $n . ' dossier' . ($n > 1 ? 's en cours retournent' : ' en cours retourne') . ' dans la file : ' . implode(', ', array_slice($references, 0, 5)) . ($n > 5 ? '…' : '') . '.';
    }
}
