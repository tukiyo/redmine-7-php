<?php
declare(strict_types=1);

namespace Redmine\Models;

use Redmine\Core\Database;
use Redmine\Core\I18n;

final class Journal
{
    public static function create(
        string $type,
        int $targetId,
        int $userId,
        string $notes,
        array $details = [],
        bool $privateNotes = false
    ): int {
        $now = gmdate('Y-m-d H:i:s');
        $journalId = Database::insert('journals', [
            'journalized_id' => $targetId,
            'journalized_type' => $type,
            'user_id' => $userId,
            'notes' => $notes,
            'created_on' => $now,
            'updated_on' => $now,
            'private_notes' => $privateNotes ? 1 : 0,
        ]);

        foreach ($details as $detail) {
            Database::insert('journal_details', [
                'journal_id' => $journalId,
                'property' => (string)($detail['property'] ?? 'attr'),
                'prop_key' => (string)($detail['prop_key'] ?? ''),
                'old_value' => isset($detail['old_value']) ? (string)$detail['old_value'] : null,
                'value' => isset($detail['value']) ? (string)$detail['value'] : null,
            ]);
        }

        return $journalId;
    }

    public static function forIssue(int $issueId, bool $includePrivate = true): array
    {
        $sql = "SELECT j.*, u.login, u.firstname, u.lastname, u.type AS user_type
                FROM journals j
                INNER JOIN users u ON u.id = j.user_id
                WHERE j.journalized_type = 'Issue' AND j.journalized_id = ?"
            . ($includePrivate ? '' : ' AND j.private_notes = 0')
            . ' ORDER BY j.created_on ASC, j.id ASC';

        $journals = Database::fetchAll($sql, [$issueId]);
        foreach ($journals as &$j) {
            $j['details'] = Database::fetchAll(
                'SELECT * FROM journal_details WHERE journal_id = ? ORDER BY id ASC',
                [$j['id']]
            );
        }
        return $journals;
    }

    public static function describeDetail(array $detail): string
    {
        $key = (string)$detail['prop_key'];
        $old = $detail['old_value'];
        $new = $detail['value'];

        if (($detail['property'] ?? 'attr') === 'cf') {
            $cfName = (string)(Database::fetchValue('SELECT name FROM custom_fields WHERE id = ?', [(int)$key]) ?? "CF #{$key}");
            return self::formatChange($cfName, $old, $new);
        }

        $labelMap = [
            'status_id' => I18n::t('field_status'),
            'tracker_id' => I18n::t('field_tracker'),
            'priority_id' => I18n::t('field_priority'),
            'assigned_to_id' => I18n::t('field_assigned_to'),
            'category_id' => I18n::t('field_category'),
            'fixed_version_id' => I18n::t('field_fixed_version'),
            'subject' => I18n::t('field_subject'),
            'description' => I18n::t('field_description'),
            'start_date' => I18n::t('field_start_date'),
            'due_date' => I18n::t('field_due_date'),
            'done_ratio' => I18n::t('field_done_ratio'),
            'estimated_hours' => I18n::t('field_estimated_hours'),
            'parent_id' => I18n::t('field_parent_issue'),
            'is_private' => I18n::t('field_is_private'),
        ];
        $label = $labelMap[$key] ?? $key;

        if ($key === 'description') {
            return '<strong>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</strong> ' . htmlspecialchars(I18n::t('text_journal_updated'), ENT_QUOTES, 'UTF-8');
        }

        $oldDisplay = self::resolveValue($key, $old);
        $newDisplay = self::resolveValue($key, $new);
        return self::formatChange($label, $oldDisplay, $newDisplay);
    }

    private static function resolveValue(string $key, ?string $val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }
        return match ($key) {
            'status_id' => (string)(Database::fetchValue('SELECT name FROM issue_statuses WHERE id = ?', [(int)$val]) ?? $val),
            'tracker_id' => (string)(Database::fetchValue('SELECT name FROM trackers WHERE id = ?', [(int)$val]) ?? $val),
            'priority_id' => (string)(Database::fetchValue('SELECT name FROM enumerations WHERE id = ?', [(int)$val]) ?? $val),
            'category_id' => (string)(Database::fetchValue('SELECT name FROM issue_categories WHERE id = ?', [(int)$val]) ?? $val),
            'fixed_version_id' => (string)(Database::fetchValue('SELECT name FROM versions WHERE id = ?', [(int)$val]) ?? $val),
            'assigned_to_id' => user_full_name(User::find((int)$val)),
            'done_ratio' => $val . '%',
            'parent_id' => '#' . $val,
            'is_private' => $val === '1' ? I18n::t('general_text_Yes') : I18n::t('general_text_No'),
            default => $val,
        };
    }

    private static function formatChange(string $label, ?string $old, ?string $new): string
    {
        $escLabel = '<strong>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</strong>';
        if ($old !== null && $old !== '' && $new !== null && $new !== '') {
            return $escLabel . ' ' . htmlspecialchars(I18n::t('text_journal_changed', ['old' => $old, 'new' => $new]), ENT_QUOTES, 'UTF-8');
        }
        if ($new !== null && $new !== '') {
            return $escLabel . ' ' . htmlspecialchars(I18n::t('text_journal_set_to', ['value' => $new]), ENT_QUOTES, 'UTF-8');
        }
        return $escLabel . ' ' . htmlspecialchars(I18n::t('text_journal_deleted', ['old' => (string)$old]), ENT_QUOTES, 'UTF-8');
    }
}
