<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitContactRequest;
use App\Http\Requests\StorePublicServiceRequestRequest;
use App\Models\ServiceFee;
use App\Services\PlanServicePricing;
use App\Services\PublicService;
use App\Services\PublicServiceRequestService;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function __construct(
        private readonly PublicService $publicService,
        private readonly PublicServiceRequestService $publicServiceRequestService,
        private readonly PlanServicePricing $planPricing,
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function home(): View
    {
        return view('welcome');
    }

    public function solutions(): View
    {
        return view('public.solutions', ['subscriptionSalesEnabled' => $this->subscriptions->salesEnabled()]);
    }

    public function solutionFleet(): View
    {
        return view('public.fleet', ['subscriptionSalesEnabled' => $this->subscriptions->salesEnabled()]);
    }

    public function legacySolutionFleet(): RedirectResponse
    {
        return redirect()->to(route('public.solutions.fleet'), 301);
    }

    public function solutionParticuliers(): RedirectResponse
    {
        return $this->redirectToSection(route('public.solutions') . '#particuliers');
    }

    public function solutionDocuments(): RedirectResponse
    {
        return $this->redirectToSection(route('public.solutions') . '#documents');
    }

    public function solutionRappels(): RedirectResponse
    {
        return $this->redirectToSection(route('public.solutions') . '#rappels');
    }

    public function tarifs(): View
    {
        $serviceFees = ServiceFee::published()->get();
        if (! $this->subscriptions->salesEnabled()) {
            return view('public.tarifs-prestations', ['serviceFees' => $serviceFees]);
        }

        return view('public.tarifs', [
            'serviceFees' => $serviceFees,
            'planServiceOffers' => $this->planPricing->publicOffers(),
            'starterVehicleCount' => config('libertas.starter_included_vehicles'),
            'proVehicleCount' => config('libertas.pro_included_vehicles'),
        ]);
    }

    public function about(): RedirectResponse
    {
        return $this->redirectToSection(route('home') . '#why-autosur');
    }

    public function help(): RedirectResponse
    {
        return $this->redirectToSection(route('public.contact') . '#faq');
    }

    public function legal(): View
    {
        return view('public.legal');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function contact(): View
    {
        return view('public.contact', ['subjects' => SubmitContactRequest::SUBJECTS]);
    }

    public function technicalVisit(): View
    {
        return view('public.technical-visit');
    }

    public function submitContact(SubmitContactRequest $request): RedirectResponse
    {
        $successMessage = __('Merci pour votre message.');

        if ($this->publicService->isSpamContactSubmission($request->validated('website_url'))) {
            return back()->with('success', $successMessage);
        }

        $subject = $request->validated('subject');
        $sent = $this->publicService->handleContactSubmission(
            $request->safe()->only(['name', 'email', 'message']),
            __(SubmitContactRequest::SUBJECTS[$subject] ?? 'Message du formulaire de contact'),
        );

        if (! $sent) {
            return back()
                ->withInput($request->safe()->only(['name', 'email', 'subject', 'message']))
                ->with('contact_delivery_failed', true);
        }

        return back()->with('success', $successMessage);
    }

    public function submitTechnicalVisit(StorePublicServiceRequestRequest $request): RedirectResponse
    {
        $successMessage = __('Your request has been received. Autosûr will contact you to confirm the preferred time slot and pickup arrangement.');

        if ($this->publicService->isSpamContactSubmission($request->validated('website_url'))) {
            return back()->with('success', $successMessage);
        }

        $this->publicServiceRequestService->create($request->validated());

        return back()->with('success', $successMessage);
    }

    private function redirectToSection(string $url): RedirectResponse
    {
        return redirect()->to($url, 301);
    }
}
