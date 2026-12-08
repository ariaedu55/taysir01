<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Models\Note;
use App\Models\Person;
use App\Models\ProcedureTemplate;
use App\Models\User;
use App\Services\Notifier;
use App\Services\OuvertureDossier;
use App\Services\Access;
use App\Services\Audit;
use App\Services\FormInput;

/**
 * Personnes de l'espace équipe (/gestion/personnes/), étape 2A (docs/gestion-phase-2.md, C5 et K4).
 * Liste, fiche et création, toujours limitées au périmètre d'Access::personnesSql() ; un refus est un 403 journalisé.
 */
final class PersonneController extends EspaceController
{
    /** Lignes de la liste (recherche en temps réel, pagination AJAX), docs/plan-refonte-affichage.md. */
    public function liste(): void
    {
        $this->index(true);
    }

    public function index(bool $liste = false): void
    {
        $me = Auth::user();
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $vue = isset(Person::VUES[$_GET['vue'] ?? '']) ? (string) $_GET['vue'] : '';
        [$personnes, $total] = Person::searchScoped($me, $q, $page, Person::PAGE, $vue);
        if ($liste) {
            require_once BASE_PATH . '/app/Views/gestion/icones.php';
            require_once BASE_PATH . '/app/Views/gestion/outils.php';
            header('Cache-Control: private, no-store');
            $this->render('gestion/personnes-liste', ['personnes' => $personnes, 'total' => $total, 'pageCourante' => min($page, max(1, (int) ceil($total / Person::PAGE))), 'pages' => max(1, (int) ceil($total / Person::PAGE))], null);
            return;
        }
        $peutCreer = Access::peutCreerPersonne($me);
        $jeton = null;
        if ($peutCreer) {
            // Jeton du formulaire de création (modale), comme sur l'ancienne page dédiée
            $formulaires = Session::get('creation_personnes', []);
            $jeton = bin2hex(random_bytes(16));
            $formulaires[$jeton] = 0;
            Session::set('creation_personnes', array_slice($formulaires, -30, null, true));
        }

        $this->page('personnes', 'personnes', 'Liste des clients', [
            'personnes' => $personnes,
            'total' => $total,
            'q' => $q,
            'vue' => $vue,
            'indicateurs' => Person::indicateurs($me),
            'pageCourante' => $page,
            'pages' => max(1, (int) ceil($total / Person::PAGE)),
            'peutCreer' => $peutCreer,
            'jetonCreation' => $jeton,
            'agences' => $peutCreer ? Database::connection()->query('SELECT id, name FROM agencies ORDER BY is_head DESC, name')->fetchAll() : [],
            'origineParDefaut' => in_array('secretaire', Access::postes($me), true) ? 'visite' : 'site',
        ]);
    }

    public function show(string $id): void
    {
        $me = Auth::user();
        $ancienne = ctype_digit($id) ? Person::find((int) $id) : null;
        if (!empty($ancienne['merged_into'])) {
            $target = Person::findScoped($me, (int) $ancienne['merged_into']);
            if ($target === null) {
                $this->refuser('personne', $id, 'hors périmètre');
            }
            $this->redirect('/gestion/personnes/' . $target['id'] . '/');
        }
        $personne = ctype_digit($id) ? Person::findScoped($me, (int) $id) : null;
        if ($personne === null) {
            // 404 si elle n'existe pas, 403 journalisé si elle existe hors périmètre (jamais un 404 qui masquerait la tentative)
            $existe = ctype_digit($id) && Person::find((int) $id) !== null;
            $existe ? $this->refuser('personne', $id, 'hors périmètre') : $this->abort(404);
        }

        $peutVoirRendezVous = Access::peut($me, 'rendez-vous');
        $peutOuvrir = Access::peutOuvrirDossier($me, (int) $personne['id']);
        $jeton = '';
        if ($peutOuvrir) {
            // N7 : jeton d'ouverture, enregistré dans la colonne UNIQUE du dossier créé
            $jeton = bin2hex(random_bytes(16));
        }
        // Bouton « Inviter à créer son espace » : fiche avec e-mail, compte absent ou jamais utilisé
        $invitation = null;
        if (self::peutInviter($me) && filter_var((string) ($personne['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
            $lecture = Database::connection()->prepare('SELECT last_login_at FROM users WHERE person_id = ? LIMIT 1');
            $lecture->execute([(int) $personne['id']]);
            $compte = $lecture->fetch();
            $invitation = $compte === false ? 'inviter' : ($compte['last_login_at'] === null ? 'renvoyer' : null);
        }
        $this->page(isset($_GET['fragment']) ? 'personne-modale' : 'personne', 'personnes', $personne['first_name'] . ' ' . $personne['last_name'], [
            'invitation' => $invitation,
            'personne' => $personne,
            'dossiers' => Person::dossiers($me, (int) $personne['id']),
            'rendezVous' => $peutVoirRendezVous ? Person::rendezVous($me, (int) $personne['id']) : [],
            'peutVoirRendezVous' => $peutVoirRendezVous,
            // 2C : notes (filtre unique Access::notesVisiblesSql), écriture et ouverture d'un dossier
            'notes' => Note::forPerson($me, (int) $personne['id']),
            'peutEcrire' => Access::peutEcrireNote($me, (int) $personne['id']),
            'peutOuvrir' => $peutOuvrir,
            'jetonOuverture' => $jeton,
            'modeles' => $peutOuvrir ? ProcedureTemplate::toutes() : [],
            'conseillers' => $peutOuvrir && in_array('admin', Access::postes($me), true)
                ? array_values(array_filter(User::staff(true), static fn (array $m): bool => in_array('conseiller', Access::postes($m), true)))
                : [],
        ]);
    }

    /** Note libre sur la personne (E1, E4, N4) : choix de visibilité obligatoire ; jamais modifiée ensuite. */
    public function noter(string $id): void
    {
        $me = Auth::user();
        $personne = ctype_digit($id) ? Person::find((int) $id) : null;
        if ($personne === null) {
            $this->abort(404);
        }
        if (!Access::peutEcrireNote($me, (int) $personne['id'])) {
            $this->refuser('personne', $id, 'note non permise');
        }
        $retour = '/gestion/personnes/' . $personne['id'] . '/#notes';
        [$visibilite, $texte] = self::saisieNote();
        if ($visibilite === null || $texte === '') {
            $this->back(['note' => $visibilite === null ? 'Choisissez « Interne » ou « Partagé » : aucun choix n’est fait par défaut.' : 'Écrivez la note.'], $retour);
        }
        $note = Note::create((int) $personne['id'], $visibilite, $texte, $me, (string) Access::posteEcriture($me));
        Audit::log('note_ecrite', 'personne', (string) $personne['id'], ['note' => (int) $note['id'], 'visibilite' => $visibilite]);
        if ($visibilite === 'partagee') {
            Notifier::noteShared((int) $personne['id']);
        }
        Session::flash('_success', $visibilite === 'partagee' ? 'Note partagée avec la personne.' : 'Note interne enregistrée.');
        redirect_to($retour);
    }

    /**
     * Inviter le client à créer son espace (docs/suivi/README-etape-33-invitation-demarches.md) : le compte est relié
     * à la fiche, donc à ses dossiers et rendez-vous ; un lien de 72 heures lui fait choisir son mot de passe.
     * Sans fusion manuelle par l'administrateur. Un compte jamais utilisé peut recevoir un nouveau lien.
     */
    public function inviter(string $id): void
    {
        $me = Auth::user();
        $personne = ctype_digit($id) ? Person::findScoped($me, (int) $id) : null;
        if ($personne === null) {
            ctype_digit($id) && Person::find((int) $id) !== null ? $this->refuser('personne', $id, 'invitation hors périmètre') : $this->abort(404);
        }
        $retour = '/gestion/personnes/' . $personne['id'] . '/';
        if (!self::peutInviter($me)) {
            $this->refuser('personne', $id, 'invitation non permise');
        }
        $email = User::normalizeEmail((string) ($personne['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('_notice', 'Ajoutez d’abord une adresse e-mail valide sur la fiche.');
            $this->redirect($retour);
        }
        $compte = Database::connection()->prepare('SELECT * FROM users WHERE person_id = ? LIMIT 1');
        $compte->execute([(int) $personne['id']]);
        $compte = $compte->fetch() ?: null;
        if ($compte !== null && $compte['last_login_at'] !== null) {
            Session::flash('_notice', 'Ce client utilise déjà son espace. S’il a oublié son mot de passe, il clique sur « Mot de passe oublié ».');
            $this->redirect($retour);
        }
        if ($compte === null) {
            $autre = User::findByEmail($email);
            if ($autre !== null) {
                Session::flash('_notice', 'Un compte existe déjà avec cette adresse. L’administrateur peut relier les deux fiches dans « Fiches à rapprocher ».');
                $this->redirect($retour);
            }
            $compte = User::createClientForPerson($personne + ['email' => $email], (int) $me['id']);
        }
        $jeton = \App\Models\PasswordReset::issue((int) $compte['id'], \App\Models\PasswordReset::INVITATION_MINUTES);
        Notifier::clientInvitation($compte, $jeton, trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? '')));
        Audit::log('client_invite', 'personne', (string) $personne['id'], ['compte' => (int) $compte['id']]);
        Session::flash('_success', 'Invitation envoyée à ' . $email . ' : le lien est valable 72 heures.');
        $this->redirect($retour);
    }

    /** L'accueil et les postes qui suivent les dossiers invitent ; pas la comptabilité ni la prospection. */
    public static function peutInviter(array $me): bool
    {
        return array_intersect(Access::postes($me), ['admin', 'secretaire', 'conseiller', 'orientation', 'traitement']) !== [];
    }

    /** Ouvrir un dossier depuis la fiche (E7, N6, N7). */
    public function ouvrirDossier(string $id): void
    {
        $me = Auth::user();
        $personne = ctype_digit($id) ? Person::find((int) $id) : null;
        if ($personne === null) {
            $this->abort(404);
        }
        if (!Access::peutOuvrirDossier($me, (int) $personne['id'])) {
            $this->refuser('personne', $id, 'ouverture de dossier non permise');
        }
        $modele = (string) ($_POST['template_id'] ?? '');
        $conseiller = (string) ($_POST['conseiller_id'] ?? '');
        try {
            [$dossier, $nouveau] = OuvertureDossier::ouvrir($me, $personne, [
                'service' => FormInput::text('service', 30),
                // Phase 12 : pays couvert ou « Autre pays » (texte libre), motif, démarche automatique
                'destination' => ($pays = FormInput::text('destination', 120)) === '' ? '' : \App\Services\Demarches::paysSaisi($pays, FormInput::text('destination_autre', 120)),
                'purpose' => FormInput::text('purpose', 40),
                'auto' => $modele === 'auto',
                'intake' => FormInput::text('intake', 40),
                'template_id' => ctype_digit($modele) ? (int) $modele : null,
                'conseiller_id' => ctype_digit($conseiller) ? (int) $conseiller : null,
                'token' => FormInput::text('open_token', 32),
            ]);
        } catch (\DomainException $exception) {
            $this->back(['ouvrir' => $exception->getMessage()], '/gestion/personnes/' . $personne['id'] . '/#ouvrir');
        }
        Session::flash('_success', $nouveau ? 'Dossier ' . $dossier['reference'] . ' ouvert.' : 'Ce dossier était déjà ouvert : ' . $dossier['reference'] . '.');
        if ($nouveau && $modele === 'auto' && empty($dossier['template_id'])) {
            Session::flash('_notice', 'Aucune démarche publiée ne correspond à ce service et à ce pays : le dossier n’a ni étapes ni pièces. Demandez les pièces une à une.');
        }
        redirect_to('/gestion/dossiers/' . $dossier['reference'] . '/');
    }

    /**
     * Visibilité et texte d'une note. La visibilité n'a AUCUNE valeur par défaut (E1) : null si absente ou inconnue.
     *
     * @return array{0: ?string, 1: string}
     */
    public static function saisieNote(): array
    {
        $visibilite = is_string($_POST['visibility'] ?? null) && isset(Note::VISIBILITES[$_POST['visibility']]) ? $_POST['visibility'] : null;

        return [$visibilite, FormInput::multiline('body', Note::LONGUEUR_MAX)];
    }

    public function create(): void
    {
        $me = Auth::user();
        if (!Access::peutCreerPersonne($me)) {
            $this->refuser('personne', 'nouvelle', 'création non permise');
        }

        $formulaires = Session::get('creation_personnes', []);
        $jeton = bin2hex(random_bytes(16));
        $formulaires[$jeton] = 0;
        Session::set('creation_personnes', array_slice($formulaires, -30, null, true));

        $this->page('personne-nouvelle', 'personnes', 'Nouvelle personne', [
            'jetonCreation' => $jeton,
            'agences' => Database::connection()->query('SELECT id, name FROM agencies ORDER BY is_head DESC, name')->fetchAll(),
            'origineParDefaut' => in_array('secretaire', Access::postes($me), true) ? 'visite' : 'site',
        ]);
    }

    public function store(): void
    {
        $me = Auth::user();
        if (!Access::peutCreerPersonne($me)) {
            $this->refuser('personne', 'nouvelle', 'création non permise');
        }
        $jeton = $_POST['creation_token'] ?? null;
        $formulaires = Session::get('creation_personnes', []);
        if (!is_string($jeton) || !isset($formulaires[$jeton])) {
            $this->back(['creation' => 'Ouvrez à nouveau le formulaire avant de l’envoyer.'], '/gestion/personnes/nouvelle/');
        }
        if ($formulaires[$jeton] > 0) {
            redirect_to('/gestion/personnes/' . $formulaires[$jeton] . '/');
        }
        $data = [
            'first_name' => FormInput::text('first_name', 80),
            'last_name' => FormInput::text('last_name', 80),
            'email' => mb_strtolower(FormInput::text('email', 190)),
            'phone' => FormInput::phone('phone'),
            'profile' => FormInput::text('profile', 20),
            'birth_date' => FormInput::text('birth_date', 10),
            'timezone' => FormInput::text('timezone', 40),
            'agency_id' => FormInput::text('agency_id', 3),
            'details' => \App\Services\FicheDetails::json(\App\Services\FicheDetails::lire(\App\Services\FicheDetails::CLIENT)),
        ];
        $origin = FormInput::text('origin', 20);
        $errors = [];
        if ($data['first_name'] === '') {
            $errors['first_name'] = 'Indiquez le prénom.';
        }
        if ($data['last_name'] === '') {
            $errors['last_name'] = 'Indiquez le nom.';
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse e-mail invalide.';
        }
        if ($data['phone'] !== '' && !FormInput::validPhone($data['phone'])) {
            $errors['phone'] = 'Numéro de téléphone invalide.';
        }
        if ($data['email'] === '' && $data['phone'] === '') {
            $errors['phone'] = 'Indiquez au moins un téléphone ou une adresse e-mail.';
        }
        if (!isset(Person::PROFILS[$data['profile']])) {
            $data['profile'] = null;
        }
        $naissance = $data['birth_date'] !== '' ? FormInput::date($data['birth_date']) : null;
        if ($data['birth_date'] !== '' && ($naissance === null || $naissance > FormInput::today())) {
            $errors['birth_date'] = 'Date de naissance invalide.';
        }
        $data['birth_date'] = $naissance?->format('Y-m-d');
        if (!in_array($data['timezone'], \DateTimeZone::listIdentifiers(), true)) {
            $data['timezone'] = 'Africa/Dakar';
        }
        $agence = ctype_digit($data['agency_id']) ? Database::connection()->prepare('SELECT id FROM agencies WHERE id = ?') : null;
        $agence?->execute([(int) $data['agency_id']]);
        $data['agency_id'] = $agence !== null && $agence->fetchColumn() ? (int) $data['agency_id'] : null;
        if (!in_array($origin, ['site', 'visite', 'prospect'], true)) {
            $origin = 'visite';
        }
        if ($errors !== []) {
            $this->back($errors, '/gestion/personnes/nouvelle/');
        }

        // Aucune fusion automatique : un e-mail déjà connu marque la fiche « à rapprocher » (phase 4)
        $personne = Person::create($data, $origin, (int) $me['id'], Person::emailConnu($data['email']));
        $formulaires[$jeton] = (int) $personne['id'];
        Session::set('creation_personnes', $formulaires);
        Audit::log('personne_creee', 'personne', (string) $personne['id'], ['origine' => $origin]);
        Session::flash('_success', 'Fiche créée' . ($personne['to_reconcile'] ? ' : cette adresse e-mail est déjà connue, la fiche est marquée « à rapprocher ».' : '.'));
        redirect_to('/gestion/personnes/' . $personne['id'] . '/');
    }
}
