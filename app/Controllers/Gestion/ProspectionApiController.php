<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Prospect;
use App\Models\ProspectCatalog;
use App\Services\Access;
use App\Services\Explorateur;

/**
 * Données de l'explorateur de la prospection (docs/plan-refonte-gestion-3.md, étapes 14 et 15) :
 * campagnes → établissements → niveaux → prospects, chaque niveau filtré par les choix précédents,
 * par la recherche saisie et par le périmètre du compte (Access::prospectsSql).
 */
final class ProspectionApiController extends EspaceController
{
    private const TONS = ['nouveau' => 'blue', 'contacte' => 'amber', 'interesse' => 'green', 'a-rappeler' => 'amber', 'non-interesse' => 'grey', 'transmis' => 'green'];

    /** Filtres communs des prospects (campagne, établissement, niveau, vue) ajoutés à la jointure. */
    private function filtres(array $actor): array
    {
        [$scope, $params] = Access::prospectsSql($actor, 'pr');
        $sql = $scope;
        if (($c = Explorateur::entier('campagne')) > 0) {
            $sql .= ' AND pr.campaign_id = ?';
            $params[] = $c;
        }
        if (($s = Explorateur::entier('ecole')) > 0) {
            $sql .= ' AND pr.school_id = ?';
            $params[] = $s;
        }
        if (($n = Explorateur::texte('niveau', 80)) !== '') {
            $sql .= ' AND pr.level = ?';
            $params[] = $n;
        }
        $vue = Explorateur::texte('vue', 20);
        if ($vue === 'libres') {
            $sql .= " AND pr.assigned_to IS NULL AND pr.state <> 'transmis'";
        } elseif ($vue === 'relances') {
            $sql .= " AND pr.state = 'a-rappeler' AND pr.follow_up_on <= ?";
            $params[] = Prospect::today($actor);
        } elseif (isset(Prospect::STATES[$vue])) {
            $sql .= ' AND pr.state = ?';
            $params[] = $vue;
        }

        return [$sql, $params];
    }

    private function agence(array $actor, string $col): array
    {
        return in_array('admin', Access::postes($actor), true) ? ['', []] : [" AND {$col} = ?", [(int) ($actor['agency_id'] ?? 0)]];
    }

    private static function compteurs(): string
    {
        return "COUNT(pr.id) AS n, COALESCE(SUM(pr.state = 'a-rappeler'), 0) AS rappeler, COALESCE(SUM(pr.state = 'interesse'), 0) AS interesses,
            COALESCE(SUM(pr.state = 'transmis'), 0) AS transmis, COALESCE(SUM(pr.assigned_to IS NULL AND pr.state <> 'transmis'), 0) AS libres";
    }

    public function campagnes(): void
    {
        $actor = Auth::user();
        [$filtre, $params] = $this->filtres($actor);
        [$agence, $agenceParams] = $this->agence($actor, 'c.agency_id');
        $q = Explorateur::recherche();
        $where = 'a.active = 1' . $agence . ($q !== '' ? ' AND LOWER(c.name) LIKE ?' : '');
        $restreint = Explorateur::entier('ecole') > 0 || Explorateur::texte('vue', 20) !== '';
        $s = Database::connection()->prepare('SELECT c.id, c.name, c.starts_on, c.ends_on, c.target, c.description, ' . self::compteurs() . ',
                COUNT(DISTINCT pr.school_id) AS ecoles
            FROM prospect_campaigns c JOIN agencies a ON a.id = c.agency_id LEFT JOIN prospects pr ON pr.campaign_id = c.id AND ' . $filtre . '
            WHERE ' . $where . ' GROUP BY c.id, c.name, c.starts_on, c.ends_on, c.target, c.description' . ($restreint ? ' HAVING n > 0' : '') . '
            ORDER BY c.starts_on DESC, c.name');
        $s->execute([...$params, ...$agenceParams, ...($q !== '' ? [Explorateur::like($q)] : [])]);
        $today = Prospect::today($actor);
        $etats = ['en-cours' => ['En cours', 'green'], 'a-venir' => ['À venir', 'blue'], 'terminee' => ['Terminée', 'grey']];
        $lignes = array_map(static function (array $c) use ($today, $etats): array {
            [$libelle, $ton] = $etats[ProspectCatalog::etatCampagne($c, $today)];
            $objectif = (int) ($c['target'] ?? 0);

            return [
                'id' => (int) $c['id'],
                'libelle' => $c['name'],
                'params' => ['campagne' => (int) $c['id']],
                'cellules' => [
                    'campagne' => ['titre' => $c['name'], 'sous' => date('d/m/Y', strtotime($c['starts_on'])) . ($c['ends_on'] ? ' → ' . date('d/m/Y', strtotime($c['ends_on'])) : ' → sans fin'), 'icone' => 'flag', 'ton' => 'ok'],
                    'etat' => ['libelle' => $libelle, 'ton' => $ton],
                    'ecoles' => (int) $c['ecoles'],
                    'collecte' => $objectif > 0 ? ['pct' => min(100, (int) round(100 * (int) $c['n'] / $objectif)), 'texte' => $c['n'] . ' / ' . $objectif] : (int) $c['n'],
                    'rappeler' => (int) $c['rappeler'],
                    'interesses' => (int) $c['interesses'],
                    'transmis' => (int) $c['transmis'],
                ],
            ];
        }, $s->fetchAll());
        // Mini-cartes de la page Campagnes : en cours, à venir, terminées
        $etat = Explorateur::texte('etat', 20);
        if (in_array($etat, ['en-cours', 'a-venir', 'terminees'], true)) {
            $lignes = array_values(array_filter($lignes, static fn (array $l): bool => $l['cellules']['etat']['libelle'] === ['en-cours' => 'En cours', 'a-venir' => 'À venir', 'terminees' => 'Terminée'][$etat]));
        }
        [$page, $total, $numero] = Explorateur::decouper($lignes, Explorateur::page());
        Explorateur::repondre($page, $total, $numero);
    }

    public function etablissements(): void
    {
        $actor = Auth::user();
        [$filtre, $params] = $this->filtres($actor);
        [$agence, $agenceParams] = $this->agence($actor, 's.agency_id');
        $q = Explorateur::recherche();
        $where = 'a.active = 1' . $agence . ($q !== '' ? ' AND (LOWER(s.name) LIKE ? OR LOWER(s.city) LIKE ? OR LOWER(COALESCE(s.contact_name, \'\')) LIKE ?)' : '');
        // Depuis une campagne ou une vue : seulement les établissements touchés ; sinon (page Établissements) tous
        $restreint = Explorateur::entier('campagne') > 0 || Explorateur::texte('vue', 20) !== '';
        $s = Database::connection()->prepare('SELECT s.id, s.name, s.city, s.school_type, s.contact_name, s.phone, s.active, ' . self::compteurs() . ',
                COUNT(DISTINCT pr.level) AS niveaux, COUNT(DISTINCT pr.campaign_id) AS campagnes
            FROM prospect_schools s JOIN agencies a ON a.id = s.agency_id LEFT JOIN prospects pr ON pr.school_id = s.id AND ' . $filtre . '
            WHERE ' . $where . ' GROUP BY s.id, s.name, s.city, s.school_type, s.contact_name, s.phone, s.active' . ($restreint ? ' HAVING n > 0' : '') . '
            ORDER BY n DESC, s.name');
        $like = Explorateur::like($q);
        $s->execute([...$params, ...$agenceParams, ...($q !== '' ? [$like, $like, $like] : [])]);
        $lignes = array_map(static fn (array $e): array => [
            'id' => (int) $e['id'],
            'libelle' => $e['name'],
            'params' => ['ecole' => (int) $e['id']],
            'cellules' => [
                'etablissement' => ['titre' => $e['name'], 'sous' => trim($e['city'] . ' · ' . (ProspectCatalog::TYPES[$e['school_type'] ?? ''] ?? ''), ' ·'), 'icone' => 'building', 'ton' => 'rdv'],
                'contact' => ['titre' => $e['contact_name'] ?: '—', 'sous' => $e['phone'] ?: ''],
                'prospects' => (int) $e['n'],
                'niveaux' => (int) $e['niveaux'],
                'campagnes' => (int) $e['campagnes'],
                'rappeler' => (int) $e['rappeler'],
                'transmis' => (int) $e['transmis'],
                'etat' => $e['active'] ? ['libelle' => 'Actif', 'ton' => 'green'] : ['libelle' => 'Inactif', 'ton' => 'grey'],
            ],
        ], $s->fetchAll());
        [$page, $total, $numero] = Explorateur::decouper($lignes, Explorateur::page());
        Explorateur::repondre($page, $total, $numero);
    }

    public function niveaux(): void
    {
        $actor = Auth::user();
        [$filtre, $params] = $this->filtres($actor);
        $q = Explorateur::recherche();
        $s = Database::connection()->prepare('SELECT pr.level, ' . self::compteurs() . ' FROM prospects pr JOIN people p ON p.id = pr.person_id AND p.merged_into IS NULL
            WHERE ' . $filtre . ($q !== '' ? ' AND LOWER(pr.level) LIKE ?' : '') . ' GROUP BY pr.level');
        $s->execute([...$params, ...($q !== '' ? [Explorateur::like($q)] : [])]);
        $ordre = array_flip(Prospect::niveaux());
        $rangs = $s->fetchAll();
        usort($rangs, static fn (array $a, array $b): int => ($ordre[$a['level']] ?? 999) <=> ($ordre[$b['level']] ?? 999) ?: strcmp($a['level'], $b['level']));
        $lignes = array_map(static fn (array $l): array => [
            'id' => $l['level'],
            'libelle' => $l['level'],
            'params' => ['niveau' => $l['level']],
            'cellules' => [
                'niveau' => ['titre' => $l['level'], 'sous' => self::cycle($l['level']), 'icone' => 'route', 'ton' => 'ori'],
                'prospects' => (int) $l['n'],
                'libres' => (int) $l['libres'],
                'rappeler' => (int) $l['rappeler'],
                'interesses' => (int) $l['interesses'],
                'transmis' => (int) $l['transmis'],
            ],
        ], $rangs);
        [$page, $total, $numero] = Explorateur::decouper($lignes, Explorateur::page());
        Explorateur::repondre($page, $total, $numero);
    }

    public function prospects(): void
    {
        $actor = Auth::user();
        [$filtre, $params] = $this->filtres($actor);
        $q = Explorateur::recherche();
        $where = $filtre . ' AND p.merged_into IS NULL';
        if ($q !== '') {
            $like = Explorateur::like($q);
            $chiffres = preg_replace('/\D/', '', $q);
            $where .= " AND (LOWER(CONCAT(p.first_name, ' ', p.last_name)) LIKE ? OR LOWER(COALESCE(p.email, '')) LIKE ? OR LOWER(COALESCE(pr.parent_name, '')) LIKE ?"
                . ($chiffres !== '' && strlen($chiffres) >= 3 ? ' OR REPLACE(COALESCE(p.phone, \'\'), \' \', \'\') LIKE ? OR COALESCE(pr.parent_phone, \'\') LIKE ?' : '') . ')';
            array_push($params, $like, $like, $like);
            if ($chiffres !== '' && strlen($chiffres) >= 3) {
                array_push($params, '%' . $chiffres . '%', '%' . $chiffres . '%');
            }
        }
        $db = Database::connection();
        $c = $db->prepare("SELECT COUNT(*) FROM prospects pr JOIN people p ON p.id = pr.person_id WHERE {$where}");
        $c->execute($params);
        $total = (int) $c->fetchColumn();
        $page = min(Explorateur::page(), max(1, (int) ceil($total / Explorateur::PAR_PAGE)));
        $s = $db->prepare("SELECT pr.id, pr.level, pr.state, pr.follow_up_on, pr.parent_name, pr.parent_phone, p.first_name, p.last_name, p.phone, p.email,
                s.name AS school, CONCAT(u.first_name, ' ', u.last_name) AS assignee
            FROM prospects pr JOIN people p ON p.id = pr.person_id JOIN prospect_schools s ON s.id = pr.school_id LEFT JOIN users u ON u.id = pr.assigned_to
            WHERE {$where} ORDER BY pr.state = 'a-rappeler' AND pr.follow_up_on IS NOT NULL DESC, pr.follow_up_on, p.last_name, p.first_name
            LIMIT " . Explorateur::PAR_PAGE . ' OFFSET ' . (($page - 1) * Explorateur::PAR_PAGE));
        $s->execute($params);
        $lignes = array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'libelle' => $r['first_name'] . ' ' . $r['last_name'],
            'selectionnable' => $r['state'] !== 'transmis',
            'cellules' => [
                'prospect' => ['titre' => $r['first_name'] . ' ' . $r['last_name'], 'sous' => $r['phone'] ?: ($r['email'] ?: 'Sans coordonnées'), 'initiales' => Explorateur::initiales($r['first_name'], $r['last_name']), 'ton' => 'pro'],
                'parent' => ['titre' => $r['parent_name'] ?: '—', 'sous' => $r['parent_phone'] ?: ''],
                'niveau' => ['titre' => $r['level'], 'sous' => $r['school']],
                'suivi' => ['libelle' => Prospect::STATES[$r['state']] ?? $r['state'], 'ton' => self::TONS[$r['state']] ?? 'grey'],
                'commerciale' => $r['assignee'] ?: 'Non attribué',
                'relance' => $r['follow_up_on'] ? date('d/m/Y', strtotime($r['follow_up_on'])) : '—',
            ],
        ], $s->fetchAll());
        Explorateur::repondre($lignes, $total, $page);
    }

    private static function cycle(string $niveau): string
    {
        foreach (Prospect::NIVEAUX as $cycle => $niveaux) {
            if (in_array($niveau, $niveaux, true)) {
                return $cycle;
            }
        }

        return 'Niveau saisi librement';
    }
}
