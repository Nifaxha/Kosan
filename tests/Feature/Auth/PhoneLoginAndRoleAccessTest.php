<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneLoginAndRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_with_various_phone_formats_and_redirects_to_admin(): void
    {
        $admin = User::factory()->create([
            'phone' => '6281111111111',
            'email' => 'admin@kosku.test',
            'password' => 'secret123',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'phone' => '0811-1111-1111',
            'password' => 'secret123',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_tenant_can_login_with_plus_62_format_and_redirects_to_tenant(): void
    {
        $tenant = User::factory()->create([
            'phone' => '6281234567890',
            'email' => null,
            'password' => 'secret123',
            'role' => UserRole::Tenant,
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'phone' => '+62 812 3456 7890',
            'password' => 'secret123',
        ]);

        $this->assertAuthenticatedAs($tenant);
        $response->assertRedirect(route('tenant.dashboard'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'phone' => '6281200000000',
            'password' => 'secret123',
            'role' => UserRole::Tenant,
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'phone' => '081200000000',
            'password' => 'secret123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('phone');
    }

    public function test_tenant_cannot_access_admin_area(): void
    {
        $tenant = User::factory()->create([
            'phone' => '6281234567891',
            'role' => UserRole::Tenant,
            'is_active' => true,
        ]);

        $this->actingAs($tenant)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admin_cannot_access_tenant_area(): void
    {
        $admin = User::factory()->create([
            'phone' => '6281111111112',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/penyewa')
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/penyewa')->assertRedirect('/login');
    }
}