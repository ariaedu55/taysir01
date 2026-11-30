<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Services\Audit;
use App\Services\FormInput;
use DomainException;

/**
 * Dépenses de l'agence (docs/plan-refonte-gestion-4.md, étape 22) : saisie, annulation tracée (jamais de suppression),
 * indicateurs du mois et de l'année, résultat du mois (encaissé moins dépensé). Administrateur et comptable.
 */
final class Expense extends Model
{
    public const CATEGORIES = [
        'loyer' => 'Loyer et charges', 'salaires' => 'Salaires et primes', 'transport' => 'Transport et déplacements',
        'frais-consulaires' => 'Frais consulaires', 'frais-ecole' => 'Frais de dossier école', 'publicite' => 'Publicité et communication',
        'prospection' => 'Prospection et campagnes', 'fournitures' => 'Fournitures et matériel', 'energie' => 'Électricité, eau et internet',
        'autre' => 'Autre',
    ];

    public static function find(int $id): ?array
    {
        return static::query("SELECT e.*, a.name AS agency, r.reference, CONCAT(u.first_name, ' ', u.last_name) AS author,
                CONCAT(v.first_name, ' ', v.last_name) AS canceller
            FROM expenses e JOIN agencies a ON a.id = e.agency_id LEFT JOIN service_requests r ON r.id = e.request_id
            JOIN users u ON u.id = e.created_by LEFT JOIN users v ON v.id = e.cancelled_by WHERE e.id = ?", [$id])->fetch() ?: null;
    }

    /** @return list<array> Dépenses filtrées (recherche, catégorie, mois AAAA-MM), les plus récentes d'abord. */
    public static function search(string $q = '', string $categorie = '', string $mois = ''): array
    {
        $where = '1 = 1';
        $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes(mb_strtolower($q), '\\%_') . '%';
            $where .= " AND (LOWER(e.label) LIKE ? OR LOWER(COALESCE(e.beneficiary, '')) LIKE ? OR LOWER(COALESCE(r.reference, '')) LIKE ?)";
            array_push($params, $like, $like, $like);
        }
        if (isset(self::CATEGORIES[$categorie])) {
            $where .= ' AND e.category = ?';
            $params[] = $categorie;
        }
        if (preg_match('/\A\d{4}-\d{2}\z/', $mois)) {
            $where .= ' AND e.spent_on >= ? AND e.spent_on < ?';
            array_push($params, $mois . '-01', (new \DateTimeImmutable($mois . '-01'))->modify('+1 month')->format('Y-m-d'));
        }

        return static::query("SELECT e.*, r.reference, CONCAT(u.first_name, ' ', u.last_name) AS author
            FROM expenses e LEFT JOIN service_requests r ON r.id = e.request_id JOIN users u ON u.id = e.created_by
            WHERE {$where} ORDER BY e.spent_on DESC, e.id DESC LIMIT 2000", $params)->fetchAll();
    }

    /** Indicateurs : mois en cours, mois précédent, année, répartition du mois, encaissé du mois. */
    public static function indicateurs(string $today): array
    {
        $mois = substr($today, 0, 7) . '-01';
        $suivant = (new \DateTimeImmutable($mois))->modify('+1 month')->format('Y-m-d');
        $precedent = (new \DateTimeImmutable($mois))->modify('-1 month')->format('Y-m-d');
        $annee = substr($today, 0, 4) . '-01-01';
        $somme = static fn (string $de, string $a): int => (int) static::query('SELECT COALESCE(SUM(amount), 0) FROM expenses
            WHERE cancelled_at IS NULL AND spent_on >= ? AND spent_on < ?', [$de, $a])->fetchColumn();
        $encaisse = (int) static::query('SELECT COALESCE(SUM(p.amount), 0) FROM finance_payments p LEFT JOIN finance_cancellations c ON c.payment_id = p.id
            WHERE c.payment_id IS NULL AND p.received_on >= ? AND p.received_on < ?', [$mois, $suivant])->fetchColumn();

        return [
            'mois' => $somme($mois, $suivant),
            'precedent' => $somme($precedent, $mois),
            'annee' => $somme($annee, $suivant),
            'encaisse' => $encaisse,
            'nombre' => (int) static::query('SELECT COUNT(*) FROM expenses WHERE cancelled_at IS NULL AND spent_on >= ? AND spent_on < ?', [$mois, $suivant])->fetchColumn(),
            'parCategorie' => static::query('SELECT category, SUM(amount) AS total FROM expenses WHERE cancelled_at IS NULL AND spent_on >= ? AND spent_on < ?
                GROUP BY category ORDER BY total DESC', [$mois, $suivant])->fetchAll(\PDO::FETCH_KEY_PAIR),
        ];
    }

    public static function create(array $actor, array $d): int
    {
        if (!isset(self::CATEGORIES[$d['category']])) {
            throw new DomainException('Choisissez une catégorie.');
        }
        if ($d['label'] === '' || mb_strlen($d['label']) > 190) {
            throw new DomainException('Indiquez le motif de la dépense.');
        }
        if ($d['amount'] < 1 || $d['amount'] > 1_000_000_000) {
            throw new DomainException('Indiquez un montant entier positif en FCFA.');
        }
        if (FormInput::date($d['date']) === null || $d['date'] > gmdate('Y-m-d', time() + 86400)) {
            throw new DomainException('Indiquez une date valide (pas dans le futur).');
        }
        if ($d['method'] !== '' && !isset(CaseFinance::METHODS[$d['method']])) {
            throw new DomainException('Mode de paiement inconnu.');
        }
        $requestId = null;
        if ($d['reference'] !== '') {
            $requestId = static::query('SELECT id FROM service_requests WHERE reference = ?', [strtoupper($d['reference'])])->fetchColumn() ?: null;
            if ($requestId === null) {
                throw new DomainException('Aucun dossier ne porte la référence ' . $d['reference'] . '.');
            }
        }
        $agency = (int) ($actor['agency_id'] ?? 0) ?: (int) static::query('SELECT id FROM agencies ORDER BY is_head DESC, id LIMIT 1')->fetchColumn();
        static::query('INSERT INTO expenses (agency_id, category, label, amount, spent_on, method, beneficiary, request_id, notes, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$agency, $d['category'], $d['label'], $d['amount'], $d['date'], $d['method'] ?: null,
            $d['beneficiary'] ?: null, $requestId, $d['notes'] ?: null, (int) $actor['id']]);
        $id = (int) static::db()->lastInsertId();
        Audit::log('depense', 'depense', (string) $id, ['action' => 'saisie', 'montant' => $d['amount'], 'categorie' => $d['category']], required: true);

        return $id;
    }

    public static function cancel(array $actor, int $id, string $reason): void
    {
        if ($reason === '' || mb_strlen($reason) > 300) {
            throw new DomainException('Indiquez le motif de l’annulation.');
        }
        $s = static::query('UPDATE expenses SET cancelled_at = UTC_TIMESTAMP(), cancelled_by = ?, cancel_reason = ? WHERE id = ? AND cancelled_at IS NULL',
            [(int) $actor['id'], $reason, $id]);
        if ($s->rowCount() === 0) {
            throw new DomainException('Cette dépense est introuvable ou déjà annulée.');
        }
        Audit::log('depense', 'depense', (string) $id, ['action' => 'annulation'], required: true);
    }
}
