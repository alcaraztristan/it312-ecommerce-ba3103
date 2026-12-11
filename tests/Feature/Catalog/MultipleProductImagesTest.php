<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class MultipleProductImagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::where('email', 'admin@shop.test')->firstOrFail());
    }

    private function data(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Gallery test bag',
            'category_id' => Category::firstOrFail()->id,
            'price' => '350.00',
            'stock' => 10,
            'is_active' => 1,
        ], $overrides);
    }

    public function test_creation_saves_main_image_and_ordered_jpg_jpeg_png_gallery(): void
    {
        $this->post('/admin/products', $this->data([
            'image' => $this->image('main.png'),
            'gallery_images' => [$this->image('front.jpg'), $this->image('side.jpeg'), $this->image('back.png')],
        ]))->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();

        $product = Product::where('slug', 'gallery-test-bag')->firstOrFail();
        $this->assertCount(3, $product->images);
        $this->assertSame([0, 1, 2], $product->images->pluck('sort_order')->all());
        Storage::disk('public')->assertExists($product->image);
        foreach ($product->images as $image) {
            $this->assertSame($product->id, $image->product->id);
            $this->assertStringStartsWith('products/', $image->path);
            Storage::disk('public')->assertExists($image->path);
        }
        $this->assertCount(4, Storage::disk('public')->allFiles());
    }

    public function test_edit_appends_images_and_preserves_main_image_and_stock(): void
    {
        $product = Product::firstOrFail();
        $stock = $product->stock;
        $product->update(['image' => 'products/main.png']);
        Storage::disk('public')->put('products/main.png', 'main');
        Storage::disk('public')->put('products/existing.png', 'existing');
        $existing = $product->images()->create(['path' => 'products/existing.png', 'sort_order' => 4]);

        $this->put('/admin/products/'.$product->id, $this->data([
            'stock' => 999,
            'gallery_images' => [$this->image('new-front.png'), $this->image('new-back.jpg')],
        ]))->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame($stock, $product->stock);
        $this->assertSame('products/main.png', $product->image);
        $this->assertSame([4, 5, 6], $product->images->pluck('sort_order')->all());
        $this->assertSame($existing->id, $product->images->first()->id);
        foreach ($product->images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
        Storage::disk('public')->assertExists('products/main.png');
    }

    public function test_edit_without_gallery_upload_keeps_existing_gallery(): void
    {
        $product = Product::firstOrFail();
        $image = $product->images()->create(['path' => 'products/keep.png', 'sort_order' => 0]);
        Storage::disk('public')->put($image->path, 'existing');

        foreach ([[], ['gallery_images' => null], ['gallery_images' => []]] as $input) {
            $this->put('/admin/products/'.$product->id, $this->data($input))
                ->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
            $this->assertSame([$image->id], $product->images()->pluck('id')->all());
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_invalid_gallery_file_rejects_entire_request_without_saving_files(): void
    {
        $invalid = [
            $this->image()->size(2049),
            UploadedFile::fake()->createWithContent('fake.jpg', 'Not an image')->mimeType('text/plain'),
            UploadedFile::fake()->createWithContent('image.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')),
            $this->image('image.txt'),
            'products/untrusted.png',
        ];
        foreach ($invalid as $file) {
            $this->post('/admin/products', $this->data([
                'image' => $this->image('main.png'),
                'gallery_images' => [$this->image('valid.png'), $file],
            ]))->assertSessionHasErrors('gallery_images.1');
        }
        $this->post('/admin/products', $this->data(['gallery_images' => 'invalid']))
            ->assertSessionHasErrors('gallery_images');
        $this->assertDatabaseMissing('products', ['slug' => 'gallery-test-bag']);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_ten_images_and_exact_two_megabyte_limit_are_accepted(): void
    {
        $files = [];
        for ($index = 0; $index < 10; $index++) {
            $files[] = $this->image('gallery-'.$index.'.png')->size(2048);
        }
        $this->post('/admin/products', $this->data(['gallery_images' => $files]))
            ->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('product_images', 10);
        $this->assertCount(10, Storage::disk('public')->allFiles());
    }

    public function test_more_than_ten_images_are_rejected(): void
    {
        $files = [];
        for ($index = 0; $index < 11; $index++) {
            $files[] = $this->image('gallery-'.$index.'.png');
        }
        $this->post('/admin/products', $this->data(['gallery_images' => $files]))
            ->assertSessionHasErrors('gallery_images');
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_guest_sees_only_this_products_gallery_in_order_and_no_empty_gallery_heading(): void
    {
        $product = Product::firstOrFail();
        $other = Product::where('id', '!=', $product->id)->firstOrFail();
        $product->images()->create(['path' => 'products/later.png', 'sort_order' => 2]);
        $product->images()->create(['path' => 'products/first.png', 'sort_order' => 0]);
        $other->images()->create(['path' => 'products/other.png', 'sort_order' => 0]);
        auth()->logout();

        $this->get(route('catalog.show', $product))->assertOk()
            ->assertSee('More product images')
            ->assertSeeInOrder([asset('storage/products/first.png'), asset('storage/products/later.png')], false)
            ->assertSee('href="'.asset('storage/products/first.png').'"', false)
            ->assertDontSee('products/other.png', false);
        $empty = Product::whereNotIn('id', [$product->id, $other->id])->firstOrFail();
        $this->get(route('catalog.show', $empty))->assertOk()->assertDontSee('More product images');
        $product->update(['is_active' => false]);
        $this->get(route('catalog.show', $product))->assertNotFound();
    }

    public function test_forms_show_multiple_upload_input_existing_preview_and_item_errors(): void
    {
        $product = Product::firstOrFail();
        $image = $product->images()->create(['path' => 'products/preview.png', 'sort_order' => 0]);
        foreach (['/admin/products/create', '/admin/products/'.$product->id.'/edit'] as $url) {
            $this->get($url)->assertOk()->assertSee('name="gallery_images[]"', false)
                ->assertSee('type="file" multiple', false)->assertSee('enctype="multipart/form-data"', false);
        }
        $this->get('/admin/products/'.$product->id.'/edit')->assertOk()
            ->assertSee('src="'.$image->imageUrl().'"', false);
        $url = '/admin/products/'.$product->id.'/edit';
        $this->from($url)->put('/admin/products/'.$product->id, $this->data([
            'gallery_images' => [$this->image()->size(2049)],
        ]))->assertRedirect($url)->assertSessionHasErrors('gallery_images.0');
        $message = session('errors')->first('gallery_images.0');
        $this->view('catalog::admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'errors' => session('errors'),
        ])->assertSee($message)->assertSee('aria-invalid="true"', false);
    }

    public function test_gallery_database_failure_rolls_back_product_and_cleans_new_files(): void
    {
        $product = Product::firstOrFail();
        $originalName = $product->name;
        $product->update(['image' => 'products/old-main.png']);
        $product->images()->create(['path' => 'products/old-gallery.png', 'sort_order' => 0]);
        Storage::disk('public')->put('products/old-main.png', 'old main');
        Storage::disk('public')->put('products/old-gallery.png', 'old gallery');
        $this->withoutExceptionHandling();
        $event = 'eloquent.creating: '.ProductImage::class;
        $created = 0;
        Event::listen($event, function () use (&$created) {
            if (++$created === 2) {
                throw new RuntimeException('Simulated gallery save failure');
            }
        });
        try {
            $this->put('/admin/products/'.$product->id, $this->data([
                'image' => $this->image('main.png'),
                'gallery_images' => [$this->image('front.png'), $this->image('back.png')],
            ]));
            $this->fail('Expected the simulated gallery save failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated gallery save failure', $exception->getMessage());
        } finally {
            Event::forget($event);
        }
        $this->assertSame($originalName, $product->fresh()->name);
        $this->assertSame('products/old-main.png', $product->fresh()->image);
        $this->assertDatabaseCount('product_images', 1);
        $this->assertSame(['products/old-gallery.png', 'products/old-main.png'], Storage::disk('public')->allFiles());
    }

    public function test_customers_and_guests_cannot_upload_gallery_images(): void
    {
        $product = Product::firstOrFail();
        $this->actingAs(User::where('email', 'customer@shop.test')->firstOrFail());
        $this->post('/admin/products', $this->data(['gallery_images' => [$this->image()]]))->assertForbidden();
        $this->put('/admin/products/'.$product->id, $this->data(['gallery_images' => [$this->image()]]))->assertForbidden();
        auth()->logout();
        $this->post('/admin/products', $this->data(['gallery_images' => [$this->image()]]))
            ->assertRedirect(route('login'));
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    private function image(string $name = 'bag.png'): UploadedFile
    {
        // Tiny real images keep these tests independent of the GD extension.
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=';
        $jpeg = '/9j/4AAQSkZJRgABAQEAYABgAAD//gA+Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBkZWZhdWx0IHF1YWxpdHkK/9sAQwAIBgYHBgUIBwcHCQkICgwUDQwLCwwZEhMPFB0aHx4dGhwcICQuJyAiLCMcHCg3KSwwMTQ0NB8nOT04MjwuMzQy/9sAQwEJCQkMCwwYDQ0YMiEcITIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIy/8AAEQgAAgACAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A+f6KKKAP/9k=';

        return UploadedFile::fake()->createWithContent($name, base64_decode(
            str_ends_with($name, '.jpg') || str_ends_with($name, '.jpeg') ? $jpeg : $png
        ));
    }

}
