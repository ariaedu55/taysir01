<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Core\Session;
use App\Models\Appointment;
use App\Models\Reception;
use App\Models\User;
use App\Services\Notifications;
use App\Services\FormInput;
use DomainException;

final class ReceptionController extends EspaceController
{
    /** Guichet de l'agence (docs/plan-refonte-gestion-2.md, étape 8) : file d'attente, rendez-vous du jour, historique. */
    public function index(): void
    {
        $me = Auth::user();
        $zone = Appointment::zone(isset($me['agency_id']) ? (int) $me['agency_id'] : null);
        $jour = new \DateTimeImmutable('today', $zone);
        $utc = new \DateTimeZone('UTC');
        $debut = $jour->setTimezone($utc)->format('Y-m-d H:i:s');
        $fin = $jour->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
        $visites = Reception::visits($debut, $fin);
        $arrivees = array_filter(array_column($visites, 'appointment_id'));
        $rdv = array_values(array_filter(Appointment::calendar($me, $debut, $fin), static fn (array $a): bool => $a['status'] === 'confirme'));
        $this->page('accueil-agence', 'visiteurs', 'Visiteurs', [
            'peutAjouter' => \App\Services\Access::peut($me, 'accueil-agence'),
            'visits' => $visites,
            'rdv' => $rdv,
            'arrivees' => array_map('intval', $arrivees),
            'liste' => self::recherche($debut),
            'nouvellesFiches' => Reception::nouvellesFiches($debut, $fin),
            'conseillers' => array_values(array_filter(User::staff(true), static fn (array $u): bool => in_array($u['role'], ['admin', 'secretaire', 'conseiller', 'orientation', 'traitement', 'comptable'], true))),
            'zone' => $zone,
            'jour' => $jour,
        ]);
    }

    /** Lignes de la liste des visiteurs (recherche en temps réel, pagination AJAX), docs/plan-refonte-affichage.md. */
    public function liste(): void
    {
        $zone = Appointment::zone(isset(Auth::user()['agency_id']) ? (int) Auth::user()['agency_id'] : null);
        $debut = (new \DateTimeImmutable('today', $zone))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        require_once BASE_PATH . '/app/Views/gestion/icones.php';
        require_once BASE_PATH . '/app/Views/gestion/outils.php';
        header('Cache-Control: private, no-store');
        $this->render('gestion/accueil-liste', ['liste' => self::recherche($debut), 'zone' => $zone], null);
    }

    /** Détail d'une visite, ouvert en modale par-dessus la liste. */
    public function detail(string $id): void
    {
        $visite = ctype_digit($id) ? Reception::trouver((int) $id) : null;
        if ($visite === null) {
            $this->abort(404);
        }
        if (!isset($_GET['fragment'])) {
            redirect_to('/gestion/accueil/?periode=tout&fiche=' . (int) $visite['id']);
        }
        $zone = Appointment::zone(isset(Auth::user()['agency_id']) ? (int) Auth::user()['agency_id'] : null);
        $this->page('accueil-visite', 'visiteurs', 'Visite de ' . $visite['first_name'] . ' ' . $visite['last_name'], [
            'v' => $visite,
            'proches' => $visite['person_id'] ? [] : Reception::suggestions($visite),
            'zone' => $zone,
        ]);
    }

    private static function recherche(string $debutJourUtc): array
    {
        $etat = (string) ($_GET['etat'] ?? '');
        $periode = (string) ($_GET['periode'] ?? 'jour');

        return Reception::rechercher(mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80), $etat, isset(Reception::PERIODES[$periode]) ? $periode : 'jour',
            max(1, (int) ($_GET['page'] ?? 1)), $debutJourUtc) + ['q' => (string) ($_GET['q'] ?? ''), 'etat' => $etat, 'periode' => isset(Reception::PERIODES[$periode]) ? $periode : 'jour'];
    }

    /** Arrivée d'une personne en rendez-vous : la visite est créée et le conseiller prévenu. */
    public function arrivee(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->abort(404);
        }
        try {
            $visite = Reception::arrivee((int) $id, (int) Auth::id());
        } catch (DomainException $exception) {
            $this->finish('/gestion/accueil/', $exception->getMessage(), false);
        }
        $this->prevenir($visite);
        $this->finish('/gestion/accueil/', 'Arrivée enregistrée : la personne est dans la file d’attente.');
    }

    public function register(): void
    {
        $fields = [FormInput::text('first_name', 80), FormInput::text('last_name', 80), FormInput::text('purpose', 190)];
        $type = FormInput::text('visit_type', 40);
        if ($fields[2] === '' && isset(Reception::TYPES[$type])) {
            $fields[2] = Reception::TYPES[$type];
        }
        if (in_array('', $fields, true)) {
            $this->finish('/gestion/accueil/', 'Indiquez le nom, le prénom et le type de visite.', false, true);
        }
        // Revue du 28/11, écart 4 : un moyen de contact au moins, repris sur la fiche
        $telephone = FormInput::phone('phone');
        $email = mb_strtolower(FormInput::text('email', 190));
        if ($telephone === '' && $email === '') {
            $this->finish('/gestion/accueil/', 'Indiquez un téléphone ou une adresse e-mail.', false, true);
        }
        if (($telephone !== '' && !FormInput::validPhone($telephone)) || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $this->finish('/gestion/accueil/', 'Téléphone ou adresse e-mail invalide.', false, true);
        }
        $conseiller = ctype_digit(FormInput::text('assigned_to', 20)) ? (int) FormInput::text('assigned_to', 20) : null;
        if ($conseiller !== null && !in_array($conseiller, array_map('intval', array_column(User::staff(true), 'id')), true)) {
            $conseiller = null;
        }
        $visite = Reception::register($fields[0], $fields[1], $fields[2], (int) Auth::id(), $telephone !== '' ? $telephone : null, $email !== '' ? $email : null,
            isset(Reception::TYPES[$type]) ? $type : null, $conseiller, null, null, \App\Services\FicheDetails::json(\App\Services\FicheDetails::lire(\App\Services\FicheDetails::VISITEUR)));
        $this->prevenir($visite);
        $this->finish('/gestion/accueil/', 'Visite enregistrée : la personne est dans la file d’attente.');
    }

    /** Le conseiller choisi est prévenu (application et push) qu'une personne l'attend à l'accueil. */
    private function prevenir(int $visiteId): void
    {
        try {
            $v = \App\Core\Database::connection()->prepare('SELECT first_name, last_name, assigned_to, visit_type, purpose FROM reception_visits WHERE id = ?');
            $v->execute([$visiteId]);
            $visite = $v->fetch();
            if ($visite && $visite['assigned_to'] && (int) $visite['assigned_to'] !== (int) Auth::id()) {
                Notifications::notify([(int) $visite['assigned_to']], 'visiteur-accueil', 'Une personne vous attend à l’accueil',
                    $visite['first_name'] . ' ' . $visite['last_name'] . ' · ' . (Reception::TYPES[$visite['visit_type'] ?? ''] ?? $visite['purpose']), '/gestion/accueil/', 'action', 'visite:' . $visiteId);
            }
        } catch (\Throwable $e) {
            error_log('[accueil] ' . $e->getMessage());
        }
    }

    public function update(string $id): void
    {
        $action = FormInput::text('action', 20);
        if (!ctype_digit($id) || !in_array($action, ['recu', 'termine', 'convertir'], true)) {
            $this->abort(404);
        }
        // Choix explicite : une fiche proposée, ou « Créer une nouvelle fiche » (valeur vide) ; jamais de création par défaut
        if ($action === 'convertir' && !array_key_exists('person_id', $_POST)) {
            $this->finish('/gestion/accueil/', 'Choisissez une fiche proposée, ou « Créer une nouvelle fiche ».', false);
        }
        $person = FormInput::text('person_id', 20);
        if ($person !== '' && (!ctype_digit($person) || (int) $person < 1)) {
            $this->finish('/gestion/accueil/', 'Choisissez une fiche proposée, ou « Créer une nouvelle fiche ».', false);
        }
        $me = Auth::user();
        try {
            Reception::handleVisit((int) $id, $action, (int) $person, (int) $me['id'], isset($me['agency_id']) ? (int) $me['agency_id'] : null);
        } catch (DomainException $exception) {
            $this->finish('/gestion/accueil/', $exception->getMessage(), false);
        }
        $this->finish('/gestion/accueil/', 'Visite mise à jour.');
    }

    public function duplicates(): void
    {
        $left = $this->filter('a');
        $right = $this->filter('b');
        $pair = $left !== null && $right !== null && ctype_digit($left) && ctype_digit($right)
            ? Reception::compare((int) $left, (int) $right) : [];
        $this->page('doublons', 'doublons', 'Fiches à rapprocher', ['pairs' => Reception::candidates(), 'pair' => $pair]);
    }

    public function merge(): void
    {
        if (($_POST['confirmed'] ?? null) !== '1') {
            $this->finish('/gestion/doublons/', 'Confirmez la comparaison des fiches.', false);
        }
        try {
            Reception::merge((int) FormInput::text('source', 20), (int) FormInput::text('target', 20), (int) Auth::id());
        } catch (DomainException $exception) {
            $this->finish('/gestion/doublons/', $exception->getMessage(), false);
        }
        $this->finish('/gestion/doublons/', 'Les fiches ont été rapprochées.');
    }

    private function finish(string $path, string $message, bool $success = true, bool $formulaire = false): never
    {
        Session::flash($success ? '_success' : '_notice', $message);
        if ($formulaire) {
            // La modale « Enregistrer une visite » se rouvre avec la saisie
            Session::flash('_errors', ['visite' => $message]);
            Session::flash('_old_input', array_diff_key($_POST, ['_csrf' => 1]));
        }
        redirect_to($path);
    }
}
