<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use Throwable;

final class OrientationTest extends Model
{
    protected static string $table = 'orientation_tests';

    public static function bySubmission(string $submission): ?array
    {
        return static::query('SELECT * FROM orientation_tests WHERE submission = ?', [$submission])->fetch() ?: null;
    }

    public static function save(array $values, array $files): array
    {
        $db = static::db();
        $db->beginTransaction();
        try {
            static::query('INSERT INTO orientation_tests (kind,name,phone,context,answers,result,contact_allowed,submission)
                VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)', $values);
            $id = (int) $db->lastInsertId();
            foreach ($files as $kind => [$mime, $bytes]) {
                static::query('INSERT INTO orientation_test_files (test_id,kind,mime,contents) VALUES (?,?,?,?)
                    ON DUPLICATE KEY UPDATE id = orientation_test_files.id', [$id, $kind, $mime, $bytes]);
            }
            $row = self::find($id);
            $db->commit();
            return $row;
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }

    public static function recent(string $kind, int $before): array
    {
        return static::query("SELECT id,kind,name,phone,contact_allowed,created_at FROM orientation_tests
            WHERE (? = '' OR kind = ?) AND id < ? ORDER BY id DESC LIMIT 51", [$kind, $kind, $before])->fetchAll();
    }

    public static function files(int $id): array
    {
        return static::query('SELECT kind, mime FROM orientation_test_files WHERE test_id = ? ORDER BY kind', [$id])->fetchAll();
    }

    public static function file(int $id, string $kind): ?array
    {
        return static::query('SELECT mime, contents FROM orientation_test_files WHERE test_id = ? AND kind = ?', [$id, $kind])->fetch() ?: null;
    }
}
