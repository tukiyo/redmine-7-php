#!/usr/bin/env php
<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use Redmine\Core\Database;
use Redmine\Core\DefaultDataLoader;
use Redmine\Core\Migrator;

$options = getopt('', ['reset', 'lang::', 'sample']);
$lang = is_string($options['lang'] ?? null) ? $options['lang'] : 'ja';

$dbConfig = require REDMINE_ROOT . '/config/database.php';
$dbPath = $dbConfig['database'];

if (isset($options['reset']) && is_file($dbPath)) {
    unlink($dbPath);
    foreach ([$dbPath . '-wal', $dbPath . '-shm'] as $extra) {
        if (is_file($extra)) {
            unlink($extra);
        }
    }
    Database::reset();
    echo "Existing SQLite3 database removed: {$dbPath}\n";
}

Migrator::migrate();
DefaultDataLoader::seedAdminAndBuiltins();

if (DefaultDataLoader::noData()) {
    DefaultDataLoader::load($lang);
    echo "Loaded Redmine default configuration ({$lang}).\n";
} else {
    echo "Configuration data already loaded.\n";
}

if (isset($options['sample'])) {
    $now = gmdate('Y-m-d H:i:s');
    $admin = Database::fetchOne("SELECT id FROM users WHERE login = 'admin'");
    $adminId = (int)$admin['id'];

    if (!Database::fetchOne("SELECT id FROM projects WHERE identifier = 'sample-project'")) {
        $projId = Database::insert('projects', [
            'name' => $lang === 'ja' ? 'サンプルプロジェクト' : 'Sample Project',
            'description' => $lang === 'ja'
                ? "Redmine 7.0.3 PHP 8 移植版のサンプルプロジェクトです。\n\n- チケット管理\n- ガントチャート・カレンダー\n- Wiki・フォーラム・工数管理"
                : "Sample project for Redmine 7.0.3 PHP 8 port.",
            'homepage' => 'https://www.redmine.org',
            'is_public' => 1,
            'identifier' => 'sample-project',
            'status' => 1,
            'created_on' => $now,
            'updated_on' => $now,
        ]);
        foreach (\Redmine\Core\Permission::PROJECT_MODULES as $mod) {
            Database::insert('enabled_modules', ['project_id' => $projId, 'name' => $mod]);
        }
        foreach (Database::fetchAll('SELECT id FROM trackers') as $t) {
            Database::insert('projects_trackers', ['project_id' => $projId, 'tracker_id' => $t['id']]);
        }
        $memberId = Database::insert('members', ['user_id' => $adminId, 'project_id' => $projId, 'created_on' => $now]);
        $mgrRole = Database::fetchOne('SELECT id FROM roles WHERE builtin = 0 ORDER BY position ASC LIMIT 1');
        if ($mgrRole) {
            Database::insert('member_roles', ['member_id' => $memberId, 'role_id' => $mgrRole['id']]);
        }
        $verId = Database::insert('versions', [
            'project_id' => $projId,
            'name' => 'v1.0.0',
            'description' => $lang === 'ja' ? '初回リリース' : 'Initial release',
            'effective_date' => date('Y-m-d', strtotime('+14 days')),
            'status' => 'open',
            'created_on' => $now,
            'updated_on' => $now,
        ]);
        $trackerIds = array_column(Database::fetchAll('SELECT id FROM trackers ORDER BY position ASC'), 'id');
        $statusIds = array_column(Database::fetchAll('SELECT id FROM issue_statuses ORDER BY position ASC'), 'id');
        $priorityIds = array_column(Database::fetchAll("SELECT id FROM enumerations WHERE type='IssuePriority' ORDER BY position ASC"), 'id');

        $issueId = Database::insert('issues', [
            'tracker_id' => $trackerIds[1] ?? $trackerIds[0],
            'project_id' => $projId,
            'subject' => $lang === 'ja' ? 'Redmine PHP 8版の初期セットアップ確認' : 'Verify Redmine PHP 8 initial setup',
            'description' => $lang === 'ja'
                ? "## 概要\nPHP 8 + SQLite3 環境での動作確認を行います。\n\n- [x] SQLite3データベース作成\n- [ ] チケット・ガントチャート・Wiki確認"
                : "## Overview\nVerify Redmine PHP 8 + SQLite3 functionality.",
            'status_id' => $statusIds[1] ?? $statusIds[0],
            'priority_id' => $priorityIds[1] ?? $priorityIds[0],
            'author_id' => $adminId,
            'assigned_to_id' => $adminId,
            'fixed_version_id' => $verId,
            'start_date' => date('Y-m-d'),
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'done_ratio' => 40,
            'estimated_hours' => 8.0,
            'created_on' => $now,
            'updated_on' => $now,
        ]);
        Database::update('issues', ['root_id' => $issueId], 'id = ?', [$issueId]);

        $wikiId = Database::insert('wikis', ['project_id' => $projId, 'start_page' => 'Wiki', 'status' => 1]);
        $pageId = Database::insert('wiki_pages', ['wiki_id' => $wikiId, 'title' => 'Wiki', 'created_on' => $now]);
        $wikiText = $lang === 'ja'
            ? "# サンプルプロジェクト Wiki\n\nRedmine 7.0.3 PHP 8版へようこそ！\n\n関連チケット: #{$issueId}\n\n## 特徴\n- PHP 8 + SQLite3 標準構成\n- チケット管理、ガントチャート、カレンダー、工数管理、Wiki、フォーラム対応"
            : "# Sample Project Wiki\n\nWelcome to Redmine 7.0.3 PHP 8 Port!\n\nRelated issue: #{$issueId}";
        $contentId = Database::insert('wiki_contents', [
            'page_id' => $pageId, 'author_id' => $adminId, 'text' => $wikiText,
            'comments' => 'Initial page', 'updated_on' => $now, 'version' => 1,
        ]);
        Database::insert('wiki_content_versions', [
            'wiki_content_id' => $contentId, 'page_id' => $pageId, 'author_id' => $adminId,
            'data' => $wikiText, 'comments' => 'Initial page', 'updated_on' => $now, 'version' => 1,
        ]);

        Database::insert('news', [
            'project_id' => $projId,
            'title' => $lang === 'ja' ? 'Redmine 7.0.3 PHP 8版が稼働しました' : 'Redmine 7.0.3 PHP 8 is live',
            'summary' => $lang === 'ja' ? 'SQLite3を標準データベースとして初期化完了しました。' : 'Initialized with SQLite3 as default database.',
            'description' => $lang === 'ja' ? '初期アカウント `admin` / `admin` でログインできます。' : 'You can sign in with `admin` / `admin`.',
            'author_id' => $adminId,
            'created_on' => $now,
        ]);

        Database::insert('boards', [
            'project_id' => $projId,
            'name' => $lang === 'ja' ? '全般ディスカッション' : 'General Discussion',
            'description' => $lang === 'ja' ? 'プロジェクト全般の話題はこちらへ' : 'General project topics',
            'position' => 1,
        ]);
        echo "Sample project, issue, wiki, news, and forum created.\n";
    }
}

echo "Setup complete! SQLite3 DB: {$dbPath}\n";
echo "Default admin credentials: admin / admin\n";
