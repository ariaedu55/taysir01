<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Services\Access;
use App\Services\FormInput;
use DomainException;

/**
 * Établissements et campagnes de prospection (docs/plan-refonte-gestion-2.md, étape 7) : listes avec indicateurs,
 * fiche d'un établissement, création et modification. Les compteurs de prospects respectent le périmètre du compte.
 */
final class ProspectCatalog extends Model
{
    public const TYPES = [
        'lycee' => 'Lycée', 'college' => 'Collège / CEM', 'universite' => 'Université', 'ecole-sup' => 'École supérieure',
        'formation' => 'Centre de formation', 'autre' => 'Autre',
    ];

    /** Agences visibles : toutes pour l'administrateur, la sienne sinon. */
    private static function agence(array $actor): array
    {
        $agency = in_array('admin', Access::postes($actor), true) ? null : (int) ($actor['agency_id'] ?? 0);

        return $agency === null ? ['', []] : [' AND s.agency_id = ?', [$agency]];
    }

    public static function schools(array $actor, string $query = '', string $type = '', string $etat = ''): array
    {
        [$where, $params] = self::agence($actor);
        [$scope, $scopeParams] = Access::prospectsSql($actor);
        if ($query !== '') {
            $where .= ' AND (s.name LIKE ? OR s.city LIKE ? OR s.contact_name LIKE ?)';
            $like = '%' . $query . '%';
            array_push($params, $like, $like, $like);
        }
        if (isset(self::TYPES[$type])) {
            $where .= ' AND s.school_type = ?';
            $params[] = $type;
        }
        if ($etat === 'actifs' || $etat === 'inactifs') {
            $where .= ' AND s.active = ' . ($etat === 'actifs' ? '1' : '0');
        }

        return static::query("SELECT s.*, a.name AS agency,
                (SELECT COUNT(*) FROM prospects pr WHERE pr.school_id = s.id AND {$scope}) AS prospects,
                (SELECT COUNT(*) FROM prospects pr WHERE pr.school_id = s.id AND pr.state = 'transmis' AND {$scope}) AS transmis,
                (SELECT COUNT(DISTINCT pr.campaign_id) FROM prospects pr WHERE pr.school_id = s.id AND {$scope}) AS campagnes
            FROM prospect_schools s JOIN agencies a ON a.id = s.agency_id
            WHERE a.active = 1{$where} ORDER BY s.active DESC, s.name, s.city", [...$scopeParams, ...$scopeParams, ...$scopeParams, ...$params])->fetchAll();
    }

    public static function school(array $actor, int $id): ?array
    {
        [$where, $params] = self::agence($actor);
        $school = static::query("SELECT s.*, a.name AS agency FROM prospect_schools s JOIN agencies a ON a.id = s.agency_id WHERE s.id = ?{$where}", [$id, ...$params])->fetch();
        if (!$school) {
            return null;
        }
        [$scope, $scopeParams] = Access::prospectsSql($actor);
        $school['liste'] = static::query("SELECT pr.id, pr.level, pr.state, pr.created_at, p.first_name, p.last_name, p.phone, c.name AS campaign,
                CONCAT(u.first_name, ' ', u.last_name) AS assignee
            FROM prospects pr JOIN people p ON p.id = pr.person_id AND p.merged_into IS NULL JOIN prospect_campaigns c ON c.id = pr.campaign_id
            LEFT JOIN users u ON u.id = pr.assigned_to WHERE pr.school_id = ? AND {$scope} ORDER BY pr.id DESC LIMIT 200", [$id, ...$scopeParams])->fetchAll();
        $school['parCampagne'] = static::query("SELECT c.id, c.name, c.starts_on, c.ends_on, COUNT(*) AS n FROM prospects pr JOIN prospect_campaigns c ON c.id = pr.campaign_id
            WHERE pr.school_id = ? AND {$scope} GROUP BY c.id, c.name, c.starts_on, c.ends_on ORDER BY c.starts_on DESC", [$id, ...$scopeParams])->fetchAll();

        return $school;
    }

    public static function campaigns(array $actor, string $etat = ''): array
    {
        [$where, $params] = self::agence($actor);
        $where = str_replace('s.agency_id', 'c.agency_id', $where);
        [$scope, $scopeParams] = Access::prospectsSql($actor);
        $today = Prospect::today($actor);
        if ($etat === 'en-cours') {
            $where .= ' AND c.starts_on <= ? AND (c.ends_on IS NULL OR c.ends_on >= ?)';
            array_push($params, $today, $today);
        } elseif ($etat === 'a-venir') {
            $where .= ' AND c.starts_on > ?';
            $params[] = $today;
        } elseif ($etat === 'terminees') {
            $where .= ' AND c.ends_on IS NOT NULL AND c.ends_on < ?';
            $params[] = $today;
        }

        return static::query("SELECT c.*, a.name AS agency,
                (SELECT COUNT(*) FROM prospects pr WHERE pr.campaign_id = c.id AND {$scope}) AS collected,
                (SELECT COUNT(*) FROM prospects pr WHERE pr.campaign_id = c.id AND pr.state = 'transmis' AND {$scope}) AS transmis,
                (SELECT COUNT(*) FROM prospects pr WHERE pr.campaign_id = c.id AND pr.state = 'interesse' AND {$scope}) AS interesses,
                (SELECT COUNT(DISTINCT pr.school_id) FROM prospects pr WHERE pr.campaign_id = c.id AND {$scope}) AS schools
            FROM prospect_campaigns c JOIN agencies a ON a.id = c.agency_id WHERE a.active = 1{$where}
            ORDER BY c.starts_on DESC, c.name", [...$scopeParams, ...$scopeParams, ...$scopeParams, ...$scopeParams, ...$params])->fetchAll();
    }

    public static function etatCampagne(array $c, string $today): string
    {
        return $c['starts_on'] > $today ? 'a-venir' : ($c['ends_on'] !== null && $c['ends_on'] < $today ? 'terminee' : 'en-cours');
    }

    /** Création ou modification d'un établissement (administrateur, chargé de prospection). */
    public static function saveSchool(array $actor, array $d, ?int $id): int
    {
        self::controle($actor);
        $agency = self::agenceChoisie($actor, (int) $d['agency']);
        if ($d['name'] === '' || $d['city'] === '') {
            throw new DomainException('Indiquez le nom et la ville de l’établissement.');
        }
        if ($d['type'] !== '' && !isset(self::TYPES[$d['type']])) {
            throw new DomainException('Choisissez un type d’établissement de la liste.');
        }
        if ($d['phone'] !== '' && !FormInput::validPhone($d['phone'])) {
            throw new DomainException('Le numéro de téléphone n’est pas valide.');
        }
        $valeurs = [$agency, $d['name'], $d['type'] ?: null, $d['city'], $d['address'] ?: null, $d['phone'] ?: null, $d['contact'] ?: null,
            $d['contact_role'] ?: null, $d['notes'] ?: null, $d['active'] ? 1 : 0];
        try {
            if ($id !== null) {
                if (self::school($actor, $id) === null) {
                    throw new DomainException('Établissement introuvable.');
                }
                static::query('UPDATE prospect_schools SET agency_id = ?, name = ?, school_type = ?, city = ?, address = ?, phone = ?, contact_name = ?,
                    contact_role = ?, notes = ?, active = ? WHERE id = ?', [...$valeurs, $id]);

                return $id;
            }
            static::query('INSERT INTO prospect_schools (agency_id, name, school_type, city, address, phone, contact_name, contact_role, notes, active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $valeurs);

            return (int) static::db()->lastInsertId();
        } catch (\PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Un établissement de ce nom existe déjà dans cette ville pour l’agence.');
            }
            throw $exception;
        }
    }

    public static function saveCampaign(array $actor, array $d, ?int $id): int
    {
        self::controle($actor);
        $agency = self::agenceChoisie($actor, (int) $d['agency']);
        if ($d['name'] === '' || !FormInput::date($d['start']) || ($d['end'] !== '' && (!FormInput::date($d['end']) || $d['end'] < $d['start']))) {
            throw new DomainException('Indiquez un nom et des dates valides (la fin suit le début).');
        }
        $target = $d['target'] === '' ? null : max(0, (int) $d['target']);
        $valeurs = [$agency, $d['name'], $d['start'], $d['end'] ?: null, $d['description'] ?: null, $target];
        try {
            if ($id !== null) {
                [$where, $params] = self::agence($actor);
                if (!static::query('SELECT 1 FROM prospect_campaigns s WHERE s.id = ?' . $where, [$id, ...$params])->fetchColumn()) {
                    throw new DomainException('Campagne introuvable.');
                }
                static::query('UPDATE prospect_campaigns SET agency_id = ?, name = ?, starts_on = ?, ends_on = ?, description = ?, target = ? WHERE id = ?', [...$valeurs, $id]);

                return $id;
            }
            static::query('INSERT INTO prospect_campaigns (agency_id, name, starts_on, ends_on, description, target) VALUES (?, ?, ?, ?, ?, ?)', $valeurs);

            return (int) static::db()->lastInsertId();
        } catch (\PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Une campagne de ce nom commence déjà à cette date dans l’agence.');
            }
            throw $exception;
        }
    }

    private static function controle(array $actor): void
    {
        if (!Access::gereCampagnes($actor)) {
            throw new DomainException('Seuls l’administrateur et la prospection gèrent les établissements et les campagnes.');
        }
    }

    private static function agenceChoisie(array $actor, int $agency): int
    {
        if (!in_array('admin', Access::postes($actor), true)) {
            $agency = (int) ($actor['agency_id'] ?? 0);
        }
        if (!static::query('SELECT 1 FROM agencies WHERE id = ? AND active = 1', [$agency])->fetchColumn()) {
            throw new DomainException('Choisissez une agence active.');
        }

        return $agency;
    }
}
