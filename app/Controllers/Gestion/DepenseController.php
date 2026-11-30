<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Core\Session;
use App\Models\Appointment;
use App\Models\Expense;
use App\Services\Explorateur;
use App\Services\FormInput;
use DomainException;

/**
 * Dépenses (/gestion/depenses/), module finance : administrateur et comptable (docs/plan-refonte-gestion-4.md, étape 22).
 * Page avec indicateurs et liste en explorateur, saisie et annulation en modales, fiche en panneau.
 */
final class DepenseController extends EspaceController
{
    private const PAGE = '/gestion/depenses/';

    private function aujourdhui(): string
    {
        $me = Auth::user();

        return (new \DateTimeImmutable('now', Appointment::zone(isset($me['agency_id']) ? (int) $me['agency_id'] : null)))->format('Y-m-d');
    }

    public function index(): void
    {
        $today = $this->aujourdhui();
        $this->page('depenses', 'finance', 'Dépenses', [
            'indicateurs' => Expense::indicateurs($today),
            'today' => $today,
        ]);
    }

    public function show(string $id): void
    {
        $depense = ctype_digit($id) ? Expense::find((int) $id) : null;
        if ($depense === null) {
            $this->abort(404);
        }
        $this->page('depense', 'finance', $depense['label'], ['depense' => $depense]);
    }

    public function store(): void
    {
        try {
            $id = Expense::create(Auth::user(), [
                'category' => FormInput::text('category', 40),
                'label' => FormInput::text('label', 191),
                'amount' => (int) (filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_INT) ?: 0),
                'date' => FormInput::text('date', 10),
                'method' => FormInput::text('method', 20),
                'beneficiary' => FormInput::text('beneficiary', 150),
                'reference' => FormInput::text('reference', 30),
                'notes' => FormInput::multiline('notes', 500),
            ]);
        } catch (DomainException $exception) {
            $this->back(['depense' => $exception->getMessage()], self::PAGE);
        }
        Session::flash('_success', 'Dépense enregistrée.');
        redirect_to(self::PAGE . '?fiche=' . $id);
    }

    public function cancel(string $id): void
    {
        try {
            Expense::cancel(Auth::user(), ctype_digit($id) ? (int) $id : 0, FormInput::text('reason', 301));
        } catch (DomainException $exception) {
            Session::flash('_errors', ['annulation' => $exception->getMessage()]);
            redirect_to(self::PAGE . '?fiche=' . (int) $id);
        }
        Session::flash('_success', 'Dépense annulée.');
        redirect_to(self::PAGE . '?fiche=' . (int) $id);
    }

    /** JSON de l'explorateur : recherche, catégorie, mois, pages. */
    public function donnees(): void
    {
        $lignes = array_map(static fn (array $e): array => [
            'id' => (int) $e['id'],
            'libelle' => $e['label'],
            'cellules' => [
                'depense' => ['titre' => $e['label'], 'sous' => Expense::CATEGORIES[$e['category']] ?? $e['category'], 'icone' => 'receipt', 'ton' => $e['cancelled_at'] ? 'neutre' : 'fin'],
                'date' => date('d/m/Y', strtotime($e['spent_on'])),
                'beneficiaire' => ['titre' => $e['beneficiary'] ?: '—', 'sous' => $e['reference'] ? 'Dossier ' . $e['reference'] : ''],
                'montant' => Explorateur::montant($e['amount']),
                'saisie' => $e['author'],
                'etat' => $e['cancelled_at'] ? ['libelle' => 'Annulée', 'ton' => 'grey'] : ['libelle' => 'Enregistrée', 'ton' => 'green'],
            ],
        ], Expense::search(Explorateur::recherche(), Explorateur::texte('categorie', 40), Explorateur::texte('mois', 7)));
        [$page, $total, $numero] = Explorateur::decouper($lignes, Explorateur::page());
        Explorateur::repondre($page, $total, $numero);
    }
}
