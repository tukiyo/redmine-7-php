<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\DefaultDataLoader;
use Redmine\Core\Response;

final class AdminController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        return $this->render('admin/index', [
            'pageTitle' => l('label_administration'),
            'noConfigurationData' => DefaultDataLoader::noData(),
        ]);
    }

    public function projects(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $status = (string)$this->request->get('status', '1');
        $q = trim((string)$this->request->get('q', ''));
        $where = [];
        $params = [];
        if ($status !== '' && $status !== 'all') {
            $where[] = 'status = ?';
            $params[] = (int)$status;
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(name LIKE ? OR identifier LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }
        $sql = 'SELECT * FROM projects' . (!empty($where) ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY name ASC';
        return $this->render('admin/projects', [
            'pageTitle' => l('label_project_plural'),
            'projects' => Database::fetchAll($sql, $params),
            'statusFilter' => $status,
            'searchQuery' => $q,
        ]);
    }

    public function info(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $dbConfig = require REDMINE_ROOT . '/config/database.php';
        $dbPath = $dbConfig['database'];
        $checks = [
            ['label' => 'Redmine version', 'value' => '7.0.3 (PHP 8 Port)'],
            ['label' => 'PHP version', 'value' => PHP_VERSION . ' (' . PHP_SAPI . ')'],
            ['label' => 'Database adapter', 'value' => 'SQLite3 (PDO_SQLITE) v' . Database::sqliteVersion()],
            ['label' => 'SQLite3 database file', 'value' => $dbPath . (is_file($dbPath) ? ' (' . format_filesize((int)filesize($dbPath)) . ')' : '')],
            ['label' => 'Operating system', 'value' => PHP_OS_FAMILY . ' / ' . php_uname('s') . ' ' . php_uname('r')],
            ['label' => 'Files directory writable', 'value' => is_writable(REDMINE_ROOT . '/files') ? 'OK' : 'NOT WRITABLE'],
            ['label' => 'DB directory writable', 'value' => is_writable(dirname($dbPath)) ? 'OK' : 'NOT WRITABLE'],
            ['label' => 'PHP mbstring extension', 'value' => extension_loaded('mbstring') ? 'OK' : 'Missing'],
            ['label' => 'PHP pdo_sqlite extension', 'value' => extension_loaded('pdo_sqlite') ? 'OK' : 'Missing'],
            ['label' => 'PHP openssl extension', 'value' => extension_loaded('openssl') ? 'OK' : 'Missing'],
        ];
        return $this->render('admin/info', [
            'pageTitle' => l('label_information_plural'),
            'checks' => $checks,
        ]);
    }

    public function defaultConfiguration(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $lang = (string)$this->request->post('lang', 'ja');
        if (DefaultDataLoader::load($lang)) {
            return $this->redirect('/admin', l('notice_default_data_loaded'));
        }
        return $this->redirect('/admin', null, l('error_can_t_load_default_data'));
    }
}
