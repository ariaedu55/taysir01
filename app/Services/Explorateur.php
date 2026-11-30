<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Outils des points d'accès JSON de l'explorateur en cascade (docs/plan-refonte-gestion-3.md, étape 14) :
 * lecture de la recherche et de la page, découpe en pages, réponse JSON sans cache.
 *
 * Réponse : {lignes: [...], total, page, pages, parPage}. Chaque ligne porte ses cellules prêtes à afficher
 * (le navigateur échappe tout), un libellé pour le fil d'Ariane et les paramètres du niveau suivant.
 */
final class Explorateur
{
    public const PAR_PAGE = 25;

    public static function recherche(): string
    {
        return mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
    }

    public static function page(): int
    {
        return max(1, min(10000, (int) ($_GET['page'] ?? 1)));
    }

    public static function entier(string $cle): int
    {
        $v = (string) ($_GET[$cle] ?? '');

        return ctype_digit($v) ? (int) $v : 0;
    }

    public static function texte(string $cle, int $max = 120): string
    {
        return mb_substr(trim((string) ($_GET[$cle] ?? '')), 0, $max);
    }

    /** Motif LIKE sûr pour une recherche saisie. */
    public static function like(string $q): string
    {
        return '%' . addcslashes(mb_strtolower($q), '\\%_') . '%';
    }

    /** Découpe une liste déjà filtrée (petites listes calculées en PHP). */
    public static function decouper(array $lignes, int $page): array
    {
        $total = count($lignes);
        $pages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min($page, $pages);

        return [array_slice($lignes, ($page - 1) * self::PAR_PAGE, self::PAR_PAGE), $total, $page, $pages];
    }

    public static function repondre(array $lignes, int $total, int $page): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        echo json_encode([
            'lignes' => array_values($lignes),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PAR_PAGE)),
            'parPage' => self::PAR_PAGE,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function initiales(string $prenom, string $nom): string
    {
        return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
    }

    public static function montant(int|string $m): string
    {
        return number_format((int) $m, 0, ',', "\u{202F}") . "\u{00A0}FCFA";
    }
}
