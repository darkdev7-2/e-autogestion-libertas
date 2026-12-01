<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitContactRequest;
use App\Http\Requests\StorePublicServiceRequestRequest;
use App\Services\PublicService;
use App\Services\PublicServiceRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function __construct(
        private readonly PublicService $publicService,
        private readonly PublicServiceRequestService $publicServiceRequestService
    ) {}

    public function home(): View
    {
        return view('welcome');
    }

    public function solutions(): View
    {
        return view('public.solutions', ['focus' => null]);
    }

    public function solutionFleet(): View
    {
        return view('public.solutions', ['focus' => 'fleet']);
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
        return view('public.tarifs');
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
        return view('public.contact');
    }

    public function technicalVisit(): View
    {
        return view('public.technical-visit');
    }

    public function submitContact(SubmitContactRequest $request): RedirectResponse
    {
        $successMessage = __('Your message has been received. Our team will reply within 24 business hours.');

        if ($this->publicService->isSpamContactSubmission($request->validated('website_url'))) {
            return back()->with('success', $successMessage);
        }

        $this->publicService->handleContactSubmission([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'message' => $request->validated('message'),
        ]);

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
