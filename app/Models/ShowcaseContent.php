<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDOException;

final class ShowcaseContent extends Model
{
    public static function rows(string $category): array
    {
        static $cache = [];
        if (!isset($cache[$category])) {
            try {
                $rows = static::query('SELECT slug,payload,published FROM showcase_content WHERE category = ? ORDER BY slug', [$category])->fetchAll();
            } catch (PDOException $error) {
                if (!in_array($error->getCode(), ['42S02', 'HY000'], true)) {
                    throw $error;
                }
                $rows = [];
            }
            $cache[$category] = array_column($rows, null, 'slug');
        }
        return $cache[$category];
    }

    public static function entries(string $category, array $defaults, bool $includeHidden = false): array
    {
        $entries = array_column($defaults, null, 'slug');
        foreach (self::rows($category) as $slug => $row) {
            if (!$includeHidden && !$row['published']) {
                unset($entries[$slug]);
                continue;
            }
            $payload = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
            $entries[$slug] = $payload + ($entries[$slug] ?? []) + ['slug' => $slug];
        }
        return array_values($entries);
    }

    public static function save(string $category, string $slug, array $payload, bool $published): void
    {
        static::query('INSERT INTO showcase_content (category,slug,payload,published) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE payload = VALUES(payload), published = VALUES(published)',
            [$category, $slug, json_encode($payload, JSON_THROW_ON_ERROR), (int) $published]);
    }

    public static function image(string $token, bool $preview = false): ?string
    {
        if (!$preview) {
            $needle = '%"vitrine:' . $token . '"%';
            $public = static::query(
                "SELECT 1 FROM showcase_content WHERE published = 1 AND CAST(payload AS CHAR) LIKE ?
                UNION ALL SELECT 1 FROM articles WHERE status <> 'brouillon' AND (image = ? OR CAST(gallery AS CHAR) LIKE ?) LIMIT 1",
                [$needle, 'vitrine:' . $token, $needle],
            )->fetchColumn();
            if (!$public) {
                return null;
            }
        }
        return static::query('SELECT bytes FROM showcase_images WHERE token = ?', [$token])->fetchColumn() ?: null;
    }

    public static function storeImage(string $bytes): string
    {
        $token = bin2hex(random_bytes(16));
        static::query('INSERT INTO showcase_images (token,bytes) VALUES (?,?)', [$token, $bytes]);
        return 'vitrine:' . $token;
    }

    public static function fingerprint(): string
    {
        $hash = hash_init('sha256');
        foreach (['accueil', 'universites', 'destinations', 'secteurs', 'activites'] as $category) {
            hash_update($hash, serialize(self::rows($category)));
        }
        return hash_final($hash);
    }
}
