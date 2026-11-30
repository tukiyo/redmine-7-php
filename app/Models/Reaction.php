<?php
declare(strict_types=1);

namespace Redmine\Models;

use Redmine\Core\Database;

final class Reaction
{
    public static function countFor(string $type, int $id): int
    {
        return (int)(Database::fetchValue(
            'SELECT COUNT(*) FROM reactions WHERE reactable_type = ? AND reactable_id = ?',
            [$type, $id]
        ) ?? 0);
    }

    public static function reactedBy(string $type, int $id, ?int $userId): bool
    {
        if (!$userId) {
            return false;
        }
        return Database::fetchOne(
            'SELECT id FROM reactions WHERE reactable_type = ? AND reactable_id = ? AND user_id = ?',
            [$type, $id, $userId]
        ) !== null;
    }

    public static function toggle(string $type, int $id, int $userId): bool
    {
        $existing = Database::fetchOne(
            'SELECT id FROM reactions WHERE reactable_type = ? AND reactable_id = ? AND user_id = ?',
            [$type, $id, $userId]
        );
        if ($existing) {
            Database::delete('reactions', 'id = ?', [$existing['id']]);
            return false;
        }
        Database::insert('reactions', [
            'reactable_type' => $type,
            'reactable_id' => $id,
            'user_id' => $userId,
            'created_on' => gmdate('Y-m-d H:i:s'),
        ]);
        return true;
    }
}
