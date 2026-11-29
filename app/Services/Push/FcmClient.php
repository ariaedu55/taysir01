<?php

declare(strict_types=1);

namespace App\Services\Push;

use App\Services\SecretStore;
use RuntimeException;

/**
 * Envoi par l'API Firebase Cloud Messaging HTTP v1, sans bibliothèque externe.
 * Jeton d'accès OAuth 2 obtenu avec le compte de service (JWT signé RS256), gardé 55 minutes dans le stockage privé.
 * Messages « data » seulement : le service worker du site (public/sw-push.js) construit la notification.
 * Robot de recette : aucun appel réseau, les envois sont écrits dans le stockage de la recette.
 */
final class FcmClient
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /**
     * @param array<string, string> $data
     * @return array{ok: bool, invalid: bool, error: ?string} invalid : le jeton n'existe plus (appareil à retirer)
     */
    public static function send(string $token, array $data, bool $validateOnly = false): array
    {
        if (self::recette() !== null) {
            @file_put_contents(self::recette() . '/push.log', json_encode(['token' => substr($token, 0, 12), 'data' => $data], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);

            return ['ok' => !str_starts_with($token, 'invalide'), 'invalid' => str_starts_with($token, 'invalide'), 'error' => null];
        }
        $sa = PushSettings::serviceAccount() ?? throw new RuntimeException('Compte de service Firebase non enregistré.');
        $payload = ['message' => [
            'token' => $token,
            'data' => array_map('strval', $data),
            'webpush' => ['headers' => ['Urgency' => 'high', 'TTL' => '172800']],
        ]];
        if ($validateOnly) {
            $payload['validate_only'] = true;
        }
        $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($sa['project_id']) . '/messages:send';
        for ($essai = 0; $essai < 2; $essai++) {
            [$code, $body] = self::http($url, json_encode($payload, JSON_UNESCAPED_UNICODE), [
                'Authorization: Bearer ' . self::accessToken($essai > 0),
                'Content-Type: application/json; charset=utf-8',
            ]);
            if ($code === 401 && $essai === 0) {
                continue; // jeton d'accès expiré : on en redemande un
            }
            if ($code === 200) {
                return ['ok' => true, 'invalid' => false, 'error' => null];
            }
            $erreur = json_decode($body, true)['error'] ?? [];
            $statut = (string) ($erreur['status'] ?? '');
            $detail = json_encode($erreur['details'] ?? []);
            $invalide = $code === 404 || $statut === 'NOT_FOUND' || str_contains((string) $detail, 'UNREGISTERED')
                || ($code === 400 && str_contains((string) ($erreur['message'] ?? ''), 'registration token'));

            return ['ok' => false, 'invalid' => $invalide, 'error' => mb_substr($code . ' ' . $statut . ' ' . ($erreur['message'] ?? ''), 0, 250)];
        }

        return ['ok' => false, 'invalid' => false, 'error' => 'Authentification FCM refusée.'];
    }

    /** Jeton d'accès OAuth 2 (55 min), obtenu en signant un JWT avec la clé privée du compte de service. */
    public static function accessToken(bool $renouveler = false): string
    {
        $cache = SecretStore::read('fcm-token');
        if (!$renouveler && is_array($cache) && ($cache['expires'] ?? 0) > time() + 60 && !empty($cache['token'])) {
            return (string) $cache['token'];
        }
        $sa = PushSettings::serviceAccount() ?? throw new RuntimeException('Compte de service Firebase non enregistré.');
        $now = time();
        $segment = static fn (array $part): string => rtrim(strtr(base64_encode(json_encode($part, JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
        $unsigned = $segment(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $sa['private_key_id'] ?? ''])
            . '.' . $segment(['iss' => $sa['client_email'], 'scope' => self::SCOPE, 'aud' => $sa['token_uri'], 'iat' => $now, 'exp' => $now + 3600]);
        $key = openssl_pkey_get_private($sa['private_key']);
        if ($key === false || !openssl_sign($unsigned, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Signature impossible avec la clé du compte de service.');
        }
        $jwt = $unsigned . '.' . rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        [$code, $body] = self::http($sa['token_uri'], http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt,
        ]), ['Content-Type: application/x-www-form-urlencoded']);
        $reponse = json_decode($body, true);
        if ($code !== 200 || empty($reponse['access_token'])) {
            throw new RuntimeException('Google refuse le compte de service (' . $code . ' ' . ($reponse['error'] ?? '') . ').');
        }
        SecretStore::write('fcm-token', ['token' => $reponse['access_token'], 'expires' => $now + min(3300, (int) ($reponse['expires_in'] ?? 3300))]);

        return (string) $reponse['access_token'];
    }

    /** @return array{0: int, 1: string} */
    private static function http(string $url, string $body, array $headers): array
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 10,
        ]);
        $response = curl_exec($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if ($response === false) {
            throw new RuntimeException('Connexion à Google impossible : ' . $error);
        }

        return [$code, (string) $response];
    }

    private static function recette(): ?string
    {
        $recette = require BASE_PATH . '/config/recette.php';

        return $recette['storage'] ?? null;
    }
}
