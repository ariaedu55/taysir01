<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use Throwable;

final class PublicShowcase extends Model
{
    public const DAYS = [1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

    public static function schedule(): array
    {
        $rows = static::query('SELECT weekday, opens_at, closes_at FROM public_opening_hours ORDER BY weekday')->fetchAll();
        $hours = [];
        foreach ($rows as $row) {
            $hours[(int) $row['weekday']] = [$row['opens_at'], $row['closes_at']];
        }
        foreach (self::DAYS as $day => $label) {
            $hours[$day] ??= match ($day) {
                6 => ['09:00', '14:00'],
                7 => [null, null],
                default => ['09:00', '18:00'],
            };
        }

        return $hours;
    }

    public static function saveSchedule(array $hours): void
    {
        $db = static::db();
        $db->beginTransaction();
        try {
            foreach ($hours as $day => [$open, $close]) {
                static::query('INSERT INTO public_opening_hours (weekday, opens_at, closes_at) VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE opens_at = VALUES(opens_at), closes_at = VALUES(closes_at)', [$day, $open, $close]);
            }
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }

    public static function members(bool $publishedOnly = true, ?int $limit = null): array
    {
        $where = $publishedOnly ? ' WHERE published = 1' : '';
        $limitSql = $limit === null ? '' : ' LIMIT ' . max(1, $limit);
        return static::query('SELECT id, name, role_label, description, missions, position, published, photo IS NOT NULL AS has_photo
            FROM public_team_members' . $where . ' ORDER BY position, id' . $limitSql)->fetchAll();
    }

    public static function photo(int $id, bool $publishedOnly): ?string
    {
        $where = $publishedOnly ? ' AND published = 1' : '';
        $photo = static::query('SELECT photo FROM public_team_members WHERE id = ?' . $where, [$id])->fetchColumn();
        return is_string($photo) ? $photo : null;
    }

    public static function saveMember(int $id, array $fields, ?string $photo, bool $removePhoto): int
    {
        if ($id === 0) {
            static::query('INSERT INTO public_team_members (name, role_label, description, missions, position, published, photo) VALUES (?, ?, ?, ?, ?, ?, ?)', [...$fields, $photo]);
            return (int) static::db()->lastInsertId();
        }
        $photoAssignment = $photo !== null || $removePhoto ? ', photo = ?' : '';
        $params = $photoAssignment ? [...$fields, $photo, $id] : [...$fields, $id];
        static::query('UPDATE public_team_members SET name = ?, role_label = ?, description = ?, missions = ?, position = ?, published = ?'
            . $photoAssignment . ' WHERE id = ?', $params);
        return $id;
    }
}
