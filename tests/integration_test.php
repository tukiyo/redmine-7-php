#!/usr/bin/env php
<?php
declare(strict_types=1);

// Use isolated temporary SQLite3 DB for testing
$testDb = sys_get_temp_dir() . '/redmine7_php_test_' . getmypid() . '.sqlite3';
putenv("REDMINE_DB_PATH={$testDb}");

require_once dirname(__DIR__) . '/bootstrap.php';

use Redmine\Core\Auth;
use Redmine\Core\Database;
use Redmine\Core\DefaultDataLoader;
use Redmine\Core\Migrator;
use Redmine\Core\Request;
use Redmine\Core\Response;
use Redmine\Core\Router;
use Redmine\Core\Session;
use Redmine\Models\User;

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

function dispatch(Router $router, string $method, string $uri, array $query = [], array $body = [], array $headers = []): Response
{
    if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
        && !str_ends_with(parse_url($uri, PHP_URL_PATH) ?: '', '.json')
        && !isset($headers['x-redmine-api-key'])
        && !isset($body['authenticity_token'])
    ) {
        $body['authenticity_token'] = Session::csrfToken();
    }
    $req = new Request($method, $uri, $query, $body, [], $headers);
    Auth::initFromRequest($req);
    return $router->dispatch($req);
}

try {
    // 1. Setup SQLite3 DB
    Session::start(true);
    Migrator::migrate();
    DefaultDataLoader::seedAdminAndBuiltins();
    $loaded = DefaultDataLoader::load('ja');
    assertTrue($loaded === true, 'SQLite3 migration & default data load');
    assertTrue(is_file($testDb), 'SQLite3 database file created');

    $router = new Router();
    (require REDMINE_ROOT . '/config/routes.php')($router);

    // 2. Health & Home
    $r = dispatch($router, 'GET', '/up');
    assertTrue($r->status === 200 && str_contains($r->body, '"status": "ok"'), 'GET /up returns 200 OK JSON');

    $r = dispatch($router, 'GET', '/');
    assertTrue($r->status === 200 && str_contains($r->body, 'Redmine'), 'GET / renders Home page');

    // 3. Login & Auth
    $r = dispatch($router, 'GET', '/login');
    assertTrue($r->status === 200 && str_contains($r->body, 'login-form'), 'GET /login renders login form');

    $r = dispatch($router, 'POST', '/login', [], ['username' => 'admin', 'password' => 'wrong']);
    assertTrue($r->status === 200 && str_contains($r->body, 'flash error'), 'POST /login rejects invalid password');

    $r = dispatch($router, 'POST', '/login', [], ['username' => 'admin', 'password' => 'admin']);
    assertTrue($r->status === 302 && ($r->headers['Location'] ?? '') === '/my/page', 'POST /login succeeds for admin/admin');

    $r = dispatch($router, 'GET', '/my/page');
    assertTrue($r->status === 200 && str_contains($r->body, 'マイページ'), 'GET /my/page renders My Page');

    $r = dispatch($router, 'GET', '/my/account');
    assertTrue($r->status === 200 && str_contains($r->body, 'APIアクセスキー'), 'GET /my/account renders account settings');

    // 4. Project CRUD
    $r = dispatch($router, 'POST', '/projects', [], [
        'name' => 'Alpha Project',
        'identifier' => 'alpha-proj',
        'description' => 'Test project description',
        'is_public' => '1',
    ]);
    assertTrue($r->status === 302 && str_contains($r->headers['Location'] ?? '', '/projects/alpha-proj'), 'POST /projects creates project');

    $r = dispatch($router, 'GET', '/projects/alpha-proj');
    assertTrue($r->status === 200 && str_contains($r->body, 'Alpha Project') && str_contains($r->body, 'has-main-menu') && !str_contains($r->body, 'wiki_syntax.css'), 'GET /projects/alpha-proj renders Overview with has-main-menu');

    $r = dispatch($router, 'GET', '/non-existent-page-404');
    assertTrue($r->status === 404 && str_contains($r->body, '404'), 'GET unknown path renders 404 cleanly without warnings');

    $r = dispatch($router, 'GET', '/projects/alpha-proj/settings');
    assertTrue($r->status === 200 && str_contains($r->body, 'alpha-proj'), 'GET /projects/alpha-proj/settings renders Settings');

    // 5. Version & Roadmap
    $r = dispatch($router, 'POST', '/projects/alpha-proj/versions', [], [
        'name' => 'v1.0',
        'description' => 'First milestone',
        'effective_date' => date('Y-m-d', strtotime('+10 days')),
        'status' => 'open',
    ]);
    assertTrue($r->status === 302, 'POST version creates version');
    $r = dispatch($router, 'GET', '/projects/alpha-proj/roadmap');
    assertTrue($r->status === 200 && str_contains($r->body, 'v1.0'), 'GET roadmap displays v1.0');

    // 6. Issue CRUD, Journal diff, Reactions, Watch, CSV/JSON Export
    $r = dispatch($router, 'POST', '/projects/alpha-proj/issues', [], [
        'tracker_id' => '1',
        'subject' => 'Fix SQLite3 migration bug',
        'description' => "Details with **Markdown** and #1 link.",
        'status_id' => '1',
        'priority_id' => '2',
        'start_date' => date('Y-m-d'),
        'due_date' => date('Y-m-d', strtotime('+5 days')),
        'done_ratio' => '20',
        'estimated_hours' => '4.5',
    ]);
    assertTrue($r->status === 302 && ($r->headers['Location'] ?? '') === '/issues/1', 'POST issue creates issue #1');

    $r = dispatch($router, 'GET', '/issues/1');
    assertTrue($r->status === 200 && str_contains($r->body, 'Fix SQLite3 migration bug') && str_contains($r->body, '<strong>Markdown</strong>'), 'GET /issues/1 renders issue & Markdown');

    // Update issue & check journal history
    $r = dispatch($router, 'POST', '/issues/1', [], [
        'status_id' => '2',
        'done_ratio' => '60',
        'notes' => 'Working on it now!',
    ]);
    assertTrue($r->status === 302, 'POST /issues/1 updates issue with journal');

    $r = dispatch($router, 'GET', '/issues/1');
    assertTrue($r->status === 200 && str_contains($r->body, 'Working on it now!') && str_contains($r->body, '60%'), 'GET /issues/1 displays journal note & changes');

    // Reaction toggle (Redmine 7.0)
    $r = dispatch($router, 'POST', '/reactions', [], ['reactable_type' => 'Issue', 'reactable_id' => '1', 'back_url' => '/issues/1']);
    assertTrue($r->status === 302, 'POST /reactions toggles thumbs up');

    // CSV & JSON export
    $r = dispatch($router, 'GET', '/projects/alpha-proj/issues.csv');
    assertTrue($r->status === 200 && str_contains($r->body, 'Fix SQLite3 migration bug'), 'GET issues.csv exports CSV');

    // 7. Gantt, Calendar, Activity, Reports
    $r = dispatch($router, 'GET', '/projects/alpha-proj/issues/gantt');
    assertTrue($r->status === 200 && str_contains($r->body, 'gantt-bar'), 'GET gantt renders Gantt chart with bar');

    $r = dispatch($router, 'GET', '/projects/alpha-proj/issues/calendar');
    assertTrue($r->status === 200 && str_contains($r->body, 'table class="cal"'), 'GET calendar renders calendar grid');

    $r = dispatch($router, 'GET', '/projects/alpha-proj/activity');
    assertTrue($r->status === 200 && str_contains($r->body, 'Fix SQLite3 migration bug'), 'GET activity renders timeline');

    $r = dispatch($router, 'GET', '/projects/alpha-proj/issues/report');
    assertTrue($r->status === 200 && str_contains($r->body, 'issue-report'), 'GET issues/report renders summary tables');

    // 8. Time Tracking & Report
    $r = dispatch($router, 'POST', '/issues/1/time_entries', [], [
        'hours' => '2.5',
        'spent_on' => date('Y-m-d'),
        'comments' => 'Investigated schema',
    ]);
    assertTrue($r->status === 302, 'POST time_entries logs spent time');

    $r = dispatch($router, 'GET', '/projects/alpha-proj/time_entries');
    assertTrue($r->status === 200 && str_contains($r->body, '2.50'), 'GET time_entries shows logged hours');

    $r = dispatch($router, 'GET', '/projects/alpha-proj/time_entries/report');
    assertTrue($r->status === 200 && str_contains($r->body, '2.50'), 'GET time_entries/report aggregates hours');

    // 9. Wiki (create, edit, history, diff)
    $r = dispatch($router, 'POST', '/projects/alpha-proj/wiki/Wiki', [], ['text' => "# Welcome\nVersion 1", 'comments' => 'v1']);
    assertTrue($r->status === 302, 'POST wiki creates v1');
    $r = dispatch($router, 'POST', '/projects/alpha-proj/wiki/Wiki', [], ['text' => "# Welcome\nVersion 2 with #1", 'comments' => 'v2']);
    assertTrue($r->status === 302, 'POST wiki creates v2');
    $r = dispatch($router, 'GET', '/projects/alpha-proj/wiki/Wiki');
    assertTrue($r->status === 200 && str_contains($r->body, 'Version 2') && str_contains($r->body, '/issues/1'), 'GET wiki renders Markdown + #1 issue link');
    $r = dispatch($router, 'GET', '/projects/alpha-proj/wiki/Wiki/history');
    assertTrue($r->status === 200 && str_contains($r->body, 'v2') && str_contains($r->body, 'v1'), 'GET wiki history lists versions');
    $r = dispatch($router, 'GET', '/projects/alpha-proj/wiki/Wiki/diff', ['version_from' => '1', 'version' => '2']);
    assertTrue($r->status === 200 && str_contains($r->body, 'diff_in'), 'GET wiki diff renders diff');

    // 10. News, Documents, Boards/Messages, Search
    $r = dispatch($router, 'POST', '/projects/alpha-proj/news', [], ['title' => 'Release Announcement', 'summary' => 'Big update', 'description' => 'Details here']);
    assertTrue($r->status === 302, 'POST news creates news');
    $r = dispatch($router, 'GET', '/news/1');
    assertTrue($r->status === 200 && str_contains($r->body, 'Release Announcement'), 'GET /news/1 renders news');

    $r = dispatch($router, 'POST', '/projects/alpha-proj/documents', [], ['title' => 'Architecture Doc', 'description' => 'SQLite3 design']);
    assertTrue($r->status === 302, 'POST documents creates document');
    $r = dispatch($router, 'GET', '/documents/1');
    assertTrue($r->status === 200 && str_contains($r->body, 'Architecture Doc'), 'GET /documents/1 renders document');

    $r = dispatch($router, 'POST', '/projects/alpha-proj/boards', [], ['name' => 'Dev Forum', 'description' => 'Development topics']);
    assertTrue($r->status === 302, 'POST boards creates board');
    $r = dispatch($router, 'POST', '/boards/1/topics/new', [], ['subject' => 'Hello PHP 8', 'content' => 'First post!']);
    assertTrue($r->status === 302, 'POST topic creates forum topic');
    $r = dispatch($router, 'GET', '/boards/1/topics/1');
    assertTrue($r->status === 200 && str_contains($r->body, 'Hello PHP 8'), 'GET topic renders message');

    $r = dispatch($router, 'GET', '/search', ['q' => 'SQLite3']);
    assertTrue($r->status === 200 && str_contains($r->body, 'Fix SQLite3 migration bug') && str_contains($r->body, 'Architecture Doc'), 'GET /search finds issues and documents');

    // 11. Admin screens
    $adminUrls = [
        '/admin', '/admin/projects', '/admin/info', '/users', '/groups',
        '/roles', '/roles/permissions', '/trackers', '/issue_statuses',
        '/workflows/edit', '/custom_fields', '/enumerations', '/settings', '/webhooks',
    ];
    foreach ($adminUrls as $url) {
        $r = dispatch($router, 'GET', $url);
        assertTrue($r->status === 200, "GET {$url} returns 200 OK");
    }

    // 12. REST JSON API with API Key
    $apiKey = User::apiKey(1);
    Session::resetMemory();
    Session::start(true);
    $r = dispatch($router, 'GET', '/issues.json', [], [], ['x-redmine-api-key' => $apiKey]);
    $json = json_decode($r->body, true);
    assertTrue($r->status === 200 && ($json['total_count'] ?? 0) === 1, 'REST API GET /issues.json works with API key');

    $r = dispatch($router, 'POST', '/issues.json', [], [
        'issue' => [
            'project_id' => 'alpha-proj',
            'subject' => 'Created via REST API',
        ],
    ], ['x-redmine-api-key' => $apiKey, 'content-type' => 'application/json']);
    $created = json_decode($r->body, true);
    assertTrue($r->status === 201 && ($created['issue']['subject'] ?? '') === 'Created via REST API', 'REST API POST /issues.json creates issue');

    echo "\n========================================\n";
    echo "Tests Passed: {$passed}, Failed: {$failed}\n";
    echo "========================================\n";
} finally {
    foreach ([$testDb, $testDb . '-wal', $testDb . '-shm'] as $f) {
        if (is_file($f)) {
            @unlink($f);
        }
    }
}

exit($failed > 0 ? 1 : 0);
