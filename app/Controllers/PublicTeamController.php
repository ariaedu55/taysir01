<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\PublicShowcase;

final class PublicTeamController extends Controller
{
    public function index(): void
    {
        $this->render('pages/team', [
            'members' => PublicShowcase::members(),
            'documentTitle' => 'Notre équipe — Taysir Orientation Voyage',
            'description' => 'Rencontrez les personnes qui vous accompagnent dans vos démarches d’orientation, d’études et de voyage.',
            'canonical' => url('/equipe/'),
            'styles' => ['css/team.css'],
        ]);
    }

    public function photo(string $id): void
    {
        self::sendPhoto(PublicShowcase::photo((int) $id, true));
    }

    public function editorialPhoto(string $token): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $token)) {
            $this->abort(404);
        }
        $preview = \App\Services\Access::peut(\App\Core\Auth::user(), 'parametres');
        self::sendPhoto(\App\Models\ShowcaseContent::image($token, $preview));
    }

    public static function sendPhoto(?string $photo): void
    {
        if ($photo === null) {
            http_response_code(404);
            header('Cache-Control: no-store');
            return;
        }
        header('Content-Type: image/webp');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $photo;
    }
}
