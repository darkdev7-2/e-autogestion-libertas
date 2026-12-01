<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Document;
// Using Document as the source of truth for deadlines as Echeance model seems empty/unused in context of logic provided.
// If Echeance model is desired, we can map to it, but typically Document dates drive this.

class DeadlineController extends BaseController
{
    /**
     * Display a listing of deadlines (Documents with expiry).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Query Documents with expiry dates
        $query = Document::whereNotNull('expiry_date');

        if (!$user->isBackofficeUser()) {
            if ($user->hasAppRole('partner')) {
                $query->whereHas('vehicle.partners', function ($partnerQuery) use ($user): void {
                    $partnerQuery->where('users.id', $user->id);
                });
            } else {
                $query->where('user_id', $user->id);
            }
        }

        // Filters
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        if ($request->has('statut')) {
            if ($request->statut === 'expired') {
                $query->where('expiry_date', '<', now());
            } elseif ($request->statut === 'soon') {
                $query->where('expiry_date', '>=', now())
                    ->where('expiry_date', '<=', now()->addDays(30));
            }
        }

        $deadlines = $query->with('vehicle:id,immatriculation')
            ->orderBy('expiry_date', 'asc')
            ->paginate(20);

        return $this->sendResponse($deadlines, 'Deadlines retrieved successfully.');
    }
}
