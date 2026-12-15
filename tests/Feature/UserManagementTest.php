<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_non_super_admin_roles_cannot_access_user_or_role_management(): void
    {
        foreach (['Manajer', 'Staf Gudang', 'Auditor'] as $roleName) {
            $user = User::factory()->create();
            $user->assignRole($roleName);

            $this->actingAs($user)->get(route('users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('users.create'))->assertForbidden();
            $this->actingAs($user)->post(route('users.store'), [])->assertForbidden();
            $this->actingAs($user)->get(route('roles.index'))->assertForbidden();
        }
    }

    public function test_super_admin_can_create_update_toggle_and_soft_delete_user(): void
    {
        $admin = User::factory()->create(['username' => 'admin_utama']);
        $admin->assignRole('Super Admin');

        // Create
        $createResponse = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Budi Santoso',
            'username' => 'budi_gudang',
            'email' => 'budi@inventory.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'Staf Gudang',
            'is_active' => '1',
        ]);

        $createResponse->assertRedirect(route('users.index'));
        $created = User::query()->where('username', 'budi_gudang')->firstOrFail();
        $this->assertTrue($created->hasRole('Staf Gudang'));
        $this->assertTrue($created->is_active);

        // Update role to Manajer
        $updateResponse = $this->actingAs($admin)->put(route('users.update', $created), [
            'name' => 'Budi Santoso M',
            'username' => 'budi_gudang',
            'email' => 'budi@inventory.test',
            'password' => '',
            'password_confirmation' => '',
            'role' => 'Manajer',
            'is_active' => '1',
        ]);

        $updateResponse->assertRedirect(route('users.index'));
        $created->refresh();
        $this->assertSame('Budi Santoso M', $created->name);
        $this->assertTrue($created->hasRole('Manajer'));

        // Toggle active status
        $this->actingAs($admin)
            ->patch(route('users.toggle-status', $created))
            ->assertRedirect(route('users.index'));
        $created->refresh();
        $this->assertFalse($created->is_active);

        // Soft delete
        $this->actingAs($admin)
            ->delete(route('users.destroy', $created))
            ->assertRedirect(route('users.index'));
        $this->assertSoftDeleted('users', ['id' => $created->id]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => AuditLog::ACTION_CREATE,
            'module' => 'users',
            'record_id' => $created->id,
        ]);
    }

    public function test_super_admin_cannot_delete_self_or_demote_last_super_admin(): void
    {
        $admin = User::factory()->create(['username' => 'only_admin']);
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $admin->id]);

        $this->actingAs($admin)
            ->put(route('users.update', $admin), [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'role' => 'Auditor',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->hasRole('Super Admin'));
    }

    public function test_super_admin_can_update_role_permissions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $auditorRole = Role::findByName('Auditor', 'web');

        $this->actingAs($admin)
            ->get(route('roles.edit', $auditorRole))
            ->assertOk()
            ->assertSee('Atur Hak Akses: Auditor');

        $this->actingAs($admin)
            ->put(route('roles.update', $auditorRole), [
                'description' => 'Auditor dengan akses lihat stok',
                'permissions' => ['dashboard.view', 'reports.view', 'audit_logs.view', 'stocks.view'],
            ])
            ->assertRedirect(route('roles.index'));

        $auditorRole->refresh();
        $this->assertTrue($auditorRole->hasPermissionTo('stocks.view'));
        $this->assertFalse($auditorRole->hasPermissionTo('users.create'));
    }
}
