<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Fichiers de réglages privés (storage/secrets/<nom>.json : dossier 0700, fichiers 0600), jamais versionnés,
 * conservés par le script de déploiement. Écriture atomique (fichier temporaire puis renommage).
 */
final class SecretStore
{
    private const FILE_LIMIT = 65536;

    public static function read(string $name): ?array
    {
        $path = self::path($name);
        if (is_link($path) || !is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path, false, null, 0, self::FILE_LIMIT);
        $data = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($data) ? $data : null;
    }

    /** @throws RuntimeException stockage privé indisponible */
    public static function write(string $name, array $data): void
    {
        $path = self::path($name);
        $directory = dirname($path);
        if (is_link($directory) || is_link($path)
            || (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory))
            || !@chmod($directory, 0700)) {
            throw new RuntimeException('Le stockage privé des réglages est indisponible.');
        }
        $payload = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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

    /** Dossier privé : celui de la recette isolée si elle est active (config/recette.php), sinon storage/secrets. */
    public static function path(string $name): string
    {
        if (!preg_match('/^[a-z0-9-]+$/', $name)) {
            throw new RuntimeException('Nom de réglage invalide.');
        }
        $recette = require BASE_PATH . '/config/recette.php';

        return ($recette['storage'] ?? BASE_PATH . '/storage') . '/secrets/' . $name . '.json';
    }
}
