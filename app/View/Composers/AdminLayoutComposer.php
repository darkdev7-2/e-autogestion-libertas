<?php

namespace App\View\Composers;

use App\Support\AdminNavigation;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminLayoutComposer
{
    public function __construct(private readonly AdminNavigation $adminNavigation) {}

    public function compose(View $view): void
    {
        $user = Auth::user();

        $view->with('adminNavigation', $user ? $this->adminNavigation->build($user) : [
            'user' => [],
            'sections' => [],
        ]);
    }
}
