<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(): View
    {
        return view('inventory::index', ['products' => Product::orderBy('name')->get()]);
    }

    public function history(Product $product): View
    {
        $movements = StockMovement::where('product_id', $product->id)
            ->with(['user', 'order'])
            ->latest('created_at')
            ->latest('id')
            ->paginate(25);

        return view('inventory::history', compact('product', 'movements'));
    }

    public function restock(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:1000000']]);

        DB::transaction(function () use ($request, $product, $validated) {
            $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);
            $lockedProduct->increment('stock', $validated['quantity']);
            StockMovement::create([
                'product_id' => $lockedProduct->id,
                'user_id' => $request->user()->id,
                'change' => $validated['quantity'],
                'reason' => 'restock',
            ]);
        });

        return redirect()->route('admin.inventory.index')->with('success', "Restocked {$product->name}.");
    }
}
