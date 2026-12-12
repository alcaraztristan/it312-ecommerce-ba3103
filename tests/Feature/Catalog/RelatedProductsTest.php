<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatedProductsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_guest_sees_other_products_from_the_same_category_with_working_links(): void
    {
        $product = Product::where('slug', 'abaca-placemat-set')->firstOrFail();
        $response = $this->get('/products/'.$product->slug)->assertOk()->assertSee('Related products');
        $related = $response->viewData('relatedProducts');
        $this->assertEqualsCanonicalizing(
            ['banig-table-runner', 'rattan-fruit-basket'], $related->pluck('slug')->all()
        );
        $this->assertFalse($related->contains('id', $product->id));
        foreach ($related as $item) {
            $response->assertSee('href="'.route('catalog.show', $item).'"', false)
                ->assertSee($item->name);
            $this->get(route('catalog.show', $item))->assertOk();
        }
        $response->assertDontSee('Kapeng Barako 250g');
    }

    public function test_inactive_products_are_excluded_from_related_products(): void
    {
        $product = Product::where('slug', 'abaca-placemat-set')->firstOrFail();
        $hidden = Product::where('slug', 'rattan-fruit-basket')->firstOrFail();
        $hidden->update(['is_active' => false]);

        $this->get('/products/'.$product->slug)->assertOk()
            ->assertDontSee($hidden->name)
            ->assertSee('Banig Table Runner')
            ->assertViewHas('relatedProducts', fn ($items) => $items->count() === 1
                && !$items->contains('id', $hidden->id));
    }

    public function test_related_products_are_limited_to_four_newest_matches(): void
    {
        $category = Category::create(['name' => 'Accessories', 'slug' => 'accessories']);
        $current = $category->products()->create([
            'name' => 'Current bag', 'slug' => 'current-bag', 'price' => 100, 'is_active' => true,
        ]);
        $ids = [];
        for ($number = 1; $number <= 6; $number++) {
            $item = $category->products()->create([
                'name' => 'Related bag '.$number, 'slug' => 'related-bag-'.$number,
                'price' => 100 + $number, 'is_active' => true,
            ]);
            $item->forceFill(['created_at' => now()->subMinutes($number)])->save();
            $ids[] = $item->id;
        }

        $response = $this->get('/products/'.$current->slug)->assertOk();
        $this->assertSame(array_slice($ids, 0, 4), $response->viewData('relatedProducts')->pluck('id')->all());
        $response->assertDontSee('Related bag 5')->assertDontSee('Related bag 6');
    }

    public function test_section_is_hidden_when_no_other_active_products_match(): void
    {
        $product = Product::where('slug', 'abaca-placemat-set')->firstOrFail();
        Product::where('category_id', $product->category_id)->where('id', '!=', $product->id)
            ->update(['is_active' => false]);

        $this->get('/products/'.$product->slug)->assertOk()
            ->assertViewHas('relatedProducts', fn ($items) => $items->isEmpty())
            ->assertDontSee('Related products');
    }

    public function test_inactive_current_product_still_returns_404(): void
    {
        $product = Product::firstOrFail();
        $product->update(['is_active' => false]);
        $this->get('/products/'.$product->slug)->assertNotFound();
    }
}
