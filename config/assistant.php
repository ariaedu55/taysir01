<?php

declare(strict_types=1);

use App\Services\Assistant\Settings;

// L’administration prend la main dès son premier enregistrement. L’environnement sert de réglage initial.
$stored = Settings::read();
$key = $stored === null ? env('OPENROUTER_API_KEY') : $stored['api_key'];
$mock = (bool) env('ASSISTANT_MOCK', false);

return [
    'enabled' => $stored === null ? ((bool) env('ASSISTANT_ENABLED', false) && ($key !== null || $mock)) : $key !== null,
    'mock' => $mock,
    'api_key' => $key,
    'key_source' => $key === null ? null : ($stored === null ? 'serveur' : 'administration'),
    'speech_model' => env('OPENROUTER_SPEECH_MODEL', 'google/gemini-3.8-flash-lite-tts'),
    'languages' => ['fr' => 'Français', 'en' => 'English', 'wo' => 'Wolof', 'ar' => 'العربية'],
    'model' => env('OPENROUTER_MODEL', 'deepseek/deepseek-v4.1-flash-1017'),
    'endpoint' => 'https://openrouter.ai/api/v1/chat/completions',
    'timeout' => 240,           // délai maximal en secondes
    'max_tokens' => 6000,        // budget pour l’analyse et la réponse
    'question_max' => 1500,      // caractères par question
    'history_turns' => 8,        // derniers échanges renvoyés à l'IA
    'context_passages' => 12,    // passages de la plateforme joints à chaque question
    'public_questions' => [
        'Quelles études après un bac S2 au Sénégal ?',
        'Comment obtenir un visa étudiant pour la France ?',
        'Quelles universités publiques pour étudier l’informatique ?',
        'Quel budget prévoir pour étudier au Canada ?',
        'Quels sont les horaires du bureau Taysir à Dakar ?',
    ],
    'limits' => [
        'per_ip_10min' => 15,
        'per_ip_day' => 80,
        'site_day' => 3000,
    ],
];
