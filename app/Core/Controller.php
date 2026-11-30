<?php
declare(strict_types=1);

namespace Redmine\Core;

use Redmine\Models\Project;

abstract class Controller
{
    protected Request $request;
    protected ?array $project = null;
    protected string $currentMenuItem = '';

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function runAction(string $action): Response
    {
        // Determine language
        $user = Auth::user();
        $lang = ($user && !empty($user['language']))
            ? (string)$user['language']
            : (string)Setting::get('default_language', 'ja');
        I18n::setLocale($lang);

        // Enforce login_required if enabled
        $publicPaths = ['/login', '/logout', '/account/register', '/account/lost_password', '/up', '/robots'];
        if (Setting::getBool('login_required') && !Auth::loggedIn()) {
            $isPublic = false;
            foreach ($publicPaths as $pp) {
                if ($this->request->path === $pp || str_starts_with($this->request->path, $pp . '/')) {
                    $isPublic = true;
                    break;
                }
            }
            if (!$isPublic) {
                if ($this->request->isJson()) {
                    return Response::json(['error' => 'Unauthorized'], 401);
                }
                return Response::redirect('/login?back_url=' . rawurlencode($this->request->path));
            }
        }

        // CSRF protection for mutating web requests (skip for API key / JSON API requests)
        if (in_array($this->request->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && !$this->request->isJson()
            && $this->request->apiKey() === null
        ) {
            $token = $this->request->post('authenticity_token') ?? $this->request->header('x-csrf-token');
            if (!Session::verifyCsrf(is_string($token) ? $token : null)) {
                return $this->renderError(422, 'Invalid authenticity token (CSRF verification failed).');
            }
        }

        $result = $this->$action();
        if ($result instanceof Response) {
            return $result;
        }
        return Response::html((string)$result);
    }

    protected function render(string $template, array $data = [], ?string $layout = 'layouts/base', int $status = 200): Response
    {
        $defaults = [
            'project' => $this->project,
            'currentUser' => Auth::user(),
            'currentMenuItem' => $this->currentMenuItem,
            'request' => $this->request,
            'flashes' => Session::consumeFlashes(),
            'allProjects' => Project::visibleForUser(Auth::user()),
        ];
        $html = View::render($template, array_merge($defaults, $data), $layout);
        return Response::html($html, $status);
    }

    protected function renderError(int $status, string $message): Response
    {
        if ($this->request->isJson()) {
            return Response::json(['error' => $message], $status);
        }
        return $this->render('layouts/error', [
            'status' => $status,
            'title' => (string)$status,
            'message' => $message,
        ], 'layouts/base', $status);
    }

    protected function redirect(string $url, ?string $notice = null, ?string $error = null): Response
    {
        if ($notice !== null) {
            Session::flash('notice', $notice);
        }
        if ($error !== null) {
            Session::flash('error', $error);
        }
        return Response::redirect($url);
    }

    protected function requireLogin(): ?Response
    {
        if (!Auth::loggedIn()) {
            if ($this->request->isJson()) {
                return Response::json(['error' => 'Unauthorized'], 401);
            }
            return Response::redirect('/login?back_url=' . rawurlencode($this->request->path));
        }
        return null;
    }

    protected function requireAdmin(): ?Response
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }
        if (!Auth::isAdmin()) {
            return $this->renderError(403, I18n::t('notice_not_authorized'));
        }
        return null;
    }

    protected function requirePermission(string $permission, ?array $project = null): ?Response
    {
        $targetProject = $project ?? $this->project;
        if (!Permission::allowed($permission, $targetProject, Auth::user())) {
            if (!Auth::loggedIn()) {
                if ($this->request->isJson()) {
                    return Response::json(['error' => 'Unauthorized'], 401);
                }
                return Response::redirect('/login?back_url=' . rawurlencode($this->request->path));
            }
            return $this->renderError(403, I18n::t('notice_not_authorized'));
        }
        return null;
    }

    protected function findProject(string $paramKey = 'project_id'): ?Response
    {
        $idOrIdent = $this->request->param($paramKey) ?? $this->request->param('id');
        if ($idOrIdent === null || $idOrIdent === '') {
            return $this->renderError(404, I18n::t('notice_file_not_found'));
        }
        $project = Project::findByIdentifierOrId((string)$idOrIdent);
        if (!$project) {
            return $this->renderError(404, I18n::t('notice_file_not_found'));
        }
        // Check visibility
        if (!Project::isVisible($project, Auth::user())) {
            if (!Auth::loggedIn()) {
                return Response::redirect('/login?back_url=' . rawurlencode($this->request->path));
            }
            return $this->renderError(403, I18n::t('notice_not_authorized'));
        }
        $this->project = $project;
        return null;
    }

    protected function findOptionalProject(string $paramKey = 'project_id'): ?Response
    {
        $idOrIdent = $this->request->param($paramKey);
        if ($idOrIdent === null || $idOrIdent === '') {
            return null;
        }
        return $this->findProject($paramKey);
    }
}
