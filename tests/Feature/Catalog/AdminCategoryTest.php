<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function loginAsAdmin(): void
    {
        $this->actingAs(User::where('email', 'admin@shop.test')->firstOrFail());
    }

    public function test_guests_and_customers_cannot_access_any_category_management_route(): void
    {
        $category = Category::firstOrFail();
        $routes = [
            ['GET', '/admin/categories'],
            ['GET', '/admin/categories/create'],
            ['POST', '/admin/categories'],
            ['GET', '/admin/categories/'.$category->id.'/edit'],
            ['PUT', '/admin/categories/'.$category->id],
            ['DELETE', '/admin/categories/'.$category->id],
        ];

        foreach ($routes as [$method, $url]) {
            $this->call($method, $url)->assertRedirect(route('login'));
        }
        $this->actingAs(User::where('email', 'customer@shop.test')->firstOrFail());
        foreach ($routes as [$method, $url]) {
            $this->call($method, $url)->assertForbidden();
        }
        $this->assertDatabaseCount('categories', 4);
    }

    public function test_admin_can_open_list_create_and_edit_pages(): void
    {
        $this->loginAsAdmin();
        $category = Category::firstOrFail();
        $this->get('/admin/categories')->assertOk()->assertSee('Manage categories')
            ->assertSee('Delete unavailable: has products');
        $this->get('/admin/categories/create')->assertOk()->assertSee('Create category');
        $this->get('/admin/categories/'.$category->id.'/edit')->assertOk()
            ->assertSee('Save changes')->assertSee('value="'.$category->name.'"', false)
            ->assertViewHas('parents', fn ($parents) => !$parents->contains('id', $category->id));
    }

    public function test_admin_can_create_top_level_and_child_categories_with_unique_slugs(): void
    {
        $this->loginAsAdmin();
        $parent = Category::where('slug', 'apparel')->firstOrFail();
        foreach (['', $parent->id] as $parentId) {
            $this->post('/admin/categories', ['name' => 'Handmade Bags', 'parent_id' => $parentId])
                ->assertRedirect(route('admin.categories.index'))->assertSessionHas('success');
        }
        $this->assertDatabaseHas('categories', ['slug' => 'handmade-bags', 'parent_id' => null]);
        $this->assertDatabaseHas('categories', ['slug' => 'handmade-bags-2', 'parent_id' => $parent->id]);
    }

    public function test_admin_can_rename_reparent_and_remove_parent(): void
    {
        $this->loginAsAdmin();
        $category = Category::create(['name' => 'Accessories', 'slug' => 'accessories']);
        $parent = Category::where('slug', 'apparel')->firstOrFail();
        $this->put('/admin/categories/'.$category->id, ['name' => 'Handmade Bags', 'parent_id' => $parent->id])
            ->assertRedirect(route('admin.categories.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('categories', [
            'id' => $category->id, 'name' => 'Handmade Bags', 'slug' => 'handmade-bags', 'parent_id' => $parent->id,
        ]);
        $this->put('/admin/categories/'.$category->id, ['name' => 'Handmade Bags', 'parent_id' => ''])
            ->assertRedirect(route('admin.categories.index'));
        $this->assertNull($category->fresh()->parent_id);
        $this->assertSame('handmade-bags', $category->fresh()->slug);
    }

    public function test_create_and_update_reject_invalid_names_and_parents(): void
    {
        $this->loginAsAdmin();
        $category = Category::firstOrFail();
        $invalidInputs = [
            [['name' => ''], 'name'],
            [['name' => str_repeat('a', 201)], 'name'],
            [['name' => ['invalid']], 'name'],
            [['name' => 'Valid name', 'parent_id' => 999999], 'parent_id'],
            [['name' => 'Valid name', 'parent_id' => ['invalid']], 'parent_id'],
        ];
        foreach ($invalidInputs as [$data, $field]) {
            $this->post('/admin/categories', $data)->assertSessionHasErrors($field);
            $this->put('/admin/categories/'.$category->id, $data)->assertSessionHasErrors($field);
        }
        $this->assertDatabaseCount('categories', 4);
        $this->assertSame($category->name, $category->fresh()->name);
    }

    public function test_category_cannot_be_its_own_parent_or_belong_under_a_descendant(): void
    {
        $this->loginAsAdmin();
        $root = Category::firstOrFail();
        $child = Category::create(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->id]);
        $grandchild = Category::create(['name' => 'Grandchild', 'slug' => 'grandchild', 'parent_id' => $child->id]);
        foreach ([$root->id, $child->id, $grandchild->id] as $parentId) {
            $this->put('/admin/categories/'.$root->id, ['name' => $root->name, 'parent_id' => $parentId])
                ->assertSessionHasErrors('parent_id');
        }
        $this->assertNull($root->fresh()->parent_id);
    }

    public function test_deleting_an_empty_parent_preserves_its_children(): void
    {
        $this->loginAsAdmin();
        $parent = Category::create(['name' => 'Accessories', 'slug' => 'accessories']);
        $child = Category::create(['name' => 'Bags', 'slug' => 'bags', 'parent_id' => $parent->id]);
        $this->delete('/admin/categories/'.$parent->id)
            ->assertRedirect(route('admin.categories.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $parent->id]);
        $this->assertDatabaseHas('categories', ['id' => $child->id, 'parent_id' => null]);
    }

    public function test_categories_with_active_or_inactive_products_cannot_be_deleted(): void
    {
        $this->loginAsAdmin();
        $category = Category::firstOrFail();
        $productIds = $category->products()->pluck('id')->all();
        foreach ([true, false] as $active) {
            $category->products()->update(['is_active' => $active]);
            $this->delete('/admin/categories/'.$category->id)
                ->assertRedirect(route('admin.categories.index'))->assertSessionHas('error');
            $this->assertDatabaseHas('categories', ['id' => $category->id]);
            $this->assertSame($productIds, $category->products()->pluck('id')->all());
        }
    }

    public function test_unknown_category_returns_404_for_admin(): void
    {
        $this->loginAsAdmin();
        $this->get('/admin/categories/999999/edit')->assertNotFound();
        $this->put('/admin/categories/999999', ['name' => 'Missing'])->assertNotFound();
        $this->delete('/admin/categories/999999')->assertNotFound();
    }

    public function test_validation_redirect_preserves_valid_form_input(): void
    {
        $this->loginAsAdmin();
        $this->from('/admin/categories/create')->followingRedirects()
            ->post('/admin/categories', ['name' => 'Handmade Bags', 'parent_id' => 999999])
            ->assertOk()->assertSee('value="Handmade Bags"', false)
            ->assertSee('The selected parent id is invalid.');
    }
}
