<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InboundTransaction;
use App\Models\Item;
use App\Models\Location;
use App\Models\OutboundTransaction;
use App\Models\StockLedger;
use App\Models\StockOpname;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedAndLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_all_four_roles_master_data_and_transactions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@inventory.test')->firstOrFail();
        $manajer = User::query()->where('email', 'manajer@inventory.test')->firstOrFail();
        $staf = User::query()->where('email', 'staf@inventory.test')->firstOrFail();
        $auditor = User::query()->where('email', 'auditor@inventory.test')->firstOrFail();

        $this->assertTrue($superAdmin->hasRole('Super Admin'));
        $this->assertTrue($manajer->hasRole('Manajer'));
        $this->assertTrue($staf->hasRole('Staf Gudang'));
        $this->assertTrue($auditor->hasRole('Auditor'));

        $this->assertGreaterThanOrEqual(8, Category::query()->count());
        $this->assertSame(2, Warehouse::query()->count());
        $this->assertSame(5, Location::query()->count());
        $this->assertSame(3, Supplier::query()->count());
        $this->assertSame(10, Item::query()->count());
        $this->assertGreaterThanOrEqual(6, InboundTransaction::query()->count());
        $this->assertGreaterThanOrEqual(5, OutboundTransaction::query()->count());
        $this->assertSame(1, StockTransfer::query()->count());
        $this->assertSame(2, StockOpname::query()->count());
        $this->assertGreaterThan(10, StockLedger::query()->count());
    }

    public function test_seeded_accounts_pass_route_and_rbac_smoke_checks_without_errors(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@inventory.test')->firstOrFail();
        $manajer = User::query()->where('email', 'manajer@inventory.test')->firstOrFail();
        $staf = User::query()->where('email', 'staf@inventory.test')->firstOrFail();
        $auditor = User::query()->where('email', 'auditor@inventory.test')->firstOrFail();

        $item = Item::query()->firstOrFail();
        $inbound = InboundTransaction::query()->firstOrFail();
        $outbound = OutboundTransaction::query()->firstOrFail();
        $transfer = StockTransfer::query()->firstOrFail();
        $opname = StockOpname::query()->firstOrFail();

        // Super Admin: full access across all built modules
        foreach ([
            route('dashboard'),
            route('profile.edit'),
            route('users.index'),
            route('roles.index'),
            route('categories.index'),
            route('units.index'),
            route('suppliers.index'),
            route('warehouses.index'),
            route('locations.index'),
            route('items.index'),
            route('items.show', $item),
            route('inbound.index'),
            route('inbound.show', $inbound),
            route('outbound.index'),
            route('outbound.show', $outbound),
            route('transfers.index'),
            route('transfers.show', $transfer),
            route('stock-ledgers.index'),
            route('stock-opnames.index'),
            route('stock-opnames.show', $opname),
            route('reports.index'),
        ] as $url) {
            $this->actingAs($superAdmin)->get($url)->assertOk();
        }

        // Manajer: view dashboard, reports, master, transactions, opname; blocked from admin/mutations
        $this->actingAs($manajer)->get(route('dashboard'))->assertOk();
        $this->actingAs($manajer)->get(route('reports.index'))->assertOk();
        $this->actingAs($manajer)->get(route('outbound.show', $outbound))->assertOk();
        $this->actingAs($manajer)->get(route('stock-opnames.show', $opname))->assertOk();
        $this->actingAs($manajer)->get(route('users.index'))->assertForbidden();
        $this->actingAs($manajer)->get(route('inbound.create'))->assertForbidden();

        // Staf Gudang: operational routes allowed; reports & admin forbidden
        $this->actingAs($staf)->get(route('dashboard'))->assertOk();
        $this->actingAs($staf)->get(route('items.index'))->assertOk();
        $this->actingAs($staf)->get(route('inbound.create'))->assertOk();
        $this->actingAs($staf)->get(route('outbound.create'))->assertOk();
        $this->actingAs($staf)->get(route('transfers.create'))->assertOk();
        $this->actingAs($staf)->get(route('stock-ledgers.index'))->assertOk();
        $this->actingAs($staf)->get(route('stock-opnames.create'))->assertOk();
        $this->actingAs($staf)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($staf)->get(route('users.index'))->assertForbidden();

        // Auditor: read-only dashboard, profile, reports, export; operational/master/admin forbidden
        $this->actingAs($auditor)->get(route('dashboard'))->assertOk();
        $this->actingAs($auditor)->get(route('profile.edit'))->assertOk();
        $this->actingAs($auditor)->get(route('reports.index'))->assertOk();
        $this->actingAs($auditor)->get(route('items.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('inbound.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('outbound.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('users.index'))->assertForbidden();
    }

    public function test_indonesian_localization_applies_to_auth_profile_and_validation_messages(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Welcome & login pages use Indonesian labels
        $this->get('/')->assertOk()->assertSee('Masuk ke Workspace');
        $this->get('/login')->assertOk()->assertSee('Masuk ke Sistem Inventory');

        // Auth failure message in Indonesian
        $loginFail = $this->from('/login')->post('/login', [
            'email' => 'auditor@inventory.test',
            'password' => 'salah',
        ]);
        $loginFail->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Email/username atau kata sandi tidak sesuai',
            session('errors')->first('email')
        );

        // Profile validation error in Indonesian
        $auditor = User::query()->where('email', 'auditor@inventory.test')->firstOrFail();
        $profilePage = $this->actingAs($auditor)->get(route('profile.edit'));
        $profilePage->assertOk()
            ->assertSee('Informasi Profil')
            ->assertSee('Ubah Kata Sandi')
            ->assertSee('Simpan Profil');

        $profileFail = $this->actingAs($auditor)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => '',
                'email' => 'bukan-email',
            ]);
        $profileFail->assertSessionHasErrors(['name', 'email']);
        $this->assertSame('Nama lengkap wajib diisi.', session('errors')->first('name'));
        $this->assertSame('Format alamat email tidak valid.', session('errors')->first('email'));

        // Transaction validation in Indonesian
        $staf = User::query()->where('email', 'staf@inventory.test')->firstOrFail();
        $inboundFail = $this->actingAs($staf)
            ->from(route('inbound.create'))
            ->post(route('inbound.store'), []);
        $inboundFail->assertSessionHasErrors(['date', 'supplier_id', 'warehouse_id', 'items']);
        $this->assertSame('Tanggal transaksi wajib diisi.', session('errors')->first('date'));
    }
}
