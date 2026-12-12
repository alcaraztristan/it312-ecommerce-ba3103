<?php

namespace App\Modules\Search\Services;

use App\Contracts\SearchServiceInterface;
use App\Modules\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SearchService implements SearchServiceInterface
{
    public function search(string $query, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $products = Product::active()->with('category');

        if ($query !== '') {
            $products->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            });
        }

        if (!empty($filters['category_id'])) {
            $products->where('category_id', $filters['category_id']);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $products->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $products->where('price', '<=', $filters['max_price']);
        }

        if (isset($filters['min_rating']) && $filters['min_rating'] !== '') {
            // Read-only aggregate: match Reviews' approved-only, one-decimal average.
            $minimumRating = $filters['min_rating'];
            $products->whereIn('products.id', function ($ratings) use ($minimumRating) {
                $ratings->select('product_id')
                    ->from('reviews')
                    ->where('is_approved', true)
                    ->groupBy('product_id')
                    ->havingRaw('ROUND(AVG(rating), 1) >= CAST(? AS DECIMAL(3, 1))', [$minimumRating]);
            });
        }

        switch ($filters['sort'] ?? 'newest') {
            case 'price_asc':
                $products->orderBy('price');
                break;
            case 'price_desc':
                $products->orderByDesc('price');
                break;
            default:
                $products->latest();
                break;
        }

        return $products->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    public function suggestions(string $query): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2 || mb_strlen($query) > 100) {
            return [];
        }

        // Treat SQL wildcard characters as literal search text.
        $pattern = '%'.mb_strtolower(str_replace(
            ['!', '%', '_'],
            ['!!', '!%', '!_'],
            $query
        )).'%';

        return Product::active()
            ->select('name')
            ->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
            ->distinct()
            ->orderBy('name')
            ->limit(8)
            ->pluck('name')
            ->all();
    }
}
