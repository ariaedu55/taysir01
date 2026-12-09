<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Router;
use App\Core\Session;
use App\Models\Article;
use App\Models\Destination;
use App\Models\ShowcaseContent;
use App\Models\University;
use App\Services\Audit;
use DomainException;

final class ShowcaseEditorController extends EspaceController
{
    public const GROUPS = [
        'accueil' => 'Sections de l’accueil', 'universites' => 'Universités', 'ecole' => 'Écoles supérieures',
        'destinations' => 'Destinations', 'secteurs' => 'Secteurs', 'offre-stage' => 'Stages',
        'offre-emploi' => 'Emplois', 'avis-recruteur' => 'Avis de recruteurs', 'avis-professionnel' => 'Avis de professionnels',
        'salon' => 'Salons et forums', 'activites' => 'Pages Offres et Activités',
    ];

    private const FIELDS = [
        'universites' => ['name' => 'Nom', 'acronym' => 'Sigle', 'city' => 'Ville', 'former' => 'Ancien nom', 'intro' => 'Présentation',
            'image' => 'Photo principale', 'banner' => 'Photo du bandeau', 'gallery' => 'Galerie', 'sections' => 'Rubriques de la fiche',
            'site' => 'Site officiel', 'email' => 'Adresse e-mail', 'facebook' => 'Facebook', 'x' => 'X', 'youtube' => 'YouTube',
            'instagram' => 'Instagram', 'linkedin' => 'LinkedIn'],
        'destinations' => ['name' => 'Pays', 'in' => 'Formulation (« en France »)', 'region' => 'Région', 'city' => 'Ville illustrée',
            'flag' => 'Code du drapeau local', 'intro' => 'Présentation', 'cover' => 'Photo commune aux cartes et à la fiche',
            'portrait' => 'Photo verticale', 'gallery' => 'Galerie', 'guideLead' => 'Accroche du guide',
            'guideText' => 'Libellé de la source', 'guideUrl' => 'Adresse de la source', 'sections' => 'Rubriques de la fiche',
            'airportCode' => 'Aéroport · code IATA', 'airportCity' => 'Aéroport · ville', 'latitude' => 'Latitude', 'longitude' => 'Longitude'],
        'secteurs' => ['name' => 'Nom', 'description' => 'Description', 'image' => 'Illustration'],
        'activites' => ['title' => 'Titre', 'lead' => 'Accroche', 'intro' => 'Présentation', 'notice' => 'Encadré d’information',
            'banner' => 'Image du bandeau', 'action' => 'Libellé du bouton', 'asideHeading' => 'Encadré latéral · titre',
            'asideLead' => 'Encadré latéral · texte', 'videoId' => 'Identifiant YouTube', 'videoTitle' => 'Titre de la vidéo', 'videoSource' => 'Source de la vidéo',
            'links' => 'Liens utiles'],
    ];

    private const ARTICLE_FIELDS = ['title' => 'Titre', 'excerpt' => 'Résumé', 'intro' => 'Présentation', 'image' => 'Image principale',
        'gallery' => 'Galerie', 'sections' => 'Rubriques de la fiche', 'published_at' => 'Date de publication (AAAA-MM-JJ)'];

    private const HOME = [
        'bandeau' => ['Titre du bandeau', ['heroTitle' => 'Titre fixe']],
        'parcours' => ['Présentation des parcours', ['pathsTitle' => 'Titre', 'pathsAccent' => 'Titre manuscrit', 'pathsIntro' => 'Introduction',
            'pathsHighlight' => 'Fin de l’introduction', 'intro' => 'Portrait', 'studiesTitle' => 'Études · titre', 'studiesLead' => 'Études · texte',
            'travelTitle' => 'Voyage · titre', 'travelLead' => 'Voyage · texte', 'travelPhoto' => 'Voyage · photo', 'travelCaption' => 'Voyage · légende']],
        'temoignages' => ['Galerie de témoignages', ['stories' => 'Photos de la galerie', 'storiesTitle' => 'Titre', 'storiesLead' => 'Introduction', 'review' => 'Image des avis']],
        'partenaires' => ['Logos des partenaires', ['networkTitle' => 'Titre de la section', 'partners' => 'Partenaires']],
        'secteurs' => ['Présentation des secteurs', ['sectorTitle' => 'Titre de la section']],
        'ecoles' => ['Écoles à l’accueil', ['schoolSelection' => 'Écoles dans l’ordre voulu']],
        'etapes' => ['Étapes de l’accompagnement', ['journeyTitle' => 'Titre', 'journeyAccent' => 'Titre manuscrit', 'journeyIntro' => 'Introduction']],
    ];

    public function index(string $group): void
    {
        $title = self::GROUPS[$group] ?? $this->abort(404);
        $records = $this->records($group);
        $selected = $this->filter('fiche') ?? (array_key_first($records) ?? '');
        $creating = $selected === 'nouveau' && $this->canAdd($group);
        $record = $creating ? [] : ($records[$selected] ?? []);
        if (!$creating && !$record) {
            if (!$this->canAdd($group)) {
                $this->abort(404);
            }
            $creating = true;
        }
        $fields = self::HOME[$selected][1] ?? [];
        if ($group === 'accueil' && str_starts_with($selected, 'diapo-')) {
            $fields = ['slideCity' => 'Ville', 'slideCountry' => 'Pays', 'slideFlag' => 'Drapeau', 'slideHeadline' => 'Légende',
                'slidePath' => 'Lien de destination', 'slidePlace' => 'Texte animé', 'cover' => 'Panorama', 'portrait' => 'Panorama vertical'];
        } elseif ($group === 'accueil' && str_starts_with($selected, 'etape-')) {
            $fields = ['name' => 'Titre', 'description' => 'Description', 'action' => 'Bouton', 'image' => 'Photo'];
        } elseif ($group !== 'accueil') {
            $fields = self::FIELDS[$group] ?? self::ARTICLE_FIELDS;
        }
        $this->page('showcase-editor', 'parametres', $title, [
            'title' => $title, 'group' => $group, 'records' => $records, 'selected' => $selected, 'creating' => $creating,
            'record' => $record, 'fields' => $fields, 'canAdd' => $this->canAdd($group),
            'error' => Session::get('_showcase_error'), 'styles' => ['css/showcase-editor.css'],
            'schools' => $group === 'accueil' && $selected === 'ecoles' ? Article::editorRecords('ecole') : [],
        ]);
    }

    public function save(string $group): void
    {
        self::GROUPS[$group] ?? $this->abort(404);
        $records = $this->records($group);
        $key = is_string($_POST['record'] ?? null) ? $_POST['record'] : '';
        $old = $records[$key] ?? [];
        $back = '/gestion/parametres/contenu/' . $group . '/';
        $article = !isset(self::FIELDS[$group]) && $group !== 'accueil';
        $database = \App\Core\Database::connection();
        $database->beginTransaction();
        try {
            if (!$old && !($key === 'nouveau' && $this->canAdd($group))) {
                throw new DomainException('Choisissez une fiche à modifier.');
            }
            $fields = $group === 'accueil' ? (self::HOME[$key][1] ?? (str_starts_with($key, 'diapo-')
                ? array_fill_keys(['slideCity','slideCountry','slideFlag','slideHeadline','slidePath','slidePlace','cover','portrait'], '')
                : array_fill_keys(['name','description','action','image'], ''))) : (self::FIELDS[$group] ?? self::ARTICLE_FIELDS);
            $payload = [];
            $data = is_array($_POST['fields'] ?? null) ? $_POST['fields'] : [];
            foreach ($fields as $field => $label) {
                $value = is_string($data[$field] ?? null) ? trim(mb_scrub($data[$field], 'UTF-8')) : '';
                $value = str_replace(["\r\n", "\r"], "\n", $value);
                if (mb_strlen($value) > 24000) {
                    throw new DomainException('Un champ dépasse 24 000 caractères.');
                }
                if (in_array($field, ['image', 'banner', 'cover', 'portrait', 'review', 'travelPhoto'], true) || ($field === 'intro' && $key === 'parcours')) {
                    $file = self::fileAt($field);
                    $value = $file !== null ? ShowcaseContent::storeImage($file)
                        : ((($_POST['remove'][$field] ?? '') === '1') ? '' : self::imageReference($value));
                } elseif (in_array($field, ['gallery','stories'], true)) {
                    $value = self::mediaList($value, $field);
                } elseif ($field === 'sections') {
                    $value = self::sections($value, $old['sections'] ?? []);
                } elseif ($field === 'intro') {
                    $value = self::asHtml($value, $old['intro'] ?? '');
                } elseif ($field === 'partners') {
                    $value = self::partners($value);
                } elseif ($field === 'links') {
                    $links = [];
                    foreach (self::lines($value) as $line) {
                        [$title, $description, $href] = array_map('trim', array_pad(explode('|', $line, 3), 3, ''));
                        if ($title === '' || $href === '') {
                            throw new DomainException('Pour chaque lien, indiquez le titre, la description et l’adresse.');
                        }
                        if (!preg_match('~^/[a-zA-Z0-9_/-]+/?$~D', $href)) {
                            self::validateLink($href);
                        }
                        $links[] = [$title, $description, $href];
                    }
                    $value = $links;
                } elseif ($field === 'schoolSelection') {
                    $value = array_values(array_intersect(self::lines($value), array_keys(Article::editorRecords('ecole'))));
                } elseif (in_array($field, ['site','facebook','x','youtube','instagram','linkedin','guideUrl'], true)) {
                    self::validateLink($value);
                } elseif ($field === 'slidePath') {
                    if (!preg_match('~^/[a-z0-9_-]+/$~D', $value) || !Router::current()->has($value)) {
                        throw new DomainException('Choisissez une adresse publique existante, par exemple /aller-en-france/.');
                    }
                } elseif (in_array($field, ['flag', 'slideFlag'], true) && $value !== '' && !preg_match('/^[a-z]{2}$/D', $value)) {
                    throw new DomainException('Le code de drapeau doit comporter deux lettres minuscules.');
                } elseif ($field === 'videoId' && $value !== '' && !preg_match('/^[A-Za-z0-9_-]{11}$/D', $value)) {
                    throw new DomainException('Saisissez les 11 caractères de l’identifiant YouTube.');
                }
                $payload[$field] = $value;
            }
            if ($article && mb_strlen($payload['image']) > 255) {
                throw new DomainException('La référence de l’image est trop longue.');
            }
            $name = $payload['title'] ?? $payload['name'] ?? $payload['heroTitle'] ?? $payload['pathsTitle'] ?? $payload['slideCountry'] ?? null;
            if ($name !== null && ($name === '' || mb_strlen($name) > 150)) {
                throw new DomainException('Renseignez un titre de 150 caractères maximum.');
            }
            if ($key === 'nouveau') {
                $key = ($group === 'universites' ? 'universite-' : ($group === 'destinations' ? 'destination-' : $group . '-'))
                    . bin2hex(random_bytes(6));
            }
            if ($group === 'universites' && ($payload['acronym'] === '' || $payload['city'] === '')) {
                throw new DomainException('Le sigle et la ville sont obligatoires.');
            }
            if ($group === 'universites' && $payload['email'] !== '' && !filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
                throw new DomainException('Saisissez une adresse e-mail valide.');
            }
            if ($group === 'destinations' && ($payload['in'] === '' || $payload['region'] === '')) {
                throw new DomainException('La formulation et la région sont obligatoires.');
            }
            if ($group === 'destinations') {
                $airport = null;
                if (implode('', array_intersect_key($payload, array_flip(['airportCode','airportCity','latitude','longitude']))) !== '') {
                    if (!preg_match('/^[A-Z]{3}$/D', $payload['airportCode']) || $payload['airportCity'] === ''
                        || !is_numeric($payload['latitude']) || abs((float) $payload['latitude']) > 90
                        || !is_numeric($payload['longitude']) || abs((float) $payload['longitude']) > 180) {
                        throw new DomainException('Renseignez le code IATA, la ville et les coordonnées valides de l’aéroport.');
                    }
                    $airport = [$payload['airportCode'], $payload['airportCity'], (float) $payload['latitude'], (float) $payload['longitude']];
                }
                $payload['airport'] = $airport;
            }
            $published = !$this->canAdd($group) || ($_POST['published'] ?? '') === '1';
            if ($article) {
                $date = \App\Services\FormInput::date($payload['published_at']);
                if (!$date) {
                    throw new DomainException('Indiquez une date de publication valide.');
                }
                Article::saveEditorial($group, $key, $payload, $date->format('Y-m-d H:i:s'), $published,
                    ($old['status'] ?? '') === 'archive');
            } else {
                ShowcaseContent::save($group, $key, $payload, $published);
            }
            $database->commit();
        } catch (DomainException $error) {
            $database->rollBack();
            Session::flash('_showcase_error', $error->getMessage());
            redirect_to($back . '?fiche=' . rawurlencode(isset($records[$key]) ? $key : 'nouveau'));
        } catch (\Throwable $error) {
            $database->rollBack();
            throw $error;
        }
        Audit::log('vitrine_contenu', $group, $key, ['publie' => $published]);
        Session::flash('_success', $published ? 'Contenu enregistré et publié.' : 'Fiche retirée de la vitrine.');
        redirect_to($back . '?fiche=' . rawurlencode($key));
    }

    private function canAdd(string $group): bool
    {
        return !in_array($group, ['accueil', 'secteurs', 'activites'], true);
    }

    private function records(string $group): array
    {
        if ($group === 'accueil') {
            $home = config('home');
            $rows = [];
            foreach (self::HOME as $key => [$label, $fields]) {
                $rows[$key] = ['label' => $label] + array_intersect_key($home, $fields) + \App\Models\HomeContent::TEXT;
            }
            $rows['ecoles']['schoolSelection'] = array_map(static fn (array $school): string => trim($school[1], '/'), $home['schools']);
            foreach ($home['heroSlides'] as $index => [$city,$country,$flag,$asset,$headline,$path,$place]) {
                $rows['diapo-' . $index] = ['label' => 'Diapositive · ' . $country,'slideCity' => $city,'slideCountry' => $country,
                    'slideFlag' => $flag,'slideHeadline' => $headline,'slidePath' => $path,'slidePlace' => $place];
            }
            foreach (config('site.services') as $index => [$name, $description]) {
                $rows['etape-' . $index] = ['label' => 'Étape · ' . $name, 'name' => $name, 'description' => $description];
            }
            foreach (ShowcaseContent::rows('accueil') as $key => $row) {
                if (isset($rows[$key])) {
                    $rows[$key] = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR) + $rows[$key];
                }
            }
            return $rows;
        }
        if ($group === 'universites' || $group === 'destinations') {
            $isUniversity = $group === 'universites';
            $entries = $isUniversity ? University::all(true) : Destination::all(true);
            foreach ($entries as &$entry) {
                $entry = ($isUniversity ? University::find($entry['slug'], true) : Destination::find($entry['slug'], true)) ?? $entry;
                if ($isUniversity) {
                    $entry += $entry['links'];
                    $entry['email'] = preg_replace('/^mailto:/', '', $entry['email'] ?? '');
                } else {
                    $guide = Destination::guide($entry);
                    $entry += ['guideLead' => $guide[1] ?? '', 'guideText' => $guide[2] ?? '', 'guideUrl' => $guide[3] ?? ''];
                    [$entry['airportCode'], $entry['airportCity'], $entry['latitude'], $entry['longitude']] = $entry['airport'] ?? ['', '', '', ''];
                }
            }
            unset($entry);
        } elseif ($group === 'secteurs') {
            $entries = \App\Models\Sector::all();
        } elseif ($group === 'activites') {
            $entries = \App\Controllers\ActivityController::pages();
            foreach ($entries as &$entry) {
                $entry += ['action' => $entry['hero'][1], 'asideHeading' => $entry['aside'][1], 'asideLead' => $entry['aside'][2],
                    'videoId' => $entry['video'][0] ?? '', 'videoTitle' => $entry['video'][1] ?? '', 'videoSource' => $entry['video'][2] ?? '',
                    'intro' => \App\Controllers\ActivityController::intro($entry)];
            }
            unset($entry);
        } else {
            return Article::editorRecords($group);
        }
        $result = array_column($entries, null, 'slug');
        foreach (ShowcaseContent::rows($group) as $key => $row) {
            if (isset($result[$key])) {
                $result[$key]['published'] = (bool) $row['published'];
            }
        }
        return $result;
    }

    private static function fileAt(string $field): ?string
    {
        $image = $_FILES['media'] ?? [];
        $entry = [];
        foreach (['name','size','tmp_name','error'] as $part) {
            if (isset($image[$part][$field])) {
                if (!is_scalar($image[$part][$field])) {
                    throw new DomainException('Sélectionnez un fichier par champ.');
                }
                $entry[$part] = $image[$part][$field];
            }
        }
        return VitrineController::uploadedPhoto($entry);
    }

    private static function lines(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $value) ?: []), static fn (string $line): bool => $line !== ''));
    }

    private static function imageReference(string $value): string
    {
        if ($value !== '' && !preg_match('~^(?:vitrine:[a-f0-9]{32}|\d{4}/\d{2}/[^/\\\\<>]+)$~uD', $value)) {
            throw new DomainException('Chargez une image ou conservez la référence existante.');
        }
        return $value;
    }

    private static function mediaList(string $value, string $field): array
    {
        $images = array_map(self::imageReference(...), self::lines($value));
        foreach (array_keys($_FILES['media']['name'] ?? []) as $input) {
            if (str_starts_with($input, $field . '-')) {
                $bytes = self::fileAt($input);
                if ($bytes !== null) {
                    $images[] = ShowcaseContent::storeImage($bytes);
                }
            }
        }
        if (count($images) > 40) {
            throw new DomainException('La galerie accepte au maximum 40 images.');
        }
        return $images;
    }

    private static function partners(string $value): array
    {
        $partners = [];
        foreach (self::lines($value) as $line) {
            [$name, $image] = array_map('trim', array_pad(explode('|', $line, 2), 2, ''));
            if ($name === '' || $image === '') {
                throw new DomainException('Indiquez un nom et une référence par partenaire.');
            }
            $partners[] = [$name, self::imageReference($image)];
        }
        foreach (array_keys($_FILES['media']['name'] ?? []) as $input) {
            if (preg_match('/^partner-(\d+)$/D', $input, $match) && ($bytes = self::fileAt($input)) !== null) {
                $inputName = $_POST['partner'][$match[1]] ?? '';
                $name = is_string($inputName) ? trim($inputName) : '';
                if ($name === '') {
                    throw new DomainException('Indiquez le nom du nouveau partenaire.');
                }
                $partners[] = [$name, ShowcaseContent::storeImage($bytes)];
            }
        }
        return $partners;
    }

    public static function plain(string $html): string
    {
        $plain = html_entity_decode(strip_tags(preg_replace('~</(?:p|li|h[1-6])>|<br\s*/?>~i', "$0\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(str_replace(["\r\n", "\r"], "\n", $plain));
    }

    private static function asHtml(string $text, string $existing): string
    {
        return $text === self::plain($existing) ? $existing : ($text === '' ? '' : '<p>' . nl2br(e($text)) . '</p>');
    }

    private static function sections(string $value, array $old): array
    {
        $sections = [];
        if ($value !== '') {
            foreach (preg_split('/^---[ \t]*$/m', $value) ?: [] as $block) {
                [$title, $text] = array_pad(explode("\n", trim($block), 2), 2, '');
                if ($title === '' || mb_strlen($title) > 180) {
                    throw new DomainException('Chaque rubrique doit commencer par un titre de 180 caractères maximum.');
                }
                $existing = array_column($old, 'html', 'title');
                $sections[] = ['title' => rtrim($title), 'html' => self::asHtml(trim($text), $existing[rtrim($title)] ?? '')];
            }
        }
        return $sections;
    }

    private static function validateLink(string $value): void
    {
        if ($value !== '' && (!filter_var($value, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $value))) {
            throw new DomainException('Les liens externes doivent commencer par https:// ou http://.');
        }
    }
}
