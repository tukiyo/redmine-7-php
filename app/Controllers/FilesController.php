<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Attachment;

final class FilesController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_files')) return $resp;
        $this->currentMenuItem = 'files';

        $projectFiles = Attachment::forContainer('Project', (int)$this->project['id']);
        $versions = Database::fetchAll('SELECT * FROM versions WHERE project_id = ? ORDER BY effective_date ASC, name ASC', [$this->project['id']]);
        foreach ($versions as &$v) {
            $v['files'] = Attachment::forContainer('Version', (int)$v['id']);
        }

        return $this->render('files/index', [
            'pageTitle' => l('label_attachment_plural'),
            'projectFiles' => $projectFiles,
            'versions' => $versions,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('manage_files')) return $resp;
        $this->currentMenuItem = 'files';
        $versions = Database::fetchAll('SELECT * FROM versions WHERE project_id = ? ORDER BY name ASC', [$this->project['id']]);
        return $this->render('files/new', [
            'pageTitle' => l('label_attachment_new'),
            'versions' => $versions,
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('manage_files')) return $resp;
        $versionId = (int)$this->request->post('version_id', 0);
        $containerType = $versionId > 0 ? 'Version' : 'Project';
        $containerId = $versionId > 0 ? $versionId : (int)$this->project['id'];
        $desc = trim((string)$this->request->post('description', ''));

        if (!empty($this->request->files['attachments'])) {
            Attachment::saveUploadedFiles($containerType, $containerId, (int)(Auth::id() ?? 1), $this->request->files['attachments'], $desc);
        }
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/files', l('notice_successful_create'));
    }
}
