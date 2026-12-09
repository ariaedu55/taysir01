<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\OrientationTest;
use App\Services\Assistant\GeminiSpeech;
use App\Services\Assistant\OpenRouterClient;
use App\Services\Assistant\RateLimiter;
use App\Services\FormInput;
use DomainException;
use Throwable;

final class OrientationTestController extends Controller
{
    private const INTRO = 'Bonjour, je suis Awa. Indiquez votre nom et votre téléphone pour commencer. Ensuite, vous pourrez choisir une réponse, écrire avec vos mots ou laisser une note vocale. Vous pouvez aussi joindre un document ou une image.';

    public function show(string $kind): void
    {
        $this->page($kind);
    }

    public function voice(string $kind): void
    {
        $test = $this->test($kind);
        $step = filter_var($_POST['step'] ?? null, FILTER_VALIDATE_INT);
        $config = config('assistant');
        $text = $step === 0 ? self::INTRO : ($step > 0 ? ($test[3][$step - 1] ?? null) : null);
        if ($text === null || !$config['enabled'] || $config['mock'] || !$config['api_key']) {
            http_response_code(404);
            return;
        }
        session_write_close();
        $cache = BASE_PATH . '/storage/cache/orientation-voice-' . hash('sha256', $config['speech_model'] . $text) . '.wav';
        $handle = @fopen($cache, 'c+b');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            http_response_code(503);
            return;
        }
        try {
            $audio = stream_get_contents($handle);
            if (!$audio || !str_starts_with($audio, 'RIFF')) {
                $audio = GeminiSpeech::synthesize($text, $config['api_key'], $config['speech_model']);
                if ($audio !== null) {
                    rewind($handle);
                    ftruncate($handle, 0);
                    fwrite($handle, $audio);
                }
            }
        } catch (Throwable) {
            $audio = null;
        } finally {
            fclose($handle);
        }
        if (!$audio) {
            http_response_code(502);
            return;
        }
        header('Content-Type: audio/wav');
        header('Cache-Control: private, no-store');
        echo $audio;
    }

    public function submit(string $kind): void
    {
        $test = $this->test($kind);
        $nonce = Session::get('orientation_nonce');
        if (!is_string($nonce) || !is_string($_POST['nonce'] ?? null) || !hash_equals($nonce, $_POST['nonce'])) {
            redirect_to('/tests-orientation/' . $kind . '/');
        }
        $submission = hash('sha256', $nonce . ':' . $kind);
        if ($previous = OrientationTest::bySubmission($submission)) {
            $this->finish($kind, $previous);
        }

        $name = FormInput::text('name', 121);
        $enteredPhone = FormInput::text('phone', 25);
        $phone = FormInput::e164($enteredPhone) ?? '';
        $stage = FormInput::text('stage');
        $answers = is_array($_POST['answers'] ?? null) ? $_POST['answers'] : [];
        $written = is_array($_POST['written'] ?? null) ? $_POST['written'] : [];
        $privacy = ($_POST['privacy'] ?? null) === '1';
        $input = compact('name', 'answers', 'written', 'stage', 'privacy') + ['phone' => $enteredPhone];
        $domains = config('orientation-tests.domains');
        try {
            if ($name === '' || mb_strlen($name) > 120 || $phone === '' || mb_strlen($enteredPhone) > 24) {
                throw new DomainException('Indiquez votre nom et un numéro de téléphone valide.');
            }
            if (!in_array($stage, self::STAGES, true)) {
                throw new DomainException('Sélectionnez votre situation actuelle.');
            }
            if (!$privacy) {
                throw new DomainException('Confirmez avoir lu comment vos réponses seront utilisées.');
            }

            $scores = array_fill(0, count($domains), 0);
            $storedAnswers = [];
            $files = $this->attachments(count($test[3]));
            $activities = config('orientation-tests.activities');
            foreach ($test[3] as $index => $question) {
                $choice = $answers[$index] ?? null;
                $choice = is_string($choice) && ($choice === 'skip' || array_key_exists($choice, $scores)) ? $choice : '';
                $note = is_string($written[$index] ?? null) ? trim(mb_scrub($written[$index], 'UTF-8')) : '';
                $hasAudio = isset($files['audio' . $index]);
                if (mb_strlen($note) > 600 || ($choice === '' && $note === '' && !$hasAudio)) {
                    throw new DomainException('Répondez à chaque question et limitez chaque texte à 600 caractères.');
                }
                $matched = $choice === '' && $note !== ''
                    ? self::matchWritten($note, $domains, $activities[$index - 1] ?? []) : null;
                $category = $choice !== '' && $choice !== 'skip' ? (int) $choice : $matched;
                if ($category !== null) {
                    $scores[$category]++;
                }
                $storedAnswers[] = ['choice' => $choice, 'text' => $note, 'audio' => $hasAudio];
            }
            $limited = RateLimiter::hit($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', [
                'per_ip_10min' => 5, 'per_ip_day' => 20, 'site_day' => 3000,
            ], 'orientation');
            if ($limited) {
                throw new DomainException($limited);
            }
        } catch (DomainException $error) {
            http_response_code(422);
            $this->page($kind, $input, $error->getMessage());
            return;
        }
        arsort($scores);
        $options = [];
        foreach ($scores as $index => $score) {
            if ($score > 0) {
                $options[] = [
                    'label' => $domains[$index][0], 'interest' => $domains[$index][1],
                    'examples' => match ($kind) { 'filiere' => $domains[$index][2], 'metier' => $domains[$index][3], default => '' },
                    'count' => $score,
                ];
            }
        }
        $result = ['options' => array_slice($options, 0, 3), 'summary' => null,
            'review' => count(array_filter($storedAnswers, static fn (array $answer): bool => $answer['audio'])) > 0];
        $result['summary'] = $this->summary($test[0], $stage, $result['options']);

        $row = OrientationTest::save([
            $kind, $name, $phone, $stage,
            json_encode($storedAnswers, JSON_THROW_ON_ERROR),
            json_encode($result, JSON_THROW_ON_ERROR), 0, $submission,
        ], $files);
        $this->finish($kind, $row);
    }

    private const STAGES = ['Collège', 'Lycée', 'Après le bac', 'Études supérieures', 'En emploi ou en reconversion', 'Autre situation'];

    private function summary(string $title, string $stage, array $options): ?string
    {
        $config = config('assistant');
        if (!$config['enabled'] || $config['mock'] || !$config['api_key']) {
            return null;
        }
        $text = '';
        try {
            $client = new OpenRouterClient($config['api_key'], $config['model'], $config['endpoint'], 18);
            $status = $client->stream([
                ['role' => 'system', 'content' => 'En français, explique en une ou deux phrases, 32 mots maximum, le lien entre les activités choisies et les pistes fournies. Vouvoyez. Le classement et les exemples sont déjà affichés, ne les répète pas. Respecte les ex æquo. Si aucune piste ne ressort, explique que les réponses ne dégagent pas encore de tendance. Aucun titre, liste, lien, diagnostic ou verdict.'],
                ['role' => 'user', 'content' => json_encode([$title, $stage, $options], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)],
            ], false, 120, static function (string $chunk) use (&$text): void { $text .= $chunk; }, static function (): void {}, static function (): void {}, false);
            return $status['finish'] === 'stop' ? self::shortSummary($text) : null;
        } catch (Throwable) {
            return null;
        }
    }

    private static function shortSummary(string $text): ?string
    {
        $sentences = preg_split('/(?<=[.!?])\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $short = '';
        foreach (array_slice($sentences, 0, 2) as $sentence) {
            $candidate = trim($short . ' ' . $sentence);
            if (mb_strlen($candidate) > 260) {
                break;
            }
            $short = $candidate;
        }
        return $short !== '' ? $short : null;
    }

    private static function matchWritten(string $text, array $domains, array $activities): ?int
    {
        $words = static function (string $value): array {
            preg_match_all('/\p{L}{5,}/u', mb_strtolower($value), $matches);
            return array_diff(array_unique($matches[0]), ['faire', 'comment', 'aimer', 'activités', 'apprendre', 'comprendre', 'personnes', 'projet', 'travailler']);
        };
        $counts = [];
        foreach ($domains as $index => $domain) {
            $counts[$index] = count(array_intersect($words($text), $words(implode(' ', $domain) . ' ' . ($activities[$index] ?? ''))));
        }
        arsort($counts);
        return max($counts) > 0 && count(array_keys($counts, max($counts), true)) === 1 ? array_key_first($counts) : null;
    }

    private function attachments(int $questions): array
    {
        $rules = [
            'document' => [3, ['application/pdf']],
            'image' => [10, ['image/jpeg', 'image/png', 'image/webp']],
            'audio' => [3, ['audio/webm', 'video/webm', 'audio/ogg', 'application/ogg', 'audio/mp4', 'video/mp4', 'audio/mpeg', 'audio/wav', 'audio/x-wav']],
        ];
        for ($index = 0; $index < $questions; $index++) {
            $rules['audio' . $index] = $rules['audio'];
        }
        $files = [];
        $audioBytes = 0;
        foreach ($rules as $kind => [$limit, $types]) {
            $file = $_FILES[$kind] ?? [];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
                || !is_uploaded_file($file['tmp_name']) || $file['size'] > $limit * 1024 * 1024 || $file['size'] <= 0) {
                throw new DomainException('Le fichier « ' . $kind . ' » est illisible ou dépasse ' . $limit . ' Mo.');
            }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!in_array($mime, $types, true) || ($kind === 'image' && !@getimagesize($file['tmp_name']))) {
                throw new DomainException('Le format du fichier « ' . $kind . ' » n’est pas pris en charge.');
            }
            $bytes = file_get_contents($file['tmp_name']);
            if ($bytes === false) {
                throw new DomainException('Impossible de lire le fichier « ' . $kind . ' ».');
            }
            $files[$kind] = [$mime, $bytes];
            if (str_starts_with($kind, 'audio')) {
                $audioBytes += strlen($bytes);
                if ($audioBytes > 3 * 1024 * 1024) {
                    throw new DomainException('Les notes vocales peuvent peser 3 Mo au total.');
                }
            }
        }
        return $files;
    }

    private function test(string $kind): array
    {
        return config('orientation-tests.tests')[$kind] ?? $this->abort(404);
    }

    private function finish(string $kind, array $row): never
    {
        Session::set('orientation_result_' . $kind, (int) $row['id']);
        Session::forget('orientation_nonce');
        redirect_to('/tests-orientation/' . $kind . '/?bilan=1');
    }

    private function page(string $kind, array $input = [], string $error = ''): void
    {
        $test = $this->test($kind);
        $result = null;
        if (isset($_GET['bilan']) && ($id = Session::get('orientation_result_' . $kind))) {
            $row = OrientationTest::find($id);
            $result = $row ? json_decode($row['result'], true) : null;
        }
        $nonce = Session::get('orientation_nonce') ?? bin2hex(random_bytes(32));
        Session::set('orientation_nonce', $nonce);
        header('Cache-Control: private, no-store');
        $this->render('pages/orientation-test', [
            'kind' => $kind, 'test' => $test, 'stages' => self::STAGES,
            'domains' => config('orientation-tests.domains'), 'nonce' => $nonce,
            'activities' => config('orientation-tests.activities'),
            'result' => $result, 'error' => $error, 'input' => $input,
            'introMessage' => self::INTRO,
            'documentTitle' => $test[0] . ' — Test d’orientation Taysir',
            'styles' => ['css/orientation-test.css'], 'scripts' => ['js/orientation-test.js'],
        ]);
    }
}
