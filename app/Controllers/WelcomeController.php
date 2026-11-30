<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Core\TextFormatter;
use Redmine\Models\Project;

final class WelcomeController extends Controller
{
    public function index(): Response
    {
        $visibleIds = Project::visibleProjectIds(Auth::user());
        $latestNews = [];
        $latestProjects = [];

        if (!empty($visibleIds)) {
            $placeholders = implode(',', array_fill(0, count($visibleIds), '?'));
            $latestNews = Database::fetchAll(
                "SELECT n.*, p.name AS project_name, p.identifier AS project_identifier,
                        u.login, u.firstname, u.lastname
                 FROM news n
                 INNER JOIN projects p ON p.id = n.project_id
                 INNER JOIN users u ON u.id = n.author_id
                 WHERE n.project_id IN ({$placeholders})
                 ORDER BY n.created_on DESC LIMIT 5",
                $visibleIds
            );
            $latestProjects = Database::fetchAll(
                "SELECT * FROM projects WHERE id IN ({$placeholders}) AND status = 1 ORDER BY created_on DESC LIMIT 5",
                $visibleIds
            );
        }

        return $this->render('welcome/index', [
            'pageTitle' => l('label_home'),
            'latestNews' => $latestNews,
            'latestProjects' => $latestProjects,
        ]);
    }

    public function health(): Response
    {
        return Response::json([
            'status' => 'ok',
            'app' => 'Redmine',
            'version' => '7.0.3-php8',
            'php' => PHP_VERSION,
            'sqlite' => Database::sqliteVersion(),
        ]);
    }

    public function robots(): Response
    {
        return Response::text("User-agent: *\nDisallow: /issues/gantt\nDisallow: /issues/calendar\nDisallow: /activity\nDisallow: /search\n");
    }

    public function previewText(): Response
    {
        $text = (string)$this->request->post('text', '');
        $projIdent = $this->request->post('project_id');
        $proj = $projIdent ? Project::findByIdentifierOrId((string)$projIdent) : null;
        return Response::html(TextFormatter::format($text, $proj));
    }
}
