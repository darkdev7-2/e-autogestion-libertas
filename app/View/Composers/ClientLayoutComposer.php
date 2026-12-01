<?php

namespace App\View\Composers;

use App\Support\ClientNavigation;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ClientLayoutComposer
{
    public function __construct(private readonly ClientNavigation $clientNavigation) {}

    public function compose(View $view): void
    {
        $user = Auth::user();

        $view->with('clientNavigation', $user ? $this->clientNavigation->build($user) : [
            'user'     => [],
            'sections' => [],
        ]);
    }
}
