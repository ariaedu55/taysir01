<?php

declare(strict_types=1);

namespace App\Services\Push;

use App\Services\SecretStore;
use DomainException;

/**
 * Réglages Firebase saisis par l'administrateur (/gestion/notifications-push/), fichier privé storage/secrets/firebase.json.
 * - web : configuration publique de l'application web Firebase (apiKey, projectId, messagingSenderId, appId) et clé
 *   VAPID publique : envoyées au navigateur pour l'abonnement ;
 * - compte de service : project_id, client_email, private_key, token_uri. SECRET : jamais réaffiché ni envoyé au
 *   navigateur ; sert seulement à signer le jeton d'accès de l'API FCM.
 */
final class PushSettings
{
    public const WEB_FIELDS = ['apiKey', 'authDomain', 'projectId', 'storageBucket', 'messagingSenderId', 'appId', 'measurementId'];
    private const NAME = 'firebase';

    public static function read(): array
    {
        return SecretStore::read(self::NAME) ?? [];
    }

    /** Configuration publique pour le navigateur, ou null si les notifications push ne sont pas prêtes. */
    public static function webConfig(): ?array
    {
        $s = self::read();
        $web = $s['web'] ?? [];
        if (empty($s['enabled']) || empty($web['apiKey']) || empty($web['projectId']) || empty($web['messagingSenderId'])
            || empty($web['appId']) || empty($s['vapid']) || empty($s['service_account'])) {
            return null;
        }

        return ['firebase' => array_filter(array_intersect_key($web, array_flip(self::WEB_FIELDS))), 'vapidKey' => $s['vapid']];
    }

    public static function serviceAccount(): ?array
    {
        $sa = self::read()['service_account'] ?? null;

        return is_array($sa) && !empty($sa['private_key']) && !empty($sa['client_email']) && !empty($sa['project_id']) ? $sa : null;
    }

    public static function enabled(): bool
    {
        return self::webConfig() !== null;
    }

    /**
     * Valide le fichier JSON du compte de service Firebase (Admin SDK) et n'en garde que l'utile.
     *
     * @throws DomainException fichier invalide
     */
    public static function parseServiceAccount(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data) || ($data['type'] ?? '') !== 'service_account') {
            throw new DomainException('Ce fichier n’est pas un compte de service Firebase (type « service_account » attendu).');
        }
        foreach (['project_id', 'client_email', 'private_key'] as $champ) {
            if (empty($data[$champ]) || !is_string($data[$champ])) {
                throw new DomainException('Le fichier du compte de service est incomplet : « ' . $champ . ' » manque.');
            }
        }
        if (openssl_pkey_get_private($data['private_key']) === false) {
            throw new DomainException('La clé privée du compte de service est illisible.');
        }

        return [
            'project_id' => $data['project_id'],
            'client_email' => $data['client_email'],
            'private_key' => $data['private_key'],
            'private_key_id' => (string) ($data['private_key_id'] ?? ''),
            'token_uri' => (string) ($data['token_uri'] ?? 'https://oauth2.googleapis.com/token'),
        ];
    }

    /** Enregistre ; un compte de service absent garde celui déjà enregistré. */
    public static function save(array $web, string $vapid, ?array $serviceAccount, bool $enabled): void
    {
        $previous = self::read();
        SecretStore::write(self::NAME, [
            'enabled' => $enabled,
            'web' => array_intersect_key($web, array_flip(self::WEB_FIELDS)),
            'vapid' => $vapid,
            'service_account' => $serviceAccount ?? ($previous['service_account'] ?? null),
            'updated_at' => gmdate('c'),
        ]);
    }
}
