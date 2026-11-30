<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Models\Prospect;

/**
 * Configuration de l'explorateur de la prospection (docs/plan-refonte-gestion-3.md, étape 15), commune aux pages
 * Prospects (campagne → établissement → niveau → prospect), Établissements (établissement → campagne → niveau →
 * prospect) et Campagnes (campagne → établissement → niveau → prospect). La fiche du prospect clôt la cascade.
 */
final class ProspectionExplorateur
{
    private const API = '/gestion/api/prospection/';

    public static function niveaux(array $actor, string $depuis): array
    {
        $ficheProspect = url('/gestion/prospects/{id}/') . '?fragment=1' . ($depuis !== 'prospects' ? '&depuis=' . $depuis : '');
        $campagnes = [
            ['cle' => 'campagne', 'libelle' => 'Campagne', 'type' => 'perso'],
            ['cle' => 'etat', 'libelle' => 'État', 'type' => 'badge'],
            ['cle' => 'ecoles', 'libelle' => 'Établissements', 'type' => 'nombre', 'secondaire' => true],
            ['cle' => 'collecte', 'libelle' => 'Prospects', 'type' => 'progression'],
            ['cle' => 'rappeler', 'libelle' => 'À rappeler', 'type' => 'nombre'],
            ['cle' => 'interesses', 'libelle' => 'Intéressés', 'type' => 'nombre', 'secondaire' => true],
            ['cle' => 'transmis', 'libelle' => 'Transmis', 'type' => 'nombre'],
        ];
        $ecoles = [
            ['cle' => 'etablissement', 'libelle' => 'Établissement', 'type' => 'perso'],
            ['cle' => 'contact', 'libelle' => 'Contact', 'type' => 'texte'],
            ['cle' => 'prospects', 'libelle' => 'Prospects', 'type' => 'nombre'],
            ['cle' => 'niveaux', 'libelle' => 'Niveaux', 'type' => 'nombre', 'secondaire' => true],
            ['cle' => 'rappeler', 'libelle' => 'À rappeler', 'type' => 'nombre'],
            ['cle' => 'transmis', 'libelle' => 'Transmis', 'type' => 'nombre'],
        ];
        $niveaux = [
            ['cle' => 'niveau', 'libelle' => 'Niveau', 'type' => 'perso'],
            ['cle' => 'prospects', 'libelle' => 'Prospects', 'type' => 'nombre'],
            ['cle' => 'libres', 'libelle' => 'Non attribués', 'type' => 'nombre', 'secondaire' => true],
            ['cle' => 'rappeler', 'libelle' => 'À rappeler', 'type' => 'nombre'],
            ['cle' => 'interesses', 'libelle' => 'Intéressés', 'type' => 'nombre', 'secondaire' => true],
            ['cle' => 'transmis', 'libelle' => 'Transmis', 'type' => 'nombre'],
        ];
        $prospects = [
            ['cle' => 'prospect', 'libelle' => 'Élève', 'type' => 'perso'],
            ['cle' => 'parent', 'libelle' => 'Parent', 'type' => 'texte'],
            ['cle' => 'niveau', 'libelle' => 'Niveau', 'type' => 'texte'],
            ['cle' => 'suivi', 'libelle' => 'Suivi', 'type' => 'badge'],
            ['cle' => 'commerciale', 'libelle' => 'Commerciale', 'type' => 'texte'],
            ['cle' => 'relance', 'libelle' => 'Relance', 'type' => 'texte', 'secondaire' => true],
        ];
        $selection = null;
        if (Access::gereCampagnes($actor)) {
            $commerciales = array_values(array_filter(\App\Models\User::staff(true), static fn (array $u): bool => $u['role'] === 'commerciale'
                && (in_array('admin', Access::postes($actor), true) || (int) $u['agency_id'] === (int) ($actor['agency_id'] ?? 0))));
            if ($commerciales !== []) {
                $selection = ['action' => url('/gestion/prospects/attribuer/'), 'csrf' => Session::csrfToken(),
                    'commerciales' => array_map(static fn (array $u): array => ['id' => (int) $u['id'], 'nom' => $u['first_name'] . ' ' . $u['last_name']], $commerciales)];
            }
        }

        return [
            'campagnes' => ['titre' => 'Campagnes', 'source' => url(self::API . 'campagnes'), 'recherche' => 'Rechercher une campagne', 'vide' => 'Aucune campagne.',
                'colonnes' => $campagnes, 'suivant' => $depuis === 'etablissements' ? 'niveaux' : 'etablissements',
                'entete' => $depuis === 'campagnes' ? null : null],
            'etablissements' => ['titre' => 'Établissements', 'source' => url(self::API . 'etablissements'), 'recherche' => 'Rechercher un établissement, une ville, un contact',
                'vide' => 'Aucun établissement touché.', 'colonnes' => $ecoles, 'suivant' => 'niveaux',
                'entete' => $depuis === 'campagnes' ? url('/gestion/prospects/campagnes/{id}/') . '?fragment=1' : null],
            'niveaux' => ['titre' => 'Niveaux', 'source' => url(self::API . 'niveaux'), 'recherche' => 'Rechercher un niveau', 'vide' => 'Aucun prospect pour ce choix.',
                'colonnes' => $niveaux, 'suivant' => 'prospects'],
            'prospects' => ['titre' => 'Prospects', 'source' => url(self::API . 'prospects'), 'recherche' => 'Nom, téléphone, e-mail ou parent', 'vide' => 'Aucun prospect.',
                'colonnes' => $prospects, 'fiche' => $ficheProspect, 'selection' => $selection],
        ];
    }

    /** Icônes du serveur utilisées par l'explorateur (le navigateur ne les compose pas). */
    public static function icones(): array
    {
        require_once BASE_PATH . '/app/Views/gestion/icones.php';
        $icones = [];
        foreach (['search', 'chevron', 'collapse', 'close', 'flag', 'building', 'route', 'folder', 'wallet', 'users', 'tag'] as $nom) {
            $icones[$nom] = gestion_icone($nom, 18);
        }

        return $icones;
    }
}
