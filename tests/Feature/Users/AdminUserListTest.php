<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/users')->assertRedirect(route('login'));
    }

    public function test_customer_cannot_open_the_list(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin/users')->assertForbidden();
    }

    public function test_admin_sees_the_users(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['name' => 'Maria Santos', 'role' => 'customer']);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Maria Santos');
    }

    public function test_admin_can_make_a_customer_an_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $customer), ['role' => 'admin'])
            ->assertRedirect();

        $this->assertSame('admin', $customer->fresh()->role);
    }

    public function test_admin_can_make_another_admin_a_customer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $other = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $other), ['role' => 'customer'])
            ->assertRedirect();

        $this->assertSame('customer', $other->fresh()->role);
    }

    public function test_invalid_role_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $customer), ['role' => 'superuser'])
            ->assertSessionHasErrors('role');

        $this->assertSame('customer', $customer->fresh()->role);
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $admin), ['role' => 'customer'])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_customer_cannot_change_roles(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->patch(route('admin.users.role', $other), ['role' => 'admin'])
            ->assertForbidden();

        $this->assertSame('customer', $other->fresh()->role);
    }
}