<?php

declare(strict_types=1);

namespace App\Services\Mail;

use RuntimeException;

/**
 * Réglages d'envoi des e-mails saisis par l'administrateur (/gestion/reglages-e-mail/), sur le modèle de la clé de
 * l'assistant : fichier privé storage/secrets/smtp.json (dossier 0700, fichier 0600), jamais versionné.
 * Dès le premier enregistrement, ces réglages l'emportent sur config/mail.php et config/mail.local.php
 * (appliqués par config(), voir app/Helpers/functions.php). Le mot de passe n'est jamais réaffiché.
 */
final class MailSettings
{
    private const FILE_LIMIT = 8192;
    public const ENCRYPTIONS = ['tls' => 'STARTTLS (port 587)', 'ssl' => 'SSL/TLS (port 465)', 'none' => 'Aucun (déconseillé)'];

    /** null : aucun réglage enregistré dans la gestion (les fichiers de configuration s'appliquent). */
    public static function read(): ?array
    {
        $path = self::path();
        if (is_link($path) || !is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path, false, null, 0, self::FILE_LIMIT);
        $data = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($data) ? $data : null;
    }

    /** Applique les réglages enregistrés à la configuration chargée (appelé par config() pour « mail »). */
    public static function apply(array $mail): array
    {
        $s = self::read();
        if ($s === null) {
            return $mail;
        }
        $mail['driver'] = ($s['enabled'] ?? false) ? 'smtp' : 'log';
        $mail['send_immediately'] = (bool) ($s['send_immediately'] ?? true);
        if (filter_var($s['from_address'] ?? '', FILTER_VALIDATE_EMAIL)) {
            $mail['from'] = ['address' => $s['from_address'], 'name' => (string) ($s['from_name'] ?? 'Taysir Orientation Voyage')];
        }
        if (filter_var($s['agency'] ?? '', FILTER_VALIDATE_EMAIL)) {
            $mail['agency'] = $s['agency'];
        }
        $mail['smtp'] = array_replace($mail['smtp'] ?? [], [
            'host' => (string) ($s['host'] ?? ''),
            'port' => (int) ($s['port'] ?? 587),
            'encryption' => ($s['encryption'] ?? 'tls') === 'none' ? '' : (string) ($s['encryption'] ?? 'tls'),
            'username' => (string) ($s['username'] ?? ''),
            'password' => (string) ($s['password'] ?? ''),
        ]);

        return $mail;
    }

    /**
     * Enregistre les réglages ; un mot de passe vide garde celui déjà enregistré.
     *
     * @throws RuntimeException stockage privé indisponible
     */
    public static function save(array $settings): void
    {
        $previous = self::read() ?? [];
        if (($settings['password'] ?? '') === '') {
            $settings['password'] = $previous['password'] ?? '';
        }
        $settings['updated_at'] = gmdate('c');

        $path = self::path();
        $directory = dirname($path);
        if (is_link($directory) || is_link($path)
            || (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory))
            || !@chmod($directory, 0700)) {
            throw new RuntimeException('Le stockage privé des réglages est indisponible.');
        }
        $payload = json_encode($settings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $temporary = $path . '.' . bin2hex(random_bytes(8));
        $file = @fopen($temporary, 'xb');
        if ($file === false) {
            throw new RuntimeException('Impossible de préparer les réglages.');
        }
        try {
            if (!@chmod($temporary, 0600) || fwrite($file, $payload) !== strlen($payload) || !fflush($file)) {
                throw new RuntimeException('Impossible d’écrire les réglages.');
            }
            fclose($file);
            if (!@rename($temporary, $path)) {
                throw new RuntimeException('Impossible d’enregistrer les réglages.');
            }
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    private static function path(): string
    {
        $recette = require BASE_PATH . '/config/recette.php';

        return ($recette['storage'] ?? BASE_PATH . '/storage') . '/secrets/smtp.json';
    }
}
