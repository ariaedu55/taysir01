<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Appointment;
use App\Models\ServiceRequest;
use App\Services\Explorateur;

/**
 * Données de l'explorateur des soldes et échéances (docs/plan-refonte-gestion-3.md, étape 17) : par dossier,
 * par établissement de l'élève et par service, avec recherche, filtres (retard, solde, soldés) et pages.
 * Accès : module finance (administrateur et comptable).
 */
final class FinanceApiController extends EspaceController
{
    /** Un dossier avec devis par ligne : montants, retard échu, prochaine échéance, établissement et service. */
    private function lignes(): array
    {
        $me = Auth::user();
        $today = (new \DateTimeImmutable('now', Appointment::zone(isset($me['agency_id']) ? (int) $me['agency_id'] : null)))->format('Y-m-d');
        $s = Database::connection()->prepare("SELECT r.id, r.reference, r.first_name, r.last_name, r.status, r.service, r.destination, q.title, q.amount,
                COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.school')), ''),
                    (SELECT s.name FROM prospects pr JOIN prospect_schools s ON s.id = pr.school_id WHERE pr.person_id = r.person_id LIMIT 1)) AS ecole,
                COALESCE((SELECT SUM(p.amount) FROM finance_payments p LEFT JOIN finance_cancellations c ON c.payment_id = p.id
                          WHERE p.request_id = r.id AND c.payment_id IS NULL), 0) AS paid,
                COALESCE((SELECT SUM(i.amount) FROM finance_installments i WHERE i.request_id = r.id AND i.due_date <= ?), 0) AS due,
                (SELECT MIN(i.due_date) FROM finance_installments i WHERE i.request_id = r.id AND i.due_date > ?) AS next_due
            FROM finance_quotes q JOIN service_requests r ON r.id = q.request_id ORDER BY r.updated_at DESC");
        $s->execute([$today, $today]);
        $lignes = $s->fetchAll();
        foreach ($lignes as &$l) {
            $l['ecole'] = ($l['ecole'] ?? '') !== '' && $l['ecole'] !== 'null' ? $l['ecole'] : 'Établissement non renseigné';
            $l['balance'] = max(0, (int) $l['amount'] - (int) $l['paid']);
            $l['overdue'] = max(0, (int) $l['due'] - (int) $l['paid']);
        }
        unset($l);

        // Filtres : vue (retard, solde, soldes), établissement, service, recherche
        $vue = Explorateur::texte('vue', 10);
        $ecole = Explorateur::texte('ecole', 190);
        $service = Explorateur::texte('service', 40);

        return array_values(array_filter($lignes, static fn (array $l): bool => match ($vue) {
            'retard' => $l['overdue'] > 0,
            'solde' => $l['balance'] > 0,
            'soldes' => $l['balance'] === 0,
            default => true,
        } && ($ecole === '' || $l['ecole'] === $ecole) && ($service === '' || $l['service'] === $service)));
    }

    private static function recherche(array $lignes, array $champs): array
    {
        $q = mb_strtolower(Explorateur::recherche());
        if ($q === '') {
            return $lignes;
        }

        return array_values(array_filter($lignes, static function (array $l) use ($q, $champs): bool {
            foreach ($champs as $c) {
                if (str_contains(mb_strtolower((string) ($l[$c] ?? '')), $q)) {
                    return true;
                }
            }

            return false;
        }));
    }

    private static function cellulesMontants(int $devis, int $paye, int $solde, int $retard): array
    {
        $pct = $devis > 0 ? min(100, (int) round(100 * $paye / $devis)) : 0;

        return [
            'devis' => Explorateur::montant($devis),
            'encaisse' => ['pct' => $pct, 'texte' => Explorateur::montant($paye)],
            'solde' => $solde > 0 ? ['libelle' => Explorateur::montant($solde), 'ton' => 'amber'] : ['libelle' => 'Soldé', 'ton' => 'green'],
            'retard' => $retard > 0 ? ['libelle' => Explorateur::montant($retard), 'ton' => 'urgent'] : null,
        ];
    }

    public function dossiers(): void
    {
        $titres = array_column(ServiceRequest::services(), 'title', 'key');
        $lignes = self::recherche(array_map(static fn (array $l): array => $l + ['client' => $l['first_name'] . ' ' . $l['last_name'], 'service_titre' => $titres[$l['service']] ?? $l['service']], $this->lignes()),
            ['client', 'reference', 'title', 'ecole', 'service_titre']);
        $lignes = array_map(static function (array $l): array {
            $c = self::cellulesMontants((int) $l['amount'], (int) $l['paid'], $l['balance'], $l['overdue']);

            return [
                'id' => $l['reference'],
                'libelle' => $l['client'] . ' · ' . $l['reference'],
                'cellules' => [
                    'client' => ['titre' => $l['client'], 'sous' => $l['reference'] . ' · ' . $l['service_titre'], 'initiales' => Explorateur::initiales($l['first_name'], $l['last_name']),
                        'ton' => $l['overdue'] > 0 ? 'urgent' : ($l['balance'] > 0 ? 'ech' : 'ok')],
                    'dossier' => ['titre' => $l['service_titre'], 'sous' => $l['ecole']],
                    'devis' => $c['devis'], 'encaisse' => $c['encaisse'], 'solde' => $c['solde'], 'retard' => $c['retard'],
                    'prochaine' => $l['next_due'] ? date('d/m/Y', strtotime($l['next_due'])) : '—',
                ],
            ];
        }, $lignes);
        [$page, $total, $numero] = Explorateur::decouper($lignes, Explorateur::page());
        Explorateur::repondre($page, $total, $numero);
    }

    /** Regroupement par établissement de l'élève ou par service. */
    private function groupes(string $cle, callable $libelle, string $param, string $icone): void
    {
        $groupes = [];
        foreach ($this->lignes() as $l) {
            $k = $l[$cle];
            $g = &$groupes[$k];
            $g ??= ['cle' => $k, 'nom' => $libelle($k), 'dossiers' => 0, 'devis' => 0, 'paye' => 0, 'solde' => 0, 'retard' => 0, 'enRetard' => 0];
            $g['dossiers']++;
            $g['devis'] += (int) $l['amount'];
            $g['paye'] += (int) $l['paid'];
            $g['solde'] += $l['balance'];
            $g['retard'] += $l['overdue'];
            $g['enRetard'] += $l['overdue'] > 0 ? 1 : 0;
            unset($g);
        }
        $groupes = self::recherche(array_values($groupes), ['nom']);
        usort($groupes, static fn (array $a, array $b): int => $b['solde'] <=> $a['solde'] ?: strcmp($a['nom'], $b['nom']));
        $lignes = array_map(static function (array $g) use ($param, $icone): array {
            $c = self::cellulesMontants($g['devis'], $g['paye'], $g['solde'], $g['retard']);

            return [
                'id' => $g['cle'],
                'libelle' => $g['nom'],
                'params' => [$param => $g['cle']],
                'cellules' => [
                    'groupe' => ['titre' => $g['nom'], 'sous' => $g['dossiers'] . ' dossier' . ($g['dossiers'] > 1 ? 's' : '') . ($g['enRetard'] ? ' · ' . $g['enRetard'] . ' en retard' : ''), 'icone' => $icone, 'ton' => $g['retard'] > 0 ? 'urgent' : 'fin'],
                    'dossiers' => $g['dossiers'],
                    'devis' => $c['devis'], 'encaisse' => $c['encaisse'], 'solde' => $c['solde'], 'retard' => $c['retard'],
                ],
            ];
        }, $groupes);
        [$page, $total, $numero] = Explorateur::decouper($lignes, Explorateur::page());
        Explorateur::repondre($page, $total, $numero);
    }

    public function etablissements(): void
    {
        $this->groupes('ecole', static fn (string $k): string => $k, 'ecole', 'building');
    }

    public function services(): void
    {
        $titres = array_column(ServiceRequest::services(), 'title', 'key');
        $this->groupes('service', static fn (string $k): string => $titres[$k] ?? $k, 'service', 'folder');
    }
}
