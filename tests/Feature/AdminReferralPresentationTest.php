<?php

namespace Tests\Feature;

use App\Models\Parrainage;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\ReferralService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReferralPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_referrals_come_first_and_the_status_counts_follow_the_search(): void
    {
        $sponsor = User::factory()->create(['name' => 'Awa Sponsor']);
        $pending = $this->createReferral($sponsor, 'Premier dossier à valider', 'pending', '2026-11-12');
        $validated = $this->createReferral($sponsor, 'Dossier déjà validé', 'validated', '2026-11-13');
        $this->createReferral(User::factory()->create(), 'Autre parrainage', 'pending', '2026-11-14');

        $url = '/admin/referrals?search=Awa+Sponsor&date_from=2026-11-01';
        $page = $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertOk()
            ->assertSee('Prévus à la validation');
        $this->assertSame([$pending->id, $validated->id], $page->viewData('sponsorships')->getCollection()->modelKeys());
        $this->assertSame(['pending' => 1, 'validated' => 1, 'rejected' => 0, 'total' => 2], $page->viewData('statusCounts'));

        $pendingPage = $this->get($url.'&status=pending')->assertOk();
        $this->assertSame([$pending->id], $pendingPage->viewData('sponsorships')->getCollection()->modelKeys());
        $this->assertSame($page->viewData('statusCounts'), $pendingPage->viewData('statusCounts'));
    }

    public function test_bonus_preview_does_not_create_a_subscription_and_validation_records_the_actual_bonus_once(): void
    {
        $sponsor = User::factory()->create();
        $referral = $this->createReferral($sponsor, 'Dossier bonus', 'pending', '2026-11-10');
        $subscriptions = app(SubscriptionService::class);
        $subscriptions->plans();
        $starter = SubscriptionPlan::where('code', 'starter')->firstOrFail();
        $starter->update(['referral_support_priority_days' => 9]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin/referrals')->assertOk()->assertSee('Prévus à la validation')
            ->assertSee('Support prioritaire pendant 9 jours');
        $this->assertDatabaseMissing('subscriptions', ['user_id' => $sponsor->id]);
        $this->assertDatabaseCount('subscription_reward_grants', 0);

        $staleRef = $referral->fresh();
        $this->from('/admin/referrals?status=pending')
            ->patch(route('admin.referrals.validate', $referral))->assertRedirect('/admin/referrals?status=pending');
        app(ReferralService::class)->validate($staleRef);
        $this->assertDatabaseCount('subscription_reward_grants', 2);
        $this->from('/admin/referrals?status=pending')
            ->patch(route('admin.referrals.reject', $staleRef))->assertSessionHasErrors('parrainage');
        $this->assertSame('validated', $staleRef->fresh()->statut);

        $starter->update(['referral_support_priority_days' => 21]);
        $this->get('/admin/referrals?status=validated')->assertOk()->assertSee('Bonus attribués')
            ->assertSee('Support prioritaire pendant 9 jours')->assertDontSee('Support prioritaire pendant 21 jours');
    }

    public function test_the_preview_uses_the_current_base_plan_even_if_a_newer_record_has_expired(): void
    {
        $sponsor = User::factory()->create();
        $referral = $this->createReferral($sponsor, 'Client avec formule', 'pending', '2026-11-10');
        app(SubscriptionService::class)->assignPlanToClient($sponsor, 'pro');
        $sponsor->subscriptions()->create([
            'plan' => 'enterprise', 'status' => 'expired', 'source' => 'admin_manual', 'started_at' => now()->addSecond(),
        ]);

        $results = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin/referrals')->assertOk()->viewData('rewardPreviews');
        $this->assertSame('pro', $results[$referral->id]['plan']);
        $this->patch(route('admin.referrals.validate', $referral))->assertSessionHasNoErrors();
        $this->assertSame($results[$referral->id], $referral->fresh()->reward_snapshot);
    }

    private function createReferral(User $sponsor, string $name, string $status, string $date): Parrainage
    {
        $client = User::factory()->create(['name' => $name]);
        $referral = Parrainage::create([
            'parrain_id' => $sponsor->id,
            'filleul_id' => $client->id,
            'code_parrainage' => 'REF-DEMO',
            'statut' => $status,
        ]);
        $referral->forceFill(['created_at' => $date])->save();

        return $referral;
    }
}
