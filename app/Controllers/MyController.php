<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Core\Setting;
use Redmine\Models\Issue;
use Redmine\Models\User;

final class MyController extends Controller
{
    public function index(): Response
    {
        return $this->redirect('/my/page');
    }

    public function page(): Response
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }
        $user = Auth::user();
        $userId = (int)$user['id'];

        $assignedIssues = Issue::search(['assigned_to_id' => 'me', 'status_id' => 'open', 'sort' => 'priority', 'dir' => 'desc'], $user, 1, 15)['items'];
        $reportedIssues = Issue::search(['author_id' => 'me', 'status_id' => 'open', 'sort' => 'updated_on', 'dir' => 'desc'], $user, 1, 15)['items'];
        $watchedIssues = Database::fetchAll(
            "SELECT i.*, p.name AS project_name, p.identifier AS project_identifier,
                    t.name AS tracker_name, s.name AS status_name, pr.name AS priority_name
             FROM watchers w
             INNER JOIN issues i ON i.id = w.watchable_id
             INNER JOIN projects p ON p.id = i.project_id
             INNER JOIN trackers t ON t.id = i.tracker_id
             INNER JOIN issue_statuses s ON s.id = i.status_id
             INNER JOIN enumerations pr ON pr.id = i.priority_id
             WHERE w.watchable_type = 'Issue' AND w.user_id = ? AND s.is_closed = 0
             ORDER BY i.updated_on DESC LIMIT 15",
            [$userId]
        );
        $recentTime = Database::fetchAll(
            'SELECT te.*, p.name AS project_name, p.identifier AS project_identifier,
                    e.name AS activity_name, i.subject AS issue_subject
             FROM time_entries te
             INNER JOIN projects p ON p.id = te.project_id
             INNER JOIN enumerations e ON e.id = te.activity_id
             LEFT JOIN issues i ON i.id = te.issue_id
             WHERE te.user_id = ?
             ORDER BY te.spent_on DESC, te.id DESC LIMIT 10',
            [$userId]
        );
        $totalRecentHours = array_sum(array_map(fn($r) => (float)$r['hours'], $recentTime));

        return $this->render('my/page', [
            'pageTitle' => l('label_my_page'),
            'assignedIssues' => $assignedIssues,
            'reportedIssues' => $reportedIssues,
            'watchedIssues' => $watchedIssues,
            'recentTime' => $recentTime,
            'totalRecentHours' => $totalRecentHours,
        ]);
    }

    public function account(): Response
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }
        $user = User::find((int)Auth::id());
        $errors = [];

        if ($this->request->method !== 'GET') {
            $firstname = trim((string)$this->request->post('firstname', ''));
            $lastname = trim((string)$this->request->post('lastname', ''));
            $mail = trim((string)$this->request->post('mail', ''));
            $language = (string)$this->request->post('language', 'ja');
            $mailNotification = (string)$this->request->post('mail_notification', 'only_my_events');

            if ($firstname === '') $errors[] = l('field_firstname') . ' ' . l('activerecord_error_blank');
            if ($lastname === '') $errors[] = l('field_lastname') . ' ' . l('activerecord_error_blank');
            if ($mail === '' || !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
                $errors[] = l('field_mail') . ' ' . l('activerecord_error_invalid');
            }

            if (empty($errors)) {
                User::update((int)$user['id'], [
                    'firstname' => $firstname,
                    'lastname' => $lastname,
                    'mail' => $mail,
                    'language' => $language,
                    'mail_notification' => $mailNotification,
                ]);
                return $this->redirect('/my/account', l('notice_account_updated'));
            }
        }

        return $this->render('my/account', [
            'pageTitle' => l('label_my_account'),
            'user' => $user,
            'apiKey' => User::apiKey((int)$user['id']),
            'errors' => $errors,
        ]);
    }

    public function password(): Response
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }
        $user = User::find((int)Auth::id());
        $errors = [];

        if ($this->request->isPost()) {
            $current = (string)$this->request->post('password', '');
            $newPass = (string)$this->request->post('new_password', '');
            $confirm = (string)$this->request->post('new_password_confirmation', '');
            $minLen = max(4, (int)Setting::get('password_min_length', '4'));

            if (!password_verify($current, (string)$user['hashed_password'])) {
                $errors[] = l('notice_account_wrong_password');
            }
            if (strlen($newPass) < $minLen) {
                $errors[] = l('field_new_password') . " ({$minLen}+)";
            }
            if ($newPass !== $confirm) {
                $errors[] = l('activerecord_error_confirmation');
            }

            if (empty($errors)) {
                User::update((int)$user['id'], ['password' => $newPass]);
                return $this->redirect('/my/account', l('notice_account_password_updated'));
            }
        }

        return $this->render('my/password', [
            'pageTitle' => l('button_change_password'),
            'errors' => $errors,
        ]);
    }

    public function apiKey(): Response
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }
        return Response::json(['api_key' => User::apiKey((int)Auth::id())]);
    }

    public function resetApiKey(): Response
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }
        User::resetApiKey((int)Auth::id());
        return $this->redirect('/my/account', l('notice_api_access_key_reseted'));
    }
}
