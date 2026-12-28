<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminSeoSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_edit_each_language_and_keep_default_fields(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/settings?section=seo')->assertOk()
            ->assertSee('Référencement')->assertSee('Gestion automobile au Bénin | AutoSûr')
            ->assertSee('Vehicle management in Benin | AutoSûr')->assertSee(url('/sitemap.xml'));

        $this->get('/')->assertOk()->assertSee('<title>Gestion automobile au Bénin | AutoSûr</title>', false);
        $body = [
            'metadata' => [
                'fr' => ['title' => 'En route avec AutoSûr', 'description' => ''],
                'en' => ['title' => 'Get on the road & stay up to date', 'description' => 'Track <vehicle> paperwork in Benin.'],
            ],
        ];
        $this->patch('/admin/settings/seo/home', $body)->assertRedirect('/admin/settings?section=seo&seo_page=home')
            ->assertSessionHas('success');

        $french = Str::before($this->withSession(['locale' => 'fr'])->get('/')->assertOk()->getContent(), '</head>');
        $english = Str::before($this->withSession(['locale' => 'en'])->get('/')->assertOk()->getContent(), '</head>');
        $this->assertStringContainsString('<title>En route avec AutoSûr</title>', $french);
        $this->assertStringContainsString('Suivez vos documents automobiles au Bénin', $french);
        $this->assertStringContainsString('<title>Get on the road &amp; stay up to date</title>', $english);
        $this->assertStringContainsString('content="Track &lt;vehicle&gt; paperwork in Benin."', $english);
        $this->get('/tarifs')->assertOk()->assertSee('<title>Plans and vehicle service fees | AutoSûr</title>', false);

        $this->patch('/admin/settings/seo/home', ['metadata' => [
            'fr' => ['title' => '', 'description' => ''], 'en' => ['title' => '', 'description' => ''],
        ]])->assertSessionHas('success');
        $this->get('/')->assertOk()->assertSee('<title>Vehicle management in Benin | AutoSûr</title>', false);
        auth()->logout();
        $this->get('/client/login')->assertOk()->assertSee('name="robots" content="noindex"', false);
    }

    public function test_seo_editing_rejects_other_roles_unknown_pages_and_invalid_fields(): void
    {
        $input = ['metadata' => [
            'fr' => ['title' => 'Titre français', 'description' => null],
            'en' => ['title' => str_repeat('a', 181), 'description' => null],
        ]];

        $this->actingAs(User::factory()->create(['role' => 'collaborateur']))
            ->get('/admin/settings?section=seo')->assertForbidden();
        $this->patch('/admin/settings/seo/home', $input)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch('/admin/settings/seo/client-login', $input)->assertNotFound();
        $this->patch('/admin/settings/seo/home', $input)->assertSessionHasErrors('metadata.en.title');
        $this->assertDatabaseMissing('settings', ['key' => 'seo.page.home']);
    }
}
