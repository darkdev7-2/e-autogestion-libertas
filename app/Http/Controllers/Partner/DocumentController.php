<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function __construct(private readonly DocumentService $documentService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewPartnerDashboard', User::class);
        $this->authorize('viewAny', Document::class);

        return view('partner.documents.index', [
            'documents' => $this->documentService->paginateForPartner($request->user()),
        ]);
    }
}
