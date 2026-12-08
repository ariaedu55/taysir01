<?php

declare(strict_types=1);

namespace App\Services\Assistant;

use RuntimeException;

/** Transport SSE pour les réponses et citations OpenRouter. */
final class OpenRouterClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $endpoint,
        private readonly int $timeout,
    ) {
    }

    /**
     * @param list<array{role: string, content: string}> $messages
     * @param callable(string): void              $onText   morceau de réponse
     * @param callable(string, string): void      $onStatus type (search, read, thinking) et détail
     * @param callable(array{title: string, url: string}): void $onSource source web citée
     * @return array{usage: ?array, finish: ?string}
     */
    public function stream(array $messages, bool $deep, int $maxTokens, callable $onText, callable $onStatus, callable $onSource, bool $allowSearch = true): array
    {
        $body = [
            'model' => $this->model,
            'messages' => $messages,
            'stream' => true,
            'stream_options' => ['include_usage' => true],
            'max_tokens' => $maxTokens,
            'reasoning' => ['effort' => $deep ? 'high' : 'low'],
        ];
        if ($allowSearch) {
            $body['tools'] = [
                ['type' => 'openrouter:web_search', 'parameters' => ['max_results' => $deep ? 5 : 3]],
            ];
        } else {
            $body['reasoning'] = ['enabled' => false];
        }

        $buffer = '';
        $usage = null;
        $finish = null;
        $errorBody = '';
        $thinkingSignalled = false;
        $seenTools = false;
        $streamError = null;
        $receivedText = false;

        $handle = function (array $chunk) use (&$usage, &$finish, &$thinkingSignalled, &$seenTools, &$streamError, &$receivedText, $onText, $onStatus, $onSource): void {
            if (isset($chunk['error'])) {
                $streamError = 'OpenRouter a interrompu la génération.';
            }
            if (!empty($chunk['usage'])) {
                $usage = $chunk['usage'];
            }
            $choice = $chunk['choices'][0] ?? null;
            if (!$choice) {
                return;
            }
            $finish = $choice['finish_reason'] ?? $finish;
            $delta = $choice['delta'] ?? [];
            if (!empty($delta['reasoning'] ?? $delta['reasoning_content'] ?? $delta['reasoning_details'] ?? null) && !$thinkingSignalled) {
                $thinkingSignalled = true;
                $onStatus('thinking', '');
            }
            // Les citations signalent une recherche effectivement utilisée.
            foreach (array_merge($delta['annotations'] ?? [], $choice['message']['annotations'] ?? []) as $annotation) {
                $citation = $annotation['url_citation'] ?? $annotation;
                if (!empty($citation['url']) && preg_match('~^https?://~i', $citation['url'])) {
                    if (!$seenTools) {
                        $seenTools = true;
                        $onStatus('search', '');
                    }
                    $onSource(['title' => (string) ($citation['title'] ?? $citation['url']), 'url' => (string) $citation['url']]);
                }
            }
            if (($delta['content'] ?? '') !== '') {
                $receivedText = true;
                $onText($delta['content']);
            }
        };

        $ch = curl_init($this->endpoint);
        $options = [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: text/event-stream', 'Authorization: Bearer ' . $this->apiKey],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR),
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_WRITEFUNCTION => function ($ch, string $data) use (&$buffer, &$errorBody, $handle): int {
                // Visiteur parti : on coupe l'appel pour ne pas consommer de jetons pour rien.
                if (connection_aborted()) {
                    return -1;
                }
                if (curl_getinfo($ch, CURLINFO_RESPONSE_CODE) >= 400) {
                    $errorBody .= $data;

                    return strlen($data);
                }
                $buffer .= $data;
                while (($end = strpos($buffer, "\n")) !== false) {
                    $line = trim(substr($buffer, 0, $end));
                    $buffer = substr($buffer, $end + 1);
                    if (!str_starts_with($line, 'data:')) {
                        continue; // lignes vides et « : keep-alive »
                    }
                    $payload = trim(substr($line, 5));
                    if ($payload === '[DONE]') {
                        continue;
                    }
                    $chunk = json_decode($payload, true);
                    if (is_array($chunk)) {
                        $handle($chunk);
                    }
                }

                return strlen($data);
            },
        ];
        // Windows (développement sous WAMP) : magasin de certificats du système.
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $options[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        curl_setopt_array($ch, $options);
        $ok = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($ch);
        $aborted = connection_aborted();

        if ($aborted) {
            return ['usage' => $usage, 'finish' => 'aborted'];
        }
        if ($status >= 400) {
            $message = json_decode($errorBody, true)['error']['message'] ?? 'erreur inconnue';
            throw new RuntimeException('OpenRouter HTTP ' . $status . ' : ' . $message, $status);
        }
        if ($ok === false) {
            throw new RuntimeException('OpenRouter injoignable : ' . $curlError, 0);
        }
        if ($streamError !== null || !$receivedText || $finish === null) {
            throw new RuntimeException($streamError ?? 'Réponse OpenRouter vide ou interrompue.');
        }
        if ($finish === 'length') {
            $onText("\n\nLa réponse a atteint sa limite de longueur. Vous pouvez demander de préciser une étape.");
        }

        return ['usage' => $usage, 'finish' => $finish];
    }
}
