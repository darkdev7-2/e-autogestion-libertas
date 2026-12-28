<?php

namespace Tests;

use App\Models\User;
use App\Services\Auth\ProfessionalLoginVerification;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as LaravelTestCase;

abstract class TestCase extends LaravelTestCase
{
    public function actingAs(Authenticatable $user, $guard = null)
    {
        if ($user instanceof User && $user->requiresProfessionalLoginCode() && in_array($guard, [null, 'web'], true)) {
            $this->withSession([ProfessionalLoginVerification::VERIFIED => app(ProfessionalLoginVerification::class)->stamp($user)]);
        }

        return parent::actingAs($user, $guard);
    }
}
