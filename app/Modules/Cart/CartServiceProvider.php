<?php

namespace App\Modules\Cart;

use App\Contracts\CartServiceInterface;
use App\Modules\Cart\Services\CartService;
use App\Providers\ModuleServiceProvider;
use App\Modules\Cart\Models\WishlistItem;
use Illuminate\Support\Facades\View;

/** Cart team - Cart & Wishlist */
class CartServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Cart';

    protected string $viewNamespace = 'cart';

    public $singletons = [
        CartServiceInterface::class => CartService::class,
    ];
    public function boot(): void
{
    parent::boot();

    View::composer('cart::partials.wishlist-button', function ($view) {
        $product = $view->getData()['product'];

        $isWishlisted = auth()->check()
            && WishlistItem::where('user_id', auth()->id())
                ->where('product_id', $product->id)
                ->exists();

        $view->with('isWishlisted', $isWishlisted);
    });
}
}
