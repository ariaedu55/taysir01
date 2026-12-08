<?php

declare(strict_types=1);

namespace App\Services\Assistant;

final class GeminiSpeech
{
    /** Retourne un WAV mono PCM signé 16 bits, le format brut fourni par Gemini étant à 24 kHz. */
    public static function synthesize(string $answer, string $key, string $model): ?string
    {
        $spoken = preg_replace([
            '~\[([^\]]+)\]\([^)]+\)~u',
            '~(?:https?://|www\.)[^\s<>]+~iu',
            '/^\s*(?:#{1,6}\s+|[-*•]\s+)/mu',
            '/[\x60*_]/u',
        ], ['$1', '', '', ''], $answer);
        $spoken = trim($spoken ?? '');
        if ($spoken === '' || mb_strlen($spoken) > 4000 || connection_aborted()) {
            return null;
        }

        $pcm = '';
        $request = curl_init('https://openrouter.ai/api/v1/audio/speech');
        $options = [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: audio/pcm', 'Authorization: Bearer ' . $key],
            CURLOPT_POSTFIELDS => json_encode([
                'model' => $model,
                'input' => $spoken,
                'voice' => 'Kore',
                'response_format' => 'pcm',
            ], JSON_THROW_ON_ERROR),
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_WRITEFUNCTION => static function ($request, string $data) use (&$pcm): int {
                if (connection_aborted() || strlen($pcm) + strlen($data) > 8 * 1024 * 1024) {
                    return 0;
                }
                $pcm .= $data;
                return strlen($data);
            },
        ];
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $options[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        curl_setopt_array($request, $options);
        $ok = curl_exec($request);
        $type = curl_getinfo($request, CURLINFO_CONTENT_TYPE) ?? '';
        $size = strlen($pcm);
        if ($ok === false || curl_getinfo($request, CURLINFO_RESPONSE_CODE) !== 200
            || !str_starts_with($type, 'audio/pcm') || $size === 0 || $size % 2 !== 0) {
            return null;
        }

        return 'RIFF' . pack('V', $size + 36) . 'WAVEfmt '
            . pack('VvvVVvv', 16, 1, 1, 24000, 48000, 2, 16)
            . 'data' . pack('V', $size) . $pcm;
    }
}
