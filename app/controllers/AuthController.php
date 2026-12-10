<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Services\AuditLogger;
use App\Services\PasswordResetService;

class AuthController
{
    public function showLogin(): void
    {
        if ($user = Auth::user()) {
            Helpers::redirect(Auth::dashboardPathForRole($user['role']));
        }
        header('Cache-Control: no-store, private');
        View::render('auth/login', ['title' => 'Staff Sign In'], null);
    }

    public function login(): void
    {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $ip = Helpers::clientIp();
        // Fits login_attempts.ticket_code VARCHAR(10) cleanly while separating from 5-char ticket codes
        $throttleKey = 'S:' . strtoupper(substr(hash('sha256', $email), 0, 8));

        $lockSeconds = Auth::checkPortalLockout($throttleKey, $ip);
        if ($lockSeconds > 0) {
            $mins = (int) ceil($lockSeconds / 60);
            Helpers::flash('danger', "Too many failed sign-in attempts. Please wait {$mins} minute(s) or use Forgot Password.");
            Helpers::redirect('/staff/login');
        }

        $user = Auth::attemptStaffLogin($email, $password);
        if (!$user) {
            $res = Auth::recordPortalFailure($throttleKey, $ip);
            if ($res['locked']) {
                Helpers::flash('danger', '5 failed login attempts reached. Staff login locked for 15 minutes.');
            } else {
                Helpers::flash('danger', 'Invalid email, password, or disabled account.');
            }
            Helpers::redirect('/staff/login');
        }

        Auth::clearPortalFailures($throttleKey, $ip);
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

    public function showForgotPassword(): void
    {
        if ($user = Auth::user()) {
            Helpers::redirect(Auth::dashboardPathForRole($user['role']));
        }
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        View::render('auth/forgot_password', ['title' => 'Forgot Password'], null);
    }

    public function sendResetLink(): void
    {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $ip = Helpers::clientIp();
        $throttleKey = 'RST:' . substr(hash('sha256', $email), 0, 12);

        if (Auth::checkPortalLockout($throttleKey, $ip) <= 0) {
            Auth::recordPortalFailure($throttleKey, $ip);
            try {
                (new PasswordResetService())->requestSelfReset($email);
            } catch (\Throwable $e) {
                // Swallow details to prevent enumeration
            }
        }

        Helpers::flash('success', 'If an active staff account matches that email, a 30-minute reset link has been sent. Check your inbox or contact your Admin.');
        Helpers::redirect('/staff/forgot-password');
    }

    public function showResetPassword(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $svc = new PasswordResetService();
        $validRow = $token !== '' ? $svc->validateToken($token) : null;

        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        View::render('auth/reset_password', [
            'title' => 'Choose a New Password',
            'token' => $token,
            'tokenValid' => $validRow !== null,
            'targetEmail' => $validRow['email'] ?? null,
        ], null);
    }

    public function completeReset(): void
    {
        $token = trim((string) ($_POST['token'] ?? ''));
        $pw = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!hash_equals($pw, $confirm)) {
            Helpers::flash('danger', 'The new passwords do not match.');
            Helpers::redirect('/staff/reset-password?token=' . urlencode($token));
        }

        $res = (new PasswordResetService())->completeReset($token, $pw);
        if (!$res['ok']) {
            Helpers::flash('danger', $res['error'] ?? 'Reset link invalid or expired.');
            Helpers::redirect('/staff/reset-password?token=' . urlencode($token));
        }

        Helpers::flash('success', 'Your password has been updated. Please sign in with your new password.');
        Helpers::redirect('/staff/login');
    }
}
