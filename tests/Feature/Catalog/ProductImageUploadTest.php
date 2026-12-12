<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ProductImageUploadTest extends TestCase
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
            'name' => 'Image test bag', 'category_id' => Category::firstOrFail()->id,
            'price' => '350.00', 'stock' => 10, 'is_active' => 1,
        ], $overrides);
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

    public function test_admin_can_create_products_with_jpg_jpeg_and_png_images(): void
    {
        foreach (['jpg', 'jpeg', 'png'] as $extension) {
            $this->post('/admin/products', $this->data([
                'name' => 'Uploaded '.$extension, 'image' => $this->image('bag.'.$extension),
            ]))->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
            $product = Product::where('name', 'Uploaded '.$extension)->firstOrFail();
            $this->assertStringStartsWith('products/', $product->image);
            Storage::disk('public')->assertExists($product->image);
            $this->get(route('catalog.show', $product))->assertOk()
                ->assertSee('src="'.$product->imageUrl().'"', false);
        }
    }

    public function test_exact_two_megabyte_limit_is_accepted(): void
    {
        $this->post('/admin/products', $this->data(['image' => $this->image()->size(2048)]))
            ->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
        $product = Product::where('slug', 'image-test-bag')->firstOrFail();
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_oversized_non_image_and_disallowed_files_are_rejected(): void
    {
        $invalid = [
            $this->image()->size(2049),
            UploadedFile::fake()->createWithContent('fake.jpg', 'This is not an image.')->mimeType('text/plain'),
            UploadedFile::fake()->createWithContent('bag.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')),
            UploadedFile::fake()->createWithContent('bag.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            $this->image('bag.txt'),
            'products/untrusted.jpg',
        ];
        foreach ($invalid as $index => $image) {
            $response = $this->post('/admin/products', $this->data(['image' => $image]));
            $this->assertTrue(session()->has('errors'), 'Expected an image validation error for invalid upload case '.$index);
            $response->assertSessionHasErrors('image');
        }
        $this->assertDatabaseCount('products', 12);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_replacement_saves_new_file_deletes_old_upload_and_preserves_stock(): void
    {
        $product = Product::firstOrFail();
        $stock = $product->stock;
        Storage::disk('public')->put('products/old.png', 'old image');
        $product->update(['image' => 'products/old.png']);
        $this->put('/admin/products/'.$product->id, $this->data(['image' => $this->image(), 'stock' => 999]))
            ->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
        $product->refresh();
        Storage::disk('public')->assertExists($product->image);
        Storage::disk('public')->assertMissing('products/old.png');
        $this->assertSame($stock, $product->stock);
    }

    public function test_update_without_upload_keeps_existing_image(): void
    {
        $product = Product::firstOrFail();
        Storage::disk('public')->put('products/keep.png', 'existing image');
        $product->update(['image' => 'products/keep.png']);
        $this->put('/admin/products/'.$product->id, $this->data(['image' => null]))
            ->assertRedirect(route('admin.products.index'));
        $this->assertSame('products/keep.png', $product->fresh()->image);
        Storage::disk('public')->assertExists('products/keep.png');
    }

    public function test_invalid_replacement_or_product_data_preserves_existing_file(): void
    {
        $product = Product::firstOrFail();
        Storage::disk('public')->put('products/keep.png', 'existing image');
        $product->update(['image' => 'products/keep.png']);
        $this->put('/admin/products/'.$product->id, $this->data(['image' => $this->image()->size(2049)]))
            ->assertSessionHasErrors('image');
        $this->put('/admin/products/'.$product->id, $this->data(['price' => 0, 'image' => $this->image()]))
            ->assertSessionHasErrors('price');
        $this->assertSame('products/keep.png', $product->fresh()->image);
        $this->assertSame(['products/keep.png'], Storage::disk('public')->allFiles());
    }

    public function test_database_failure_does_not_leave_a_new_uploaded_file(): void
    {
        $this->withoutExceptionHandling();
        $event = 'eloquent.saving: '.Product::class;
        Event::listen($event, fn () => throw new RuntimeException('Simulated save failure'));
        try {
            $this->post('/admin/products', $this->data(['image' => $this->image()]));
            $this->fail('Expected the simulated database save failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated save failure', $exception->getMessage());
        } finally {
            Event::forget($event);
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertDatabaseCount('products', 12);
    }

    public function test_customer_cannot_upload_or_replace_an_image(): void
    {
        $this->actingAs(User::where('email', 'customer@shop.test')->firstOrFail());
        $product = Product::firstOrFail();
        $this->post('/admin/products', $this->data(['image' => $this->image()]))->assertForbidden();
        $this->put('/admin/products/'.$product->id, $this->data(['image' => $this->image()]))->assertForbidden();
        $this->assertNull($product->fresh()->image);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_image_urls_support_storage_external_urls_and_placeholders(): void
    {
        $product = Product::firstOrFail();
        $product->image = 'products/bag.png';
        $this->assertSame(asset('storage/products/bag.png'), $product->imageUrl());
        foreach (['https://example.com/bag.png', 'http://example.com/bag.jpg'] as $url) {
            $product->image = $url;
            $this->assertSame($url, $product->imageUrl());
        }
        $product->image = null;
        $this->assertStringStartsWith('https://placehold.co/', $product->imageUrl());
    }

    public function test_product_forms_support_file_uploads_and_existing_preview(): void
    {
        $product = Product::firstOrFail();
        $product->update(['image' => 'products/preview.png']);
        foreach (['/admin/products/create', '/admin/products/'.$product->id.'/edit'] as $url) {
            $this->get($url)->assertOk()->assertSee('enctype="multipart/form-data"', false)
                ->assertSee('name="image"', false);
        }
        $this->get('/admin/products/'.$product->id.'/edit')->assertOk()
            ->assertSee('src="'.$product->imageUrl().'"', false);
    }
}
