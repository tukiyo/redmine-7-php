<?php
declare(strict_types=1);

namespace Redmine\Models;

use Redmine\Core\Database;

final class Attachment
{
    public static function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT a.*, u.login, u.firstname, u.lastname FROM attachments a
             LEFT JOIN users u ON u.id = a.author_id
             WHERE a.id = ?',
            [$id]
        );
    }

    public static function forContainer(string $type, int $id): array
    {
        return Database::fetchAll(
            'SELECT a.*, u.login, u.firstname, u.lastname FROM attachments a
             LEFT JOIN users u ON u.id = a.author_id
             WHERE a.container_type = ? AND a.container_id = ?
             ORDER BY a.created_on ASC',
            [$type, $id]
        );
    }

    public static function saveUploadedFiles(string $containerType, int $containerId, int $authorId, array $files, string $description = ''): array
    {
        $savedIds = [];
        $dir = REDMINE_ROOT . '/files';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        // Normalize single or multiple uploaded files
        $normalized = [];
        if (isset($files['name'])) {
            if (is_array($files['name'])) {
                $count = count($files['name']);
                for ($i = 0; $i < $count; $i++) {
                    if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $normalized[] = [
                            'name' => $files['name'][$i],
                            'tmp_name' => $files['tmp_name'][$i],
                            'size' => (int)($files['size'][$i] ?? 0),
                            'type' => (string)($files['type'][$i] ?? 'application/octet-stream'),
                        ];
                    }
                }
            } elseif (($files['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $normalized[] = [
                    'name' => $files['name'],
                    'tmp_name' => $files['tmp_name'],
                    'size' => (int)($files['size'] ?? 0),
                    'type' => (string)($files['type'] ?? 'application/octet-stream'),
                ];
            }
        }

        $now = gmdate('Y-m-d H:i:s');
        foreach ($normalized as $file) {
            $origName = basename((string)$file['name']);
            if ($origName === '') {
                continue;
            }
            $diskName = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
            $dest = $dir . '/' . $diskName;
            $moved = is_uploaded_file($file['tmp_name'])
                ? move_uploaded_file($file['tmp_name'], $dest)
                : copy($file['tmp_name'], $dest);

            if ($moved) {
                $digest = hash_file('sha256', $dest) ?: '';
                $savedIds[] = Database::insert('attachments', [
                    'container_type' => $containerType,
                    'container_id' => $containerId,
                    'filename' => $origName,
                    'disk_filename' => $diskName,
                    'filesize' => filesize($dest) ?: $file['size'],
                    'content_type' => $file['type'] ?: 'application/octet-stream',
                    'digest' => $digest,
                    'downloads' => 0,
                    'author_id' => $authorId,
                    'created_on' => $now,
                    'description' => $description,
                ]);
            }
        }

        return $savedIds;
    }

    public static function diskPath(array $attachment): string
    {
        return REDMINE_ROOT . '/files/' . basename((string)$attachment['disk_filename']);
    }

    public static function delete(int $id): void
    {
        $att = self::find($id);
        if ($att) {
            $path = self::diskPath($att);
            if (is_file($path)) {
                @unlink($path);
            }
            Database::delete('attachments', 'id = ?', [$id]);
        }
    }
}
