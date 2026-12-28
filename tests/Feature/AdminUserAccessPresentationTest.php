<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserAccessPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_by_phone_can_be_combined_with_role_and_access_status_across_pages(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (range(1, 9) as $number) {
            User::factory()->create([
                'name' => 'Partenaire recette '.$number, 'role' => 'partner',
                'phone' => '+229019712340'.$number, 'status' => 'inactive',
            ]);
        }
        User::factory()->create(['role' => 'partner', 'phone' => '+2290197123400', 'status' => 'active']);
        User::factory()->create(['role' => 'client', 'phone' => '+2290197123402', 'status' => 'inactive']);

        $filters = ['search' => '+229 01 97 12 34 0', 'role' => 'partner', 'status' => 'inactive'];
        $response = $this->get(route('admin.users.index', $filters))->assertOk();
        $users = $response->viewData('users');
        $this->assertSame(9, $users->total());
        $this->assertSame(8, $users->count());
        $this->assertSame(['total' => 10, 'active' => 1, 'inactive' => 9], $response->viewData('overview'));
        parse_str(parse_url($users->nextPageUrl(), PHP_URL_QUERY), $query);
        $this->assertSame($filters + ['page' => '2'], $query);
        $this->get($users->nextPageUrl())->assertOk()->assertSeeText('Partenaire Recette 1');
    }

    public function test_edit_form_places_role_before_contact_details_and_keeps_the_current_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $account = User::factory()->create(['role' => 'commercial']);

        $response = $this->get(route('admin.users.edit', $account))->assertOk()
            ->assertSeeInOrder(['Rôle et accès', 'Informations personnelles', 'Nouveau mot de passe']);
        $html = new \DOMDocument;
        @$html->loadHTML($response->getContent());
        $xpath = new \DOMXPath($html);
        $this->assertSame('commercial', $xpath->evaluate('string(//select[@name="role"]/option[@selected]/@value)'));
    }

    public function test_account_removal_keeps_the_current_search_role_and_status(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $staff = User::factory()->create(['role' => 'collaborateur', 'status' => 'inactive']);
        $filters = ['search' => 'Recette', 'role' => 'collaborateur', 'status' => 'inactive', 'page' => 2];
        $action = route('admin.users.destroy', ['user' => $staff, 'from_list' => 1] + $filters);

        $this->delete($action)->assertRedirect(route('admin.users.index', $filters));
        $this->assertSoftDeleted($staff);
    }
}
