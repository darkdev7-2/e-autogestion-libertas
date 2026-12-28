<?php

namespace App\Http\Controllers;

use App\Models\CommercialAttribution;
use App\Models\CommercialClientSubmission;
use App\Services\CommercialClientSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommercialClientSubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $review = $request->routeIs('admin.*');
        $status = $request->validate(['status' => ['nullable', Rule::in(['pending', 'approved', 'all'])]])['status']
            ?? ($review ? 'pending' : 'all');

        $query = CommercialClientSubmission::query();
        if ($review) {
            $query->with('commercial');
        } else {
            $query->where('commercial_id', $request->user()->id);
        }

        match ($status) {
            'pending' => $query->whereNull('approved_at'),
            'approved' => $query->whereNotNull('approved_at'),
            default => null,
        };

        return view('commercial.submissions.index', [
            'review' => $review, 'status' => $status,
            'submissions' => $query->latest()->orderByDesc('id')->paginate(config('libertas.admin_list_per_page'))->withQueryString(),
        ]);
    }

    public function show(Request $request, CommercialClientSubmission $submission): View
    {
        $review = $request->routeIs('admin.*');
        abort_unless($review || $submission->commercial_id == $request->user()->id, 404);

        $submission->load($review ? ['commercial', 'reviewer', 'client', 'vehicle'] : 'client');
        $canViewClient = ! $review && $submission->client?->hasAppRole('client')
            && CommercialAttribution::query()->where('client_id', $submission->client_id)
                ->where('commercial_id', $request->user()->id)->exists();

        return view('commercial.submissions.show', compact('review', 'submission', 'canViewClient'));
    }

    public function approve(Request $request, CommercialClientSubmission $submission, CommercialClientSubmissionService $submissions): RedirectResponse
    {
        $redirect = redirect()->route('admin.commercials.submissions.show', $submission);
        if ($submission->approved_at !== null) {
            return $redirect;
        }

        $email = $request->input('email', $submission->email);
        $request->merge(['email' => is_string($email) ? (Str::lower(trim($email)) ?: null) : $email]);
        $email = $request->validate(['email' => ['nullable', 'string', 'email', 'max:255']])['email'] ?? null;

        return match ($submissions->approve($submission, $request->user(), $email)) {
            true => $redirect->with('success', __($email === null ? 'commercial.phone_created' : 'commercial.approval_success')),
            false => $redirect->with('warning', __('commercial.approval_without_invitation')),
            null => $redirect,
        };
    }
}
