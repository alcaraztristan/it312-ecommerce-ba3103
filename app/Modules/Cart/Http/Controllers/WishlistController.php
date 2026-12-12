<?php

namespace App\Modules\Cart\Http\Controllers;

use App\Contracts\CatalogServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Cart\Models\WishlistItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $items = WishlistItem::with('product')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('cart::wishlist', compact('items'));
    }

    public function toggle(
        Request $request,
        Product $product,
        CatalogServiceInterface $catalog
    ) {
        $userId = $request->user()->id;

        $item = WishlistItem::where('user_id', $userId)
            ->where('product_id', $product->id)
            ->first();

        if ($item) {
            $item->delete();

            return back()->with('success', 'Product removed from wishlist.');
        }

        abort_unless($catalog->getProduct($product->id) !== null, 404);

        WishlistItem::firstOrCreate([
            'user_id' => $userId,
            'product_id' => $product->id,
        ]);

        return back()->with('success', 'Product added to wishlist.');
    }
}