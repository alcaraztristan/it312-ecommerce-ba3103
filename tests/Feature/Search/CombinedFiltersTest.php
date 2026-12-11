<?php

namespace Tests\Feature\Search;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CombinedFiltersTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Category $otherCategory;
    private int $productNumber = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Product::query()->delete();
        $this->category = Category::create(['name' => 'Combined bags', 'slug' => 'combined-bags']);
        $this->otherCategory = Category::create(['name' => 'Other items', 'slug' => 'combined-other']);
    }

    private function product(string $name, string $price, array $overrides = []): Product
    {
        return Product::create(array_replace([
            'category_id' => $this->category->id,
            'name' => $name,
            'slug' => 'combined-test-'.++$this->productNumber,
            'description' => 'Handmade item',
            'price' => $price,
            'stock' => 10,
            'is_active' => true,
        ], $overrides));
    }

    private function filters(array $overrides = []): array
    {
        return array_replace([
            'q' => 'woven',
            'category_id' => (string) $this->category->id,
            'min_price' => '200',
            'max_price' => '400',
            'sort' => 'price_asc',
        ], $overrides);
    }

    private function url(array $filters): string
    {
        return '/search?'.http_build_query($filters);
    }

    public function test_all_filters_apply_to_name_and_description_matches_with_each_sort(): void
    {
        $low = $this->product('Woven budget bag', '200.00', ['created_at' => '2026-01-01 00:00:00']);
        $high = $this->product('Premium pouch', '400.00', [
            'description' => 'Woven design', 'created_at' => '2026-02-01 00:00:00',
        ]);
        $this->product('Woven wrong category', '250.00', ['category_id' => $this->otherCategory->id]);
        $this->product('Woven below range', '199.99');
        $this->product('Woven above range', '400.01');
        $this->product('Woven inactive', '250.00', ['is_active' => false]);
        $this->product('Not matching', '250.00');

        foreach ([
            'price_asc' => [$low->id, $high->id],
            'price_desc' => [$high->id, $low->id],
            'newest' => [$high->id, $low->id],
        ] as $sort => $expected) {
            $response = $this->get($this->url($this->filters(['sort' => $sort])))->assertOk();
            $this->assertSame($expected, $response->viewData('products')->pluck('id')->all());
            $this->assertSame(2, $response->viewData('products')->total());
        }
    }

    public function test_successful_search_keeps_keyword_category_prices_and_sort_selected(): void
    {
        $response = $this->get($this->url($this->filters([
            'q' => '  woven  ', 'min_price' => '200.25', 'max_price' => '400.50', 'sort' => 'price_desc',
        ])))->assertOk()->assertViewHas('query', 'woven')
            ->assertSee('value="woven"', false)
            ->assertSee('value="200.25"', false)->assertSee('value="400.50"', false);
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<option value="'.$this->category->id.'"\s+selected[^>]*>/', $html);
        $this->assertMatchesRegularExpression('/<option value="price_desc"\s+selected[^>]*>/', $html);
    }

    public function test_invalid_range_retains_all_inputs_and_renders_field_error(): void
    {
        $input = $this->filters(['min_price' => '500', 'max_price' => '400', 'sort' => 'price_desc']);
        $response = $this->from('/search')->get($this->url($input))
            ->assertRedirect('/search')->assertSessionHasErrors('max_price');
        foreach ($input as $field => $value) {
            $response->assertSessionHasInput($field, $value);
        }

        $errors = session('errors');
        $this->view('search::index', [
            'products' => Product::query()->paginate(12),
            'query' => '',
            'categories' => Category::orderBy('name')->get(),
            'filters' => [],
            'errors' => $errors,
        ])->assertSee($errors->first('max_price'))
            ->assertSee('value="woven"', false)->assertSee('value="500"', false)
            ->assertSee('value="400"', false)->assertSee('aria-invalid="true"', false);
    }

    public function test_invalid_category_sort_keyword_and_price_are_validated_together(): void
    {
        $this->getJson($this->url($this->filters([
            'q' => ['woven'], 'category_id' => '999999',
            'sort' => 'unsafe-sort', 'min_price' => '-1', 'max_price' => 'abc',
        ])))->assertUnprocessable()
            ->assertJsonValidationErrors(['q', 'category_id', 'sort', 'min_price', 'max_price']);

        $this->getJson($this->url($this->filters([
            'category_id' => ['1'], 'sort' => ['newest'],
            'min_price' => ['200'], 'max_price' => ['400'],
        ])))->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'sort', 'min_price', 'max_price']);
    }

    public function test_pagination_keeps_all_filters_and_has_no_duplicate_results_on_equal_prices(): void
    {
        $expected = [];
        for ($index = 0; $index < 13; $index++) {
            $expected[] = $this->product('Woven page bag '.$index, '250.00')->id;
        }
        $this->product('Woven excluded bag', '250.00', ['category_id' => $this->otherCategory->id]);
        rsort($expected);
        $filters = $this->filters();
        $first = $this->get($this->url($filters))->assertOk()->viewData('products');
        $this->assertSame(13, $first->total());
        $this->assertCount(12, $first);
        parse_str(parse_url($first->nextPageUrl(), PHP_URL_QUERY), $next);
        foreach ($filters as $field => $value) {
            $this->assertSame($value, $next[$field]);
        }
        $this->assertSame('2', $next['page']);
        $response = $this->get($first->nextPageUrl())->assertOk();
        $second = $response->viewData('products');
        $this->assertCount(1, $second);
        $this->assertSame($expected, array_merge($first->pluck('id')->all(), $second->pluck('id')->all()));
        $this->assertMatchesRegularExpression('/<option value="price_asc"\s+selected[^>]*>/', $response->getContent());
        $response->assertSee('value="200"', false)->assertSee('value="400"', false);
    }

    public function test_blank_category_and_sort_allow_all_categories_with_default_newest(): void
    {
        $old = $this->product('Woven older bag', '250.00', ['created_at' => '2026-01-01 00:00:00']);
        $new = $this->product('Woven newer bag', '300.00', [
            'category_id' => $this->otherCategory->id, 'created_at' => '2026-02-01 00:00:00',
        ]);
        $response = $this->get($this->url($this->filters(['category_id' => '', 'sort' => ''])))->assertOk();
        $this->assertSame([$new->id, $old->id], $response->viewData('products')->pluck('id')->all());
        $this->assertMatchesRegularExpression('/<option value="newest"\s+selected[^>]*>/', $response->getContent());
    }

    public function test_combined_filters_with_no_match_return_zero_results(): void
    {
        $this->product('Woven other category', '250.00', ['category_id' => $this->otherCategory->id]);
        $this->product('Woven hidden bag', '250.00', ['is_active' => false]);
        $this->get($this->url($this->filters()))->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 0)
            ->assertSee('0 result(s)')->assertDontSee('Woven other category')->assertDontSee('Woven hidden bag');
    }

    public function test_array_old_inputs_do_not_break_form_rendering(): void
    {
        $this->withSession(['_old_input' => [
            'q' => ['bad'], 'category_id' => ['bad'], 'sort' => ['bad'],
            'min_price' => ['bad'], 'max_price' => ['bad'],
        ]])->get('/search')->assertOk()
            ->assertSee('name="category_id"', false)
            ->assertSee('name="sort"', false)
            ->assertSee('name="min_price"', false)
            ->assertSee('name="max_price"', false);
    }
}
