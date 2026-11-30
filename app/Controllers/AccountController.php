<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Response;
use Redmine\Core\Setting;
use Redmine\Models\User;

final class AccountController extends Controller
{
    public function login(): Response
    {
        if (Auth::loggedIn()) {
            return $this->redirect('/my/page');
        }

        $backUrl = (string)($this->request->input('back_url') ?? '/my/page');
        if (!str_starts_with($backUrl, '/') || str_starts_with($backUrl, '//')) {
            $backUrl = '/my/page';
        }

        $error = null;
        $username = '';

        if ($this->request->isPost()) {
            $username = trim((string)$this->request->post('username', ''));
            $password = (string)$this->request->post('password', '');
            $user = User::authenticate($username, $password);
            if ($user) {
                Auth::login($user);
                return $this->redirect($backUrl === '/login' ? '/my/page' : $backUrl);
            }
            $error = l('notice_account_invalid_credentials');
        }

        return $this->render('account/login', [
            'pageTitle' => l('label_login'),
            'backUrl' => $backUrl,
            'username' => $username,
            'error' => $error,
        ]);
    }

    public function logout(): Response
    {
        Auth::logout();
        return $this->redirect('/');
    }

    public function register(): Response
    {
        if (Setting::get('self_registration', '3') === '0') {
            return $this->renderError(403, l('notice_not_authorized'));
        }

        $errors = [];
        $data = [
            'login' => '',
            'firstname' => '',
            'lastname' => '',
            'mail' => '',
            'language' => Setting::get('default_language', 'ja'),
        ];

        if ($this->request->isPost()) {
            $data = [
                'login' => trim((string)$this->request->post('login', '')),
                'firstname' => trim((string)$this->request->post('firstname', '')),
                'lastname' => trim((string)$this->request->post('lastname', '')),
                'mail' => trim((string)$this->request->post('mail', '')),
                'language' => (string)$this->request->post('language', 'ja'),
                'password' => (string)$this->request->post('password', ''),
                'password_confirmation' => (string)$this->request->post('password_confirmation', ''),
            ];

            if ($data['login'] === '' || !preg_match('/^[a-zA-Z0-9_\-.@]+$/', $data['login'])) {
                $errors[] = l('field_login') . ' ' . l('activerecord_error_invalid');
            } elseif (User::findByLogin($data['login'])) {
                $errors[] = l('field_login') . ' ' . l('activerecord_error_taken');
            }
            if ($data['firstname'] === '') $errors[] = l('field_firstname') . ' ' . l('activerecord_error_blank');
            if ($data['lastname'] === '') $errors[] = l('field_lastname') . ' ' . l('activerecord_error_blank');
            if ($data['mail'] === '' || !filter_var($data['mail'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = l('field_mail') . ' ' . l('activerecord_error_invalid');
            }
            $minLen = max(4, (int)Setting::get('password_min_length', '4'));
            if (strlen($data['password']) < $minLen) {
                $errors[] = l('field_password') . ' (' . $minLen . '+ chars)';
            }
            if ($data['password'] !== $data['password_confirmation']) {
                $errors[] = l('activerecord_error_confirmation');
            }

            if (empty($errors)) {
                $status = Setting::get('self_registration', '3') === '3' ? User::STATUS_ACTIVE : User::STATUS_REGISTERED;
                $userId = User::create(array_merge($data, ['status' => $status]));
                if ($status === User::STATUS_ACTIVE) {
                    $user = User::find($userId);
                    Auth::login($user);
                    return $this->redirect('/my/page', l('notice_account_activated'));
                }
                return $this->redirect('/login', l('notice_account_register_done'));
            }
        }

        return $this->render('account/register', [
            'pageTitle' => l('label_register'),
            'data' => $data,
            'errors' => $errors,
        ]);
    }
}
