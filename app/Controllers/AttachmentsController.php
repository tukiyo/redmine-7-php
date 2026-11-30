<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Attachment;

final class AttachmentsController extends Controller
{
    public function show(): Response
    {
        $att = Attachment::find((int)$this->request->param('id'));
        if (!$att) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $path = Attachment::diskPath($att);
        if (!is_file($path)) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $mime = (string)($att['content_type'] ?: 'application/octet-stream');
        if (str_starts_with($mime, 'image/') || str_starts_with($mime, 'text/') || $mime === 'application/pdf') {
            return Response::file($path, (string)$att['filename'], $mime, true);
        }
        return $this->download();
    }

    public function download(): Response
    {
        $att = Attachment::find((int)$this->request->param('id'));
        if (!$att) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $path = Attachment::diskPath($att);
        if (!is_file($path)) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        Database::update('attachments', ['downloads' => ((int)$att['downloads']) + 1], 'id = ?', [$att['id']]);
        return Response::file($path, (string)$att['filename'], (string)($att['content_type'] ?: 'application/octet-stream'), false);
    }

    public function destroy(): Response
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }
        $att = Attachment::find((int)$this->request->param('id'));
        if (!$att) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        if (!Auth::isAdmin() && (int)$att['author_id'] !== Auth::id()) {
            return $this->renderError(403, l('notice_not_authorized'));
        }
        Attachment::delete((int)$att['id']);
        $back = $this->request->header('referer') ?: '/';
        return $this->redirect($back, l('notice_successful_delete'));
    }
}
