<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnglishLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_public_pages_and_partner_access_use_localized_copy(): void
    {
        $this->withSession(['locale' => 'en'])->get('/tarifs')->assertOk()
            ->assertSeeText('Unlimited vehicle fleet')
            ->assertDontSeeText('Flotte de véhicules illimitée');
        $this->get('/partner/login')->assertOk()
            ->assertSeeText('Partner sign-in')->assertDontSeeText('Connexion partenaire');
        $this->get('/confidentialite')->assertOk()
            ->assertSeeText('How we protect your data')->assertDontSeeText('Comment vos données sont protégées');
    }

    public function test_english_client_navigation_and_profile_do_not_fall_back_to_french(): void
    {
        $this->actingAs(User::factory()->create())->withSession(['locale' => 'en'])->get('/profile')
            ->assertOk()
            ->assertSeeText('My service requests')->assertSeeText('My subscription')
            ->assertSeeText('Password')->assertSeeText('Danger zone')
            ->assertDontSeeText('Mes prestations')->assertDontSeeText('Zone dangereuse');
    }

    public function test_english_administration_navigation_is_translated(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->withSession(['locale' => 'en'])
            ->get('/admin/clients')->assertOk()
            ->assertSeeText('Users & roles')->assertSeeText('Operations')
            ->assertDontSeeText('Utilisateurs & Rôles')->assertDontSeeText('Gestion Opérationnelle');
    }
}
