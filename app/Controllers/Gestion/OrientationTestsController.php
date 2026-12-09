<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Models\OrientationTest;
use App\Services\Audit;

final class OrientationTestsController extends EspaceController
{
    public function index(): void
    {
        $tests = config('orientation-tests.tests');
        $kind = $this->filter('type') ?? '';
        $kind = isset($tests[$kind]) ? $kind : '';
        $before = max(1, (int) ($this->filter('avant') ?? PHP_INT_MAX));
        $rows = OrientationTest::recent($kind, $before);
        $this->renderPage($tests, $kind, array_slice($rows, 0, 50), count($rows) > 50);
    }

    public function show(string $id): void
    {
        $row = OrientationTest::find((int) $id) ?? $this->abort(404);
        Audit::log('orientation_test_consulte', 'test-orientation', (string) $row['id']);
        $this->renderPage(config('orientation-tests.tests'), $row['kind'], [], false, $row);
    }

    public function download(string $id, string $kind): void
    {
        $file = OrientationTest::file((int) $id, $kind) ?? $this->abort(404);
        Audit::log('orientation_test_piece', 'test-orientation', (string) (int) $id);
        $extension = match ($file['mime']) {
            'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
            'audio/ogg', 'application/ogg' => 'ogg', 'audio/mp4', 'video/mp4' => 'm4a', 'audio/mpeg' => 'mp3',
            'audio/wav', 'audio/x-wav' => 'wav', default => 'webm',
        };
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="test-' . (int) $id . '-' . $kind . '.' . $extension . '"');
        echo $file['contents'];
    }

    private function renderPage(array $tests, string $kind, array $rows, bool $more, ?array $record = null): void
    {
        header('Cache-Control: private, no-store');
        $files = $record ? OrientationTest::files((int) $record['id']) : [];
        $domains = config('orientation-tests.domains');
        $activities = config('orientation-tests.activities');
        $this->page('tests-orientation', 'tests-orientation', 'Tests d’orientation', compact('tests', 'kind', 'rows', 'more', 'record', 'files', 'domains', 'activities'));
    }
}
