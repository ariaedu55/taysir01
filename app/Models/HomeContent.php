<?php

declare(strict_types=1);

namespace App\Models;

final class HomeContent
{
    public const TEXT = [
        'heroTitle' => 'Votre avenir s’écrit',
        'pathsTitle' => 'Étudier ou voyager,', 'pathsAccent' => 'nous traçons la route.',
        'pathsIntro' => 'Depuis Dakar, nous accompagnons votre orientation scolaire et vos projets d’études au Sénégal ou à l’étranger, pour vous guider vers',
        'pathsHighlight' => 'le bon choix, au bon endroit, au bon moment.',
        'journeyTitle' => 'Votre parcours,', 'journeyAccent' => 'étape par étape',
        'journeyIntro' => 'Un seul interlocuteur, du choix de la formation jusqu’à votre arrivée. Chaque étape est préparée avec vous.',
        'storiesTitle' => 'Ils ont franchi le cap.',
        'storiesLead' => 'Les parcours d’étudiants accompagnés par Taysir, au Sénégal et à l’étranger.',
        'networkTitle' => 'Des écoles et des partenaires de confiance.',
        'sectorTitle' => 'Choisissez un secteur qui recrute.',
        'studiesTitle' => 'Études et orientation',
        'studiesLead' => 'Choisir sa filière, trouver l’établissement et réussir sa demande d’admission.',
        'travelTitle' => 'Voyage et démarches',
        'travelLead' => 'Un départ préparé sereinement, du dossier consulaire jusqu’au billet.',
        'travelCaption' => 'Paris · France',
    ];

    public static function get(): array
    {
        $home = config('home') + self::TEXT;
        foreach (ShowcaseContent::rows('accueil') as $key => $row) {
            $data = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
            if (str_starts_with($key, 'diapo-')) {
                $index = (int) substr($key, 6);
                if (isset($home['heroSlides'][$index])) {
                    $asset = $home['heroSlides'][$index][3];
                    $home['heroSlides'][$index] = [$data['slideCity'], $data['slideCountry'], $data['slideFlag'], $asset,
                        $data['slideHeadline'], $data['slidePath'], $data['slidePlace'], $data['cover'], $data['portrait']];
                }
            } elseif (str_starts_with($key, 'etape-')) {
                $home['journeySteps'][(int) substr($key, 6)] = $data;
            } else {
                $home = $data + $home;
            }
        }
        if (isset($home['schoolSelection'])) {
            $original = array_column($home['schools'], 2, 1);
            $home['schools'] = array_map(static fn (string $slug): array =>
                [$slug, '/' . $slug . '/', $original['/' . $slug . '/'] ?? null], $home['schoolSelection']);
        }
        try {
            $schools = array_column(Article::byTypes(['ecole']), null, 'slug');
            foreach ($home['schools'] as $index => [$name, $path, $image]) {
                $slug = trim($path, '/');
                if (!isset($schools[$slug])) {
                    unset($home['schools'][$index]);
                    continue;
                }
                $school = $schools[$slug];
                $customImage = $school['image'] && str_starts_with($school['image'], 'vitrine:');
                $home['schools'][$index] = [$school['title'], $path, $customImage ? $school['image'] : ($image ?: $school['image'])];
            }
        } catch (\PDOException) {
            // Le catalogue d’origine reste disponible si la base ne répond pas.
        }
        $fallback = $home['heroSlides'][0];
        $fallback[5] = '/destination/';
        $home['heroSlides'] = array_values(array_filter($home['heroSlides'], static fn (array $slide): bool =>
            \App\Core\Router::current()?->has($slide[5]) !== false));
        $home['heroSlides'] = $home['heroSlides'] ?: [$fallback];
        $destinations = array_column(Destination::all(), null, 'slug');
        foreach ($home['heroSlides'] as &$slide) {
            $country = $destinations[trim($slide[5], '/')] ?? [];
            $slide[7] = ($slide[7] ?? '') ?: ($country['cover'] ?? '');
            $slide[8] = ($slide[8] ?? '') ?: ($country['portrait'] ?? '');
        }
        unset($slide);
        return $home;
    }
}
