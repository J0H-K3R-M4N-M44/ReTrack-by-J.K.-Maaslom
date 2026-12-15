<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Services\WalkthroughCatalog;

class GuideController
{
    public function index(): void
    {
        $staff = Auth::user();
        $staffRole = WalkthroughCatalog::staffRole($staff);
        $currentRole = WalkthroughCatalog::guideRole($_GET['role'] ?? null, $staffRole);
        $customerAuthenticated = Auth::customerTicketId() !== null;

        View::render('shared/guide', [
            'title'       => 'Help & Guided Walkthroughs',
            'currentRole' => $currentRole,
            'staffUser'   => $staff,
            'signedInRole' => $staffRole,
            'customerAuthenticated' => $customerAuthenticated,
            'guideTours' => WalkthroughCatalog::guideTours($currentRole, $staffRole, $customerAuthenticated),
        ]);
    }
}
