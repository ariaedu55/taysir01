<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\Audit;
use App\Services\Coquille;

/** Base des pages de l'espace équipe réel : rendu dans la coquille (layouts/espace.php) et refus journalisé. */
abstract class EspaceController extends Controller
{
    /**
     * Liste dynamique (docs/plan-refonte-affichage.md) : recherche ?q sur le texte renvoyé par $texte, filtre éventuel,
     * 30 lignes par page (?page). Avec ?liste=1, seules les lignes ($vueLignes) sont rendues, pour la requête AJAX.
     *
     * @return array{lignes: list<array>, total: int, pageCourante: int, pages: int, q: string}
     */
    protected function listeDynamique(array $tous, callable $texte, ?callable $filtre, string $vueLignes, array $extra = []): array
    {
        $q = mb_strtolower(mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80));
        $lignes = array_values(array_filter($tous, static fn (array $l): bool => ($filtre === null || $filtre($l))
            && ($q === '' || str_contains(mb_strtolower($texte($l)), $q))));
        $pages = max(1, (int) ceil(count($lignes) / 30));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
        $liste = ['lignes' => array_slice($lignes, ($page - 1) * 30, 30), 'total' => count($lignes), 'pageCourante' => $page, 'pages' => $pages,
            'q' => (string) ($_GET['q'] ?? '')];
        if (isset($_GET['liste'])) {
            require_once BASE_PATH . '/app/Views/gestion/icones.php';
            require_once BASE_PATH . '/app/Views/gestion/outils.php';
            header('Cache-Control: private, no-store');
            $this->render('gestion/' . $vueLignes, $liste + $extra + ['me' => Auth::user()], null);
            exit;
        }

        return $liste;
    }

    /** Page de l'espace équipe. $actif : module mis en avant dans la navigation. */
    protected function page(string $view, string $actif, string $title, array $data = []): void
    {
        require_once BASE_PATH . '/app/Views/gestion/icones.php';
        require_once BASE_PATH . '/app/Views/gestion/outils.php';
        // Explorateur en cascade (docs/plan-refonte-gestion-3.md, étape 14) : la fiche seule, chargée dans un panneau
        if (isset($_GET['fragment'])) {
            header('Cache-Control: private, no-store');
            $this->render('gestion/' . $view, $data + ['title' => $title, 'me' => Auth::user(), 'fragment' => true], null);
            return;
        }
        $this->render('gestion/' . $view, $data + [
            'title' => $title,
            'me' => Auth::user(),
            'coquille' => Coquille::pour(Auth::user(), $actif),
        ], 'espace');
    }

    /** Accès hors périmètre : journalisé, puis 403 (jamais de 404 qui masquerait une tentative). */
    protected function refuser(string $type, string $ref, string $motif): never
    {
        Audit::log('acces_refuse', $type, $ref, ['motif' => $motif, 'adresse' => substr((string) ($_SERVER['REQUEST_URI'] ?? ''), 0, 200)]);
        $this->abort(403);
    }

    protected function filter(string $key): ?string
    {
        $value = $_GET[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
