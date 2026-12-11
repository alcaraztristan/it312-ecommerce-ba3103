<?php

namespace Tests\Feature\Search;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Reviews\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingFilterTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private int $number = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Product::query()->delete();
        $this->category = Category::create(['name' => 'Rating bags', 'slug' => 'rating-bags']);
    }

    private function product(array $attributes = []): Product
    {
        return Product::create(array_replace([
            'category_id' => $this->category->id,
            'name' => 'Woven bag '.++$this->number,
            'slug' => 'rating-bag-'.$this->number,
            'description' => 'Handmade item',
            'price' => '250.00',
            'stock' => 10,
            'is_active' => true,
        ], $attributes));
    }

    private function review(Product $product, int $rating, bool $approved = true): void
    {
        Review::create([
            'product_id' => $product->id,
            'user_id' => User::factory()->create()->id,
            'rating' => $rating,
            'is_approved' => $approved,
        ]);
    }

    private function search(array $filters)
    {
        return $this->get('/search?'.http_build_query($filters))->assertOk();
    }

    public function test_threshold_uses_approved_average_and_excludes_unrated_and_inactive_products(): void
    {
        $included = $this->product();
        $this->review($included, 5);
        $this->review($included, 3);
        $this->review($included, 1, false);
        $below = $this->product();
        $this->review($below, 5);
        $this->review($below, 2);
        $hiddenOnly = $this->product();
        $this->review($hiddenOnly, 5, false);
        $inactive = $this->product(['is_active' => false]);
        $this->review($inactive, 5);
        $this->product();
        $before = Review::orderBy('id')->get()->toArray();

        // Query-string ratings are strings: this also guards SQLite numeric comparison.
        $response = $this->search(['min_rating' => '4']);
        $this->assertSame([$included->id], $response->viewData('products')->pluck('id')->all());
        $this->assertSame($before, Review::orderBy('id')->get()->toArray());
    }

    public function test_rating_rounding_matches_reviews_and_accepts_both_boundary_thresholds(): void
    {
        $rounded = $this->product();
        // 59 / 15 = 3.933..., rounded to 3.9, so this must not pass four stars.
        for ($index = 0; $index < 15; $index++) {
            $this->review($rounded, $index === 0 ? 3 : 4);
        }
        $perfect = $this->product();
        $this->review($perfect, 5);
        $lowest = $this->product();
        $this->review($lowest, 1);

        $this->assertSame([$perfect->id], $this->search(['min_rating' => '4'])->viewData('products')->pluck('id')->all());
        $this->assertSame([$perfect->id], $this->search(['min_rating' => '5'])->viewData('products')->pluck('id')->all());
        $this->assertSame(3, $this->search(['min_rating' => '1'])->viewData('products')->total());
    }

    public function test_missing_or_blank_rating_keeps_unrated_active_products(): void
    {
        $product = $this->product();
        foreach ([[], ['min_rating' => '']] as $filters) {
            $this->assertSame([$product->id], $this->search($filters)->viewData('products')->pluck('id')->all());
        }
    }

    public function test_rating_combines_with_keyword_category_prices_and_each_sort(): void
    {
        $low = $this->product(['price' => '200.00', 'created_at' => '2026-01-01']);
        $high = $this->product(['name' => 'Premium pouch', 'description' => 'Woven design', 'price' => '400.00', 'created_at' => '2026-02-01']);
        $other = Category::create(['name' => 'Rating other', 'slug' => 'rating-other']);
        foreach ([$low, $high] as $product) {
            $this->review($product, 4);
        }
        foreach ([
            ['category_id' => $other->id], ['price' => '199.99'], ['price' => '400.01'],
            ['name' => 'Unmatched item'], ['is_active' => false],
        ] as $attributes) {
            $this->review($this->product($attributes), 5);
        }
        $this->review($this->product(), 3);
        $filters = ['q' => 'woven', 'category_id' => $this->category->id, 'min_price' => '200', 'max_price' => '400', 'min_rating' => '4'];
        foreach (['price_asc' => [$low->id, $high->id], 'price_desc' => [$high->id, $low->id], 'newest' => [$high->id, $low->id]] as $sort => $expected) {
            $response = $this->search($filters + ['sort' => $sort]);
            $this->assertSame($expected, $response->viewData('products')->pluck('id')->all());
            $this->assertMatchesRegularExpression('/<option value="4"\s+selected[^>]*>/', $response->getContent());
        }
    }

    public function test_invalid_ratings_are_rejected_and_failed_search_retains_inputs(): void
    {
        foreach (['0', '6', '-1', '4.5', 'bad', ['4']] as $rating) {
            $this->getJson('/search?'.http_build_query(['min_rating' => $rating]))
                ->assertUnprocessable()->assertJsonValidationErrors('min_rating');
        }
        $input = ['q' => 'woven', 'min_rating' => '4', 'min_price' => '500', 'max_price' => '400', 'sort' => 'price_desc'];
        $response = $this->from('/search')->get('/search?'.http_build_query($input))
            ->assertRedirect('/search')->assertSessionHasErrors('max_price');
        foreach ($input as $key => $value) {
            $response->assertSessionHasInput($key, $value);
        }
        $view = $this->view('search::index', [
            'products' => Product::query()->paginate(12), 'query' => '',
            'categories' => Category::all(), 'filters' => [], 'errors' => session('errors'),
        ]);
        $this->assertMatchesRegularExpression('/<option value="4"\s+selected[^>]*>/', (string) $view);
    }

    public function test_pagination_preserves_rating_and_combined_filters_without_duplicates(): void
    {
        $expected = [];
        for ($index = 0; $index < 13; $index++) {
            $product = $this->product();
            $this->review($product, 4);
            $expected[] = $product->id;
        }
        rsort($expected);
        $filters = ['q' => 'woven', 'category_id' => (string) $this->category->id, 'min_price' => '200', 'max_price' => '400', 'sort' => 'price_asc', 'min_rating' => '4'];
        $first = $this->search($filters)->viewData('products');
        $this->assertSame(13, $first->total());
        $this->assertCount(12, $first);
        parse_str(parse_url($first->nextPageUrl(), PHP_URL_QUERY), $next);
        foreach ($filters as $key => $value) {
            $this->assertSame($value, $next[$key]);
        }
        $second = $this->get($first->nextPageUrl())->assertOk()->viewData('products');
        $this->assertCount(1, $second);
        $this->assertSame($expected, array_merge($first->pluck('id')->all(), $second->pluck('id')->all()));
    }

    public function test_no_matching_reviews_returns_zero_and_array_old_input_renders_safely(): void
    {
        $this->review($this->product(), 3);
        $this->search(['min_rating' => '5'])->assertSee('0 result(s)')
            ->assertViewHas('products', fn ($products) => $products->total() === 0);
        $this->withSession(['_old_input' => ['min_rating' => ['bad']]])
            ->get('/search')->assertOk()->assertSee('name="min_rating"', false);
    }
}