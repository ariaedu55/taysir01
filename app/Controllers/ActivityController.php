<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Article;
use App\Models\ShowcaseContent;

/** Pages des menus « Offres » et « Activités » (config/activities.php). Voir docs/offres-activites.md. */
final class ActivityController extends Controller
{
    /** @return list<array> */
    public static function pages(): array
    {
        return ShowcaseContent::entries('activites', config('activities'));
    }

    public static function intro(array $page): string
    {
        if (isset($page['intro'])) {
            return $page['intro'];
        }
        $file = BASE_PATH . '/database/content/activities/' . $page['slug'] . '.php';
        return !empty($page['content']) && is_file($file) ? (require $file)['intro'] : '';
    }

    public function show(string $slug): void
    {
        $pages = self::pages();
        $page = null;
        foreach ($pages as $candidate) {
            if ($candidate['slug'] === $slug) {
                $page = $candidate;
            }
        }
        $page ??= $this->abort(404);

        $intro = self::intro($page);
        $reviews = ['avis-de-recruteurs' => 'avis-recruteur', 'avis-de-professionnels' => 'avis-professionnel'];
        if (isset($reviews[$slug])) {
            $page['sections'][] = [$page['title'], [$reviews[$slug]], null];
        }

        $sections = [];
        foreach ($page['sections'] ?? [] as [$title, $types, $text]) {
            $articles = Article::byTypes($types);
            if ($articles !== []) {
                $sections[] = ['title' => $title, 'text' => $text, 'articles' => $articles];
            }
        }

        if ($sections && isset($reviews[$slug]) && !isset(ShowcaseContent::rows('activites')[$slug])) {
            unset($page['notice']);
        }
        if (in_array($slug, ['offre_stage', 'offre-demploie'], true) && !isset(ShowcaseContent::rows('activites')[$slug])) {
            $offerType = $slug === 'offre_stage' ? 'offre-stage' : 'offre-emploi';
            $page['notice'] = 'Les offres archivées sont conservées pour consultation et peuvent être closes.';
            if (!array_filter($sections, static fn (array $section): bool => (bool) array_filter(
                $section['articles'], static fn (array $item): bool => $item['type'] === $offerType && $item['status'] === 'archive',
            ))) {
                unset($page['notice']);
            }
        }
        $this->render('pages/activity', [
            'page' => $page,
            'intro' => $intro,
            'sections' => $sections,
            'siblings' => array_values(array_filter($pages, static fn ($other) => $other['group'] === $page['group'] && $other['slug'] !== $slug)),
            'title' => $page['title'],
            'description' => $page['lead'],
            'canonical' => url('/' . $slug . '/'),
            'heroHeader' => true,
            'styles' => ['css/destination.css', 'css/content.css', 'css/portal.css', 'css/institutions.css'],
            'scripts' => ['js/content.js'],
        ]);
    }

    /** Adresse d'une action : « {whatsapp} » renvoie vers le WhatsApp de l'agence. */
    public static function href(string $href): string
    {
        if ($href === '{whatsapp}') {
            return (string) config('site.contact.whatsapp');
        }

        return str_starts_with($href, '/') ? url($href) : $href;
    }
}
