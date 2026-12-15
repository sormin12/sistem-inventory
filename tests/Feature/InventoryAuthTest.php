<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_user_can_login_with_username_and_audit_log_is_recorded(): void
    {
        $user = User::factory()->create([
            'username' => 'staf_gudang_uji',
            'is_active' => true,
        ]);
        $user->assignRole('Staf Gudang');

        $response = $this->post('/login', [
            'email' => 'staf_gudang_uji',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));

        $user->refresh();
        $this->assertNotNull($user->last_login_at);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => AuditLog::ACTION_LOGIN,
            'module' => 'auth',
        ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'username' => 'akun_nonaktif',
            'is_active' => false,
        ]);
        $user->assignRole('Auditor');

        $response = $this->post('/login', [
            'email' => 'akun_nonaktif',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_sidebar_renders_role_specific_navigation_items(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($superAdmin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Manajemen User')
            ->assertSee('Role &amp; Hak Akses', false)
            ->assertSee('Barang Masuk')
            ->assertSee('Audit Log');

        $auditor = User::factory()->create();
        $auditor->assignRole('Auditor');

        $this->actingAs($auditor)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Laporan Inventori')
            ->assertSee('Audit Log')
            ->assertDontSee('Manajemen User')
            ->assertDontSee('Barang Masuk');

        $staf = User::factory()->create();
        $staf->assignRole('Staf Gudang');

        $this->actingAs($staf)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Barang Masuk')
            ->assertSee('Master Barang')
            ->assertDontSee('Manajemen User')
            ->assertDontSee('Audit Log');
    }
}
