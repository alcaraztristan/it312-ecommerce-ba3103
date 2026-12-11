<?php

namespace App\Modules\Search\Http\Controllers;

use App\Contracts\SearchServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Search\Services\SearchService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request, SearchServiceInterface $search)
    {
        $query = trim((string) $request->query('q', ''));

        // TODO (Search team): validate and pass the filter inputs
        $filters = [];

        $products = $search->search($query, $filters);

        return view('search::index', compact('products', 'query'));
    }

    public function suggestions(Request $request, SearchService $search)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $query = trim($validated['q'] ?? '');

        return response()->json([
            'suggestions' => $search->suggestions($query),
        ]);
    }
}
