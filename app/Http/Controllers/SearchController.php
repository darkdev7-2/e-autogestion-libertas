<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchRequest;
use App\Models\User;
use App\Services\SearchService;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(private readonly SearchService $searchService) {}

    public function index(SearchRequest $request): View
    {
        $this->authorize('viewSearch', User::class);

        $query = $request->validated('q');
        $results = $this->searchService->search($request->user(), $query);

        return view('search.results', [
            'vehicles' => $results['vehicles'],
            'documents' => $results['documents'],
            'clients' => $results['clients'],
            'query' => $query,
        ]);
    }
}
