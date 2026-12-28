<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\DocumentRenewalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RenewalRequestController extends Controller
{
    public function __construct(private readonly DocumentRenewalService $renewals) {}

    public function create(Request $request, Document $document): View|RedirectResponse
    {
        $client = $request->user();
        $document = $this->renewals->resolveDocument($client, $document);
        $existing = $this->renewals->findRequest($client, $document);

        if ($existing) {
            return redirect()->route('client.requests.show', $existing);
        }

        return view('client.requests.renewal', compact('document'));
    }

    public function store(Request $request, Document $document): RedirectResponse
    {
        $validated = $request->validate([
            'expiry_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $renewal = $this->renewals->create(
            $request->user(), $document, $validated['expiry_date'], $validated['description'],
        );

        return redirect()->route('client.requests.show', $renewal);
    }
}
