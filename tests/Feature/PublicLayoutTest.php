<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_solutions_keeps_direct_links_to_documents_and_reminders_in_both_languages(): void
    {
        $this->get(route('public.solutions.documents'))->assertRedirect(route('public.solutions').'#documents');
        $this->get(route('public.solutions.rappels'))->assertRedirect(route('public.solutions').'#rappels');

        foreach (['fr' => 'Vos documents par véhicule', 'en' => 'Your documents by vehicle'] as $locale => $heading) {
            $this->withSession(['locale' => $locale])->get(route('public.solutions'))->assertOk()
                ->assertSee('href="#documents"', false)
                ->assertSee('href="#rappels"', false)
                ->assertSee('<section id="documents"', false)
                ->assertSee('<section id="rappels"', false)
                ->assertSeeText($heading);
        }
    }

    public function test_each_showcase_page_renders_unique_metadata_in_both_languages(): void
    {
        $pages = [
            'fr' => [
                '/' => ['Gestion automobile au Bénin', 'de la TVM et de la visite technique'],
                '/solutions' => ['Solutions auto pour particuliers et entreprises', 'choisissez le parcours'],
                '/solutions/fleet' => ['Gestion de flotte automobile au Bénin', 'demandez une démo'],
                '/tarifs' => ['Tarifs, forfaits et frais de démarches auto', 'Starter, Professionnel et Entreprise'],
                '/visite-technique' => ['Aide à la visite technique au Bénin', 'sans créer de compte'],
                '/contact' => ['Contact et assistance', 'votre compte'],
                '/mentions-legales' => ['Mentions légales', 'l’hébergement de myautosur.bj'],
                '/confidentialite' => ['Politique de confidentialité', 'exercer vos droits'],
            ],
            'en' => [
                '/' => ['Vehicle management in Benin', 'vehicle tax and inspection'],
                '/solutions' => ['Vehicle solutions for individuals and businesses', 'choose the option that fits'],
                '/solutions/fleet' => ['Vehicle fleet management in Benin', 'request a demo'],
                '/tarifs' => ['Plans and vehicle service fees', 'Starter, Professional and Business'],
                '/visite-technique' => ['Vehicle inspection assistance in Benin', 'without creating an account'],
                '/contact' => ['Contact and support', 'your account'],
                '/mentions-legales' => ['Legal notice', 'how the site is hosted'],
                '/confidentialite' => ['Privacy policy', 'exercise your rights'],
            ],
        ];

        foreach ($pages as $locale => $metadata) {
            $descriptions = [];

            foreach ($metadata as $path => [$title, $descriptionExcerpt]) {
                $markup = $this->withSession(['locale' => $locale])->get($path)->assertOk()->getContent();
                $head = Str::betweenFirst($markup, '<head>', '</head>');
                $page = "$locale $path";

                preg_match_all('~<title>(.*?)</title>~s', $head, $titles);
                $this->assertSame([e($title.' | AutoSûr')], $titles[1], $page);
                $this->assertSame(1, preg_match_all('~<meta name="description" content="([^"]+)">~', $head, $matches), $page);
                $this->assertStringContainsString(e($descriptionExcerpt), $matches[1][0], $page);
                $descriptions[] = $matches[1][0];
            }

            $this->assertSame($descriptions, array_unique($descriptions));
        }
    }

    public function test_public_navigation_identifies_the_current_page_and_has_an_accessible_mobile_menu(): void
    {
        foreach (['home', 'public.technical-visit', 'public.tarifs', 'public.contact'] as $route) {
            $markup = $this->get(route($route))->assertOk()->getContent();
            $header = Str::betweenFirst($markup, '<header ', '</header>');
            $footer = Str::between($markup, '<footer ', '</footer>');

            $this->assertMatchesRegularExpression('~href="'.preg_quote(route($route), '~').'"\s+aria-current="page"~', $header);
            $this->assertStringContainsString('aria-controls="public-navigation"', $header);
            $this->assertStringContainsString('aria-expanded="false"', $header);
            $this->assertStringContainsString('id="public-navigation"', $header);
            $this->assertStringContainsString('href="mailto:contact@myautosur.bj"', $footer);
            $this->assertStringNotContainsString('href="#"', $footer);
        }
    }

    public function test_authenticated_visitors_can_open_their_own_portal_from_the_header_and_footer(): void
    {
        foreach (['client' => 'client.dashboard', 'admin' => 'admin.dashboard', 'partner' => 'partner.dashboard'] as $role => $route) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $markup = $this->get('/')->assertOk()->getContent();
            $portalLink = 'href="'.route($route).'"';

            $this->assertStringContainsString($portalLink, Str::betweenFirst($markup, '<header ', '</header>'));
            $this->assertStringContainsString($portalLink, Str::between($markup, '<footer ', '</footer>'));
        }
    }

    public function test_public_pages_have_a_single_back_to_top_widget_outside_the_footer(): void
    {
        $markup = $this->withSession(['locale' => 'fr'])->get('/tarifs')->assertOk()->getContent();

        $this->assertStringContainsString('id="page-top" tabindex="-1"', $markup);
        $this->assertStringContainsString('href="#page-top" class="site-back-to-top" aria-label="Retour en haut" hidden', $markup);
        $this->assertSame(1, substr_count($markup, 'href="#page-top"'));
        $this->assertStringNotContainsString('href="#page-top"', Str::between($markup, '<footer ', '</footer>'));
    }

    public function test_home_opening_has_one_primary_link_to_signup_or_the_dashboard(): void
    {
        $guest = $this->withSession(['locale' => 'fr'])->get('/')->assertOk()->getContent();
        $opening = Str::betweenFirst($guest, 'id="home"', '</section>');

        $this->assertStringContainsString('autosur-route-benin.webp', $opening);
        $this->assertSame(1, substr_count($opening, '<a '));
        $this->assertStringContainsString('href="'.route('client.register').'"', $opening);

        $client = $this->actingAs(User::factory()->create())->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.route('dashboard').'"', Str::betweenFirst($client, 'id="home"', '</section>'));
    }

    public function test_home_explains_the_three_steps_in_order_in_both_languages(): void
    {
        foreach ([
            'fr' => ['Comment ça marche ?', 'Créez votre compte', 'Ajoutez vos véhicules et vos pièces', 'Recevez vos rappels'],
            'en' => ['How does it work?', 'Create your account', 'Add your vehicles and documents', 'Receive your reminders'],
        ] as $locale => $headings) {
            $markup = $this->withSession(['locale' => $locale])->get('/')->assertOk()->getContent();
            $steps = Str::betweenFirst($markup, 'id="how-it-works"', '</section>');
            preg_match_all('~<h[23][^>]*>(.*?)</h[23]>~s', $steps, $matches);
            $actualHeadings = array_map('trim', $matches[1]);

            $this->assertStringContainsString('<ol', $steps);
            $this->assertSame($headings, $actualHeadings);
        }
    }

    public function test_home_lists_autosurs_benefits_in_both_languages(): void
    {
        foreach ([
            'fr' => ['Pourquoi AutoSûr ?', 'Vos pièces au même endroit', 'Des rappels avant les échéances', 'Une demande de renouvellement préremplie', 'Les échéances de chaque véhicule'],
            'en' => ['Why AutoSûr?', 'Your documents in one place', 'Reminders before deadlines', 'A prefilled renewal request', 'Deadlines for each vehicle'],
        ] as $locale => $headings) {
            $markup = $this->withSession(['locale' => $locale])->get('/')->assertOk()->getContent();
            $benefits = Str::betweenFirst($markup, 'id="why-autosur"', '</section>');
            preg_match_all('~<h[23][^>]*>(.*?)</h[23]>~s', $benefits, $matches);

            $this->assertSame($headings, array_map('trim', $matches[1]));
            $this->assertStringContainsString('#why-autosur', Str::betweenFirst($markup, '<footer ', '</footer>'));
        }
    }

    public function test_home_pathways_present_both_audiences_and_link_to_their_existing_destinations(): void
    {
        foreach ([
            'fr' => ['Choisissez votre parcours', 'Particuliers', 'Entreprises &amp; flottes'],
            'en' => ['Choose your path', 'Individuals', 'Businesses &amp; fleets'],
        ] as $locale => $headings) {
            $markup = $this->withSession(['locale' => $locale])->get('/')->assertOk()->getContent();
            $pathways = Str::betweenFirst($markup, 'id="pathways"', '</section>');
            preg_match_all('~<h[23][^>]*>(.*?)</h[23]>~s', $pathways, $matches);

            $this->assertSame($headings, array_map('trim', $matches[1]));
            $this->assertStringContainsString('href="'.route('client.register').'"', $pathways);
            $this->assertStringContainsString('href="'.route('public.solutions.particuliers').'"', $pathways);
            $this->assertStringContainsString('href="'.route('public.solutions.fleet').'"', $pathways);
        }

        $markup = $this->actingAs(User::factory()->create())->get('/')->assertOk()->getContent();
        $pathways = Str::betweenFirst($markup, 'id="pathways"', '</section>');

        $this->assertStringContainsString('href="'.route('dashboard').'"', $pathways);
        $this->assertStringNotContainsString('href="'.route('client.register').'"', $pathways);
    }

    public function test_home_explains_the_public_inspection_request_and_its_three_options(): void
    {
        foreach ([
            'fr' => ['Une visite technique à organiser ?', 'Je dépose le véhicule', 'Je demande la récupération', 'Je veux d’abord être rappelé'],
            'en' => ['Need to arrange a vehicle inspection?', 'I will drop off the vehicle', 'I want to request pickup', 'I want a callback first'],
        ] as $locale => $headings) {
            $markup = $this->withSession(['locale' => $locale])->get('/')->assertOk()->getContent();
            $help = Str::betweenFirst($markup, 'id="technical-help"', '</section>');
            preg_match_all('~<h[23][^>]*>(.*?)</h[23]>~s', $help, $matches);

            $this->assertSame($headings, array_map('trim', $matches[1]));
            $this->assertStringContainsString('href="'.route('public.technical-visit').'"', $help);
            $this->assertStringContainsString('href="'.route('public.contact').'"', $help);
        }
    }

    public function test_home_content_ends_after_the_technical_help_section(): void
    {
        $markup = $this->get('/')->assertOk()->getContent();
        $main = Str::betweenFirst($markup, '<main ', '</main>');
        $lastSection = Str::afterLast($main, '<section ');

        $this->assertStringContainsString('id="technical-help"', $lastSection);
        $this->assertStringNotContainsString('Prêt à arrêter les oublis', $main);
    }

    public function test_inspection_request_restores_pickup_and_points_to_the_address_error(): void
    {
        $url = route('public.technical-visit');

        $this->withSession(['locale' => 'fr'])->from($url)->post($url, [
            'full_name' => 'Amélie Exemple',
            'phone' => '+2290197000000',
            'immatriculation' => 'BZ 1234 RB',
            'type_vehicule' => 'auto',
            'requested_date' => now()->addDay()->toDateString(),
            'requested_time' => '10:30',
            'pickup_mode' => 'autosur_pickup',
        ])->assertRedirect($url)->assertSessionHasErrors('pickup_address');

        $markup = $this->get($url)->assertOk()->getContent();
        $this->assertStringContainsString('href="#demande-visite"', $markup);
        $this->assertMatchesRegularExpression('~<input\b[^>]*type="radio"[^>]*value="autosur_pickup"[^>]*\bchecked\b~', $markup);
        $this->assertMatchesRegularExpression('~<textarea\b[^>]*id="pickup_address"[^>]*aria-invalid="true"[^>]*aria-describedby="[^"]*pickup_address-error~', $markup);
        $this->assertStringContainsString('id="pickup_address-error"', $markup);
    }

    public function test_fleet_page_presents_the_business_features_and_demo_in_both_languages(): void
    {
        foreach ([
            'fr' => ['Les échéances de votre flotte, en un coup d’œil.', 'Exemple avec données fictives'],
            'en' => ['Your fleet deadlines at a glance.', 'Example with sample data'],
        ] as $locale => [$heading, $example]) {
            $this->withSession(['locale' => $locale])->get('/solutions/fleet')->assertOk()
                ->assertSeeText($heading)
                ->assertSeeText($example)
                ->assertSee('id="fleet"', false)
                ->assertSee('id="documents"', false)
                ->assertSee('id="rappels"', false)
                ->assertSee('href="'.route('public.contact', ['subject' => 'demo']).'#formulaire-contact"', false)
                ->assertSee('href="'.route('public.tarifs').'"', false);
        }

        $this->get('/contact?subject=demo')->assertOk()->assertSee('id="formulaire-contact"', false)
            ->assertSee('value="demo" selected', false);
        $this->get('/solutions/particuliers')->assertRedirect(route('public.solutions').'#particuliers');
        $this->get('/solutions')->assertOk()->assertSee('id="particuliers"', false);
        $this->get('/solutions/gestion-de-flotte')->assertRedirect(route('public.solutions.fleet'));
    }

    public function test_pricing_page_links_to_its_comparison_and_catalog_in_both_languages(): void
    {
        foreach ([
            'fr' => ['Comparer les formules', 'Voir les frais par démarche'],
            'en' => ['Compare plans', 'See fees by service'],
        ] as $locale => $labels) {
            $markup = $this->withSession(['locale' => $locale])->get('/tarifs')->assertOk()->getContent();

            $this->assertStringContainsString('href="#comparatif-formules"', $markup);
            $this->assertStringContainsString('id="comparatif-formules"', $markup);
            $this->assertStringContainsString('href="#frais-de-service"', $markup);
            $this->assertStringContainsString('id="frais-de-service"', $markup);
            $this->assertStringContainsString('href="'.route('client.register', ['plan' => 'starter']).'"', $markup);
            $this->assertStringContainsString('href="'.route('client.register', ['plan' => 'pro']).'"', $markup);
            $this->assertStringContainsString('id="faq"', $markup);
            foreach ($labels as $label) {
                $this->assertStringContainsString($label, $markup);
            }
        }
    }

    public function test_contact_form_prefills_the_subject_and_keeps_it_after_validation(): void
    {
        $this->get('/tarifs')->assertOk()
            ->assertSee('href="'.route('public.contact', ['subject' => 'flotte']).'#formulaire-contact"', false)
            ->assertSee('href="'.route('public.contact', ['subject' => 'tarifs']).'#formulaire-contact"', false);

        $url = route('public.contact', ['subject' => 'tarifs']);
        $this->get($url)->assertOk()->assertSee('value="tarifs" selected', false);

        $this->from($url)->post(route('public.contact.submit'), [
            'name' => 'Amélie Exemple',
            'email' => 'email-invalide',
            'subject' => 'support',
            'message' => 'Un rappel ne s’affiche plus.',
        ])->assertRedirect($url)->assertSessionHasErrors('email');

        $response = $this->get($url)->assertOk()
            ->assertSee('value="support" selected', false)
            ->assertSee('Un rappel ne s’affiche plus.')
            ->assertSee('id="contact-email-error"', false)
            ->assertSee('aria-describedby="contact-email-error"', false);
        $response->assertDontSee('value="tarifs" selected', false);
    }

    public function test_fleet_example_can_be_filtered_and_leads_into_the_renewal_steps(): void
    {
        foreach ([
            'fr' => ['Toutes', 'À traiter', 'En règle'],
            'en' => ['All', 'Needs action', 'Up to date'],
        ] as $locale => $labels) {
            $markup = $this->withSession(['locale' => $locale])->get('/solutions/fleet')->assertOk()->getContent();
            $example = Str::betweenFirst($markup, 'id="fleet"', '</section>');
            $journey = Str::betweenFirst($markup, 'aria-labelledby="fleet-features-title"', '</section>');

            $this->assertStringContainsString('data-fleet-filters hidden', $example);
            $this->assertStringContainsString('id="fleet-deadline-rows"', $example);
            foreach (array_combine(['all', 'action', 'current'], $labels) as $filter => $label) {
                $this->assertStringContainsString('data-fleet-filter="'.$filter.'"', $example);
                $this->assertStringContainsString($label, $example);
            }
            $this->assertSame(3, substr_count($example, 'data-fleet-group="action"'));
            $this->assertSame(2, substr_count($example, 'data-fleet-group="current"'));

            $this->assertStringContainsString('<ol class="fleet-feature-list"', $journey);
            preg_match_all('~<li[^>]+id="([^"]+)"~', $journey, $steps);
            $this->assertSame(['documents', 'rappels', 'renouvellement'], $steps[1]);
        }
    }
}
