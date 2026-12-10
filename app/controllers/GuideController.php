<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;

class GuideController
{
    public function index(): void
    {
        $staff = Auth::user();
        View::render('shared/guide', [
            'title' => 'Customer & Staff Guide',
            'currentRole' => $staff['role'] ?? 'customer',
        ]);
    }
}
