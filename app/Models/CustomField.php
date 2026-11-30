<?php
declare(strict_types=1);

namespace Redmine\Models;

use Redmine\Core\Database;

final class CustomField
{
    public const TYPES = [
        'IssueCustomField' => 'label_issue_plural',
        'ProjectCustomField' => 'label_project_plural',
        'UserCustomField' => 'label_user_plural',
        'VersionCustomField' => 'label_version_plural',
        'TimeEntryCustomField' => 'label_spent_time',
    ];

    public const FORMATS = ['string', 'text', 'int', 'float', 'list', 'date', 'bool', 'link'];

    public static function forType(string $type): array
    {
        return Database::fetchAll('SELECT * FROM custom_fields WHERE type = ? ORDER BY position ASC, id ASC', [$type]);
    }

    public static function valuesFor(string $customizedType, int $customizedId): array
    {
        $rows = Database::fetchAll(
            'SELECT custom_field_id, value FROM custom_values WHERE customized_type = ? AND customized_id = ?',
            [$customizedType, $customizedId]
        );
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['custom_field_id']] = (string)$r['value'];
        }
        return $map;
    }

    public static function saveValues(string $customizedType, int $customizedId, array $values): array
    {
        $oldMap = self::valuesFor($customizedType, $customizedId);
        $changes = [];

        foreach ($values as $cfId => $val) {
            $cfId = (int)$cfId;
            if ($cfId <= 0) {
                continue;
            }
            $strVal = is_array($val) ? implode(', ', $val) : trim((string)$val);
            $oldVal = $oldMap[$cfId] ?? '';

            $existing = Database::fetchOne(
                'SELECT id FROM custom_values WHERE customized_type = ? AND customized_id = ? AND custom_field_id = ?',
                [$customizedType, $customizedId, $cfId]
            );
            if ($existing) {
                Database::update('custom_values', ['value' => $strVal], 'id = ?', [$existing['id']]);
            } elseif ($strVal !== '') {
                Database::insert('custom_values', [
                    'customized_type' => $customizedType,
                    'customized_id' => $customizedId,
                    'custom_field_id' => $cfId,
                    'value' => $strVal,
                ]);
            }

            if ($oldVal !== $strVal) {
                $changes[] = [
                    'property' => 'cf',
                    'prop_key' => (string)$cfId,
                    'old_value' => $oldVal !== '' ? $oldVal : null,
                    'value' => $strVal !== '' ? $strVal : null,
                ];
            }
        }
        return $changes;
    }

    public static function possibleValuesList(array $cf): array
    {
        $raw = trim((string)($cf['possible_values'] ?? ''));
        if ($raw === '') {
            return [];
        }
        return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $raw))));
    }
}
