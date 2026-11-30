<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Core\Session;
use App\Models\Prospect;
use App\Models\ProspectCatalog;
use App\Services\Access;
use App\Services\Audit;
use App\Services\FormInput;
use DomainException;

/**
 * Établissements et campagnes de prospection, chacun sur sa page (docs/plan-refonte-gestion-2.md, étape 7).
 * Lecture : tout poste qui voit les prospects. Création et modification : administrateur et prospection.
 */
final class ProspectionCatalogueController extends EspaceController
{
    private const ECOLES = '/gestion/prospects/etablissements/';
    private const CAMPAGNES = '/gestion/prospects/campagnes/';

    public function etablissements(): void
    {
        $actor = Auth::user();
        $q = mb_substr(trim($this->filter('q') ?? ''), 0, 80);
        $type = $this->filter('type') ?? '';
        $etat = $this->filter('etat') ?? '';
        $toutes = ProspectCatalog::schools($actor);
        $this->page('prospection-etablissements', 'prospects', 'Établissements', [
            'ecoles' => $q === '' && $type === '' && $etat === '' ? $toutes : ProspectCatalog::schools($actor, $q, $type, $etat),
            'toutes' => $toutes,
            'q' => $q, 'type' => $type, 'etat' => $etat,
            'manage' => Access::gereCampagnes($actor),
            'agencies' => Prospect::catalog($actor)['agencies'],
            'me' => $actor,
        ]);
    }

    public function etablissement(string $id): void
    {
        $actor = Auth::user();
        $ecole = ctype_digit($id) ? ProspectCatalog::school($actor, (int) $id) : null;
        if ($ecole === null) {
            $this->abort(404);
        }
        $this->page('prospection-etablissement', 'prospects', $ecole['name'], [
            'ecole' => $ecole,
            'manage' => Access::gereCampagnes($actor),
            'agencies' => Prospect::catalog($actor)['agencies'],
            'me' => $actor,
        ]);
    }

    public function campagnes(): void
    {
        $actor = Auth::user();
        $etat = $this->filter('etat') ?? '';
        $toutes = ProspectCatalog::campaigns($actor);
        $this->page('prospection-campagnes', 'prospects', 'Campagnes', [
            'campagnes' => $etat === '' ? $toutes : ProspectCatalog::campaigns($actor, $etat),
            'toutes' => $toutes,
            'etat' => $etat,
            'today' => Prospect::today($actor),
            'manage' => Access::gereCampagnes($actor),
            'agencies' => Prospect::catalog($actor)['agencies'],
            'me' => $actor,
        ]);
    }

    /** Fiche d'une campagne (en-tête de l'explorateur, docs/plan-refonte-gestion-3.md, étape 15). */
    public function campagne(string $id): void
    {
        $actor = Auth::user();
        $campagne = null;
        foreach (ctype_digit($id) ? ProspectCatalog::campaigns($actor) : [] as $c) {
            if ((int) $c['id'] === (int) $id) {
                $campagne = $c;
            }
        }
        if ($campagne === null) {
            $this->abort(404);
        }
        $this->page('prospection-campagne', 'prospects', $campagne['name'], [
            'campagne' => $campagne,
            'today' => Prospect::today($actor),
            'manage' => Access::gereCampagnes($actor),
            'agencies' => Prospect::catalog($actor)['agencies'],
        ]);
    }

    public function enregistrerEtablissement(): void
    {
        $this->etablissementDepuis(self::ECOLES);
    }

    /** Campagne (ou, pour compatibilité, établissement avec kind=school). */
    public function enregistrerCampagne(): void
    {
        if (($_POST['kind'] ?? '') === 'school') {
            $this->etablissementDepuis(self::CAMPAGNES);
        }
        $actor = $this->gestionnaire();
        $id = ctype_digit((string) ($_POST['id'] ?? '')) ? (int) $_POST['id'] : null;
        try {
            $id = ProspectCatalog::saveCampaign($actor, [
                'agency' => (int) ($_POST['agency'] ?? $actor['agency_id'] ?? 0),
                'name' => FormInput::text('name', 150),
                'start' => FormInput::text('start', 11),
                'end' => FormInput::text('end', 11),
                'description' => FormInput::multiline('description', 500),
                'target' => preg_replace('/\D/', '', FormInput::text('target', 9)),
            ], $id);
        } catch (DomainException $exception) {
            $this->back(['campagne' => $exception->getMessage(), 'prospection' => $exception->getMessage()], self::CAMPAGNES);
        }
        Audit::log('campagne', 'campagne', (string) $id, ['action' => isset($_POST['id']) ? 'modification' : 'creation']);
        Session::flash('_success', 'Campagne enregistrée.');
        // Retour sur la page des campagnes, la campagne rouverte
        redirect_to(self::CAMPAGNES . '?campagne=' . $id);
    }

    private function etablissementDepuis(string $retour): never
    {
        $actor = $this->gestionnaire();
        $id = ctype_digit((string) ($_POST['id'] ?? '')) ? (int) $_POST['id'] : null;
        try {
            $id = ProspectCatalog::saveSchool($actor, [
                'agency' => (int) ($_POST['agency'] ?? $actor['agency_id'] ?? 0),
                'name' => FormInput::text('name', 150),
                'type' => FormInput::text('school_type', 40),
                'city' => FormInput::text('city', 100),
                'address' => FormInput::text('address', 190),
                'phone' => FormInput::phone('phone'),
                'contact' => FormInput::text('contact_name', 120),
                'contact_role' => FormInput::text('contact_role', 80),
                'notes' => FormInput::multiline('notes', 500),
                'active' => !isset($_POST['id']) || !empty($_POST['active']),
            ], $id);
        } catch (DomainException $exception) {
            $this->back(['etablissement' => $exception->getMessage(), 'prospection' => $exception->getMessage()], $retour);
        }
        Audit::log('etablissement', 'etablissement', (string) $id, ['action' => isset($_POST['id']) ? 'modification' : 'creation']);
        Session::flash('_success', 'Établissement enregistré.');
        // Retour sur la page des établissements, fiche de l'établissement rouverte
        redirect_to(isset($_POST['id']) ? self::ECOLES . '?ecole=' . $id : $retour);
    }

    private function gestionnaire(): array
    {
        $actor = Auth::user();
        if (!Access::gereCampagnes($actor)) {
            $this->refuser('prospection', 'campagnes', 'action réservée à la prospection');
        }

        return $actor;
    }
}
