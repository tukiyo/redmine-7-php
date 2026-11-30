<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Core\Setting;

final class SettingsController extends Controller
{
    public function edit(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $tab = (string)$this->request->input('tab', 'general');

        if ($this->request->isPost()) {
            $settings = (array)$this->request->post('settings', []);
            $checkboxesByTab = [
                'general' => ['reactions_enabled', 'webhooks_enabled'],
                'authentication' => ['login_required'],
                'projects' => ['default_projects_public'],
                'api' => ['rest_api_enabled'],
            ];
            foreach ($checkboxesByTab[$tab] ?? [] as $cb) {
                Setting::set($cb, !empty($settings[$cb]) ? '1' : '0');
            }
            foreach ($settings as $key => $val) {
                if (array_key_exists($key, Setting::DEFAULTS)) {
                    Setting::set($key, $val);
                }
            }
            return $this->redirect('/settings?tab=' . rawurlencode($tab), l('notice_successful_update'));
        }

        return $this->render('settings/edit', [
            'pageTitle' => l('label_settings'),
            'tab' => $tab,
            'settings' => Setting::all(),
            'trackers' => Database::fetchAll('SELECT * FROM trackers ORDER BY position ASC'),
        ]);
    }
}
