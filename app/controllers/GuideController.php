<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;

class GuideController
{
    public function index(): void
    {
        $staff = Auth::user();
        $reqRole = trim((string) ($_GET['role'] ?? ''));
        $allowedRoles = ['customer', 'cashier', 'technician', 'admin'];
        $currentRole = in_array($reqRole, $allowedRoles, true)
            ? $reqRole
            : ($staff['role'] ?? 'customer');

        View::render('shared/guide', [
            'title'       => 'Customer & Staff Guide',
            'currentRole' => $currentRole,
            'staffUser'   => $staff,
        ], null);
    }
}
