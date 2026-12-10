<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Services\AuditLogger;

class AuthController
{
    public function showLogin(): void
    {
        if ($user = Auth::user()) {
            Helpers::redirect(Auth::dashboardPathForRole($user['role']));
        }
        View::render('auth/login', ['title' => 'Staff Login']);
    }

    public function login(): void
    {
        $email = trim($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        $user = Auth::attemptStaffLogin($email, $password);
        if (!$user) {
            Helpers::flash('danger', 'Invalid email, password, or disabled account.');
            Helpers::redirect('/staff/login');
        }

        AuditLogger::log('STAFF_LOGIN', 'user', $user['id'], null, 'Staff signed in: ' . $user['email']);
        Helpers::flash('success', 'Welcome back, ' . $user['full_name'] . '!');
        Helpers::redirect(Auth::dashboardPathForRole($user['role']));
    }

    public function logout(): void
    {
        if ($user = Auth::user()) {
            AuditLogger::log('STAFF_LOGOUT', 'user', $user['id'], null, 'Staff signed out');
        }
        Auth::logoutStaff();
        Helpers::flash('info', 'You have been signed out.');
        Helpers::redirect('/staff/login');
    }
}
