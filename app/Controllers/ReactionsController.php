<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Response;
use Redmine\Models\Reaction;

final class ReactionsController extends Controller
{
    public function toggle(): Response
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }
        $type = (string)$this->request->post('reactable_type', 'Issue');
        $id = (int)$this->request->post('reactable_id', 0);
        if (!in_array($type, ['Issue', 'Journal', 'News', 'Message'], true) || $id <= 0) {
            return $this->renderError(400, 'Invalid reaction target');
        }
        $active = Reaction::toggle($type, $id, (int)Auth::id());
        $count = Reaction::countFor($type, $id);

        if ($this->request->isJson() || $this->request->isAjax()) {
            return Response::json(['reacted' => $active, 'count' => $count]);
        }

        $back = $this->request->post('back_url') ?: $this->request->header('referer') ?: '/';
        return $this->redirect((string)$back);
    }
}
