<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommercialClientRequest;
use App\Models\CommercialClientSubmission;
use App\Models\User;
use App\Services\CommercialClientSubmissionService;
use App\Services\CommercialPerformanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommercialClientController extends Controller
{
    public function create(): View
    {
        return view('commercial.create-client');
    }

    public function store(StoreCommercialClientRequest $request, CommercialClientSubmissionService $submissions): RedirectResponse
    {
        $submission = $submissions->submit($request->user(), $request->validated());

        return redirect()->route('commercial.submissions.show', $submission)
            ->with('success', __('commercial.submission_sent'));
    }

    public function show(Request $request, User $client, CommercialPerformanceService $performance): View
    {
        $attribution = $performance->clients([], $request->user())
            ->where('commercial_attributions.client_id', $client->id)
            ->firstOrFail();

        $submission = CommercialClientSubmission::query()->where('commercial_id', $request->user()->id)
            ->where('client_id', $client->id)->whereNotNull('approved_at')->first();

        return view('commercial.show-client', ['client' => $client->load('client'), 'attribution' => $attribution, 'submission' => $submission]);
    }
}
