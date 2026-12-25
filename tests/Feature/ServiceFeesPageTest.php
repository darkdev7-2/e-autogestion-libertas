<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServiceFeesPageTest extends TestCase
{
    public function test_guests_can_consult_the_four_service_fees(): void
    {
        $this->withoutVite();

        $this->get('/tarifs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Fees')
                ->has('services', 4)
                ->where('services.tvm.fee', 1000)
                ->where('services.insurance_renewal.fee', 1000)
                ->where('services.insurance_renewal.additionalCost', 'Montant de la prime')
                ->where('services.inspection_appointment.fee', 1000)
                ->where('services.inspection_transport.fee', 5000)
                ->where('starterVehicleLimit', 2));
    }
}
