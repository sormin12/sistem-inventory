<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            UnitSeeder::class,
        ]);
    }

    public function test_auditor_is_forbidden_from_all_master_data_routes(): void
    {
        $auditor = User::factory()->create();
        $auditor->assignRole('Auditor');

        $this->actingAs($auditor)->get(route('categories.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('units.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('warehouses.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('locations.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('suppliers.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('items.index'))->assertForbidden();
    }

    public function test_manajer_has_read_only_access_to_master_data(): void
    {
        $manajer = User::factory()->create();
        $manajer->assignRole('Manajer');

        $category = Category::query()->create(['code' => 'CAT-01', 'name' => 'Elektronik', 'is_active' => true]);
        $warehouse = Warehouse::query()->create(['code' => 'GDG-01', 'name' => 'Gudang Utama', 'is_active' => true]);
        $location = Location::query()->create([
            'warehouse_id' => $warehouse->id,
            'code' => 'LOC-01',
            'rack_zone' => 'Rak A',
            'is_active' => true,
        ]);
        $supplier = Supplier::query()->create(['code' => 'SUP-01', 'name' => 'PT Pemasok', 'is_active' => true]);
        $unit = Unit::query()->firstOrFail();
        $item = Item::query()->create([
            'sku_code' => 'SKU-01',
            'name' => 'Scanner Barcode',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'purchase_price' => 500000,
            'selling_price' => 650000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        // View allowed
        $this->actingAs($manajer)->get(route('categories.index'))->assertOk()->assertDontSee('Tambah Kategori');
        $this->actingAs($manajer)->get(route('units.index'))->assertOk()->assertDontSee('Tambah Satuan');
        $this->actingAs($manajer)->get(route('warehouses.index'))->assertOk()->assertDontSee('Tambah Gudang');
        $this->actingAs($manajer)->get(route('warehouses.show', $warehouse))->assertOk();
        $this->actingAs($manajer)->get(route('locations.index'))->assertOk()->assertDontSee('Tambah Lokasi');
        $this->actingAs($manajer)->get(route('locations.show', $location))->assertOk();
        $this->actingAs($manajer)->get(route('suppliers.index'))->assertOk()->assertDontSee('Tambah Supplier');
        $this->actingAs($manajer)->get(route('suppliers.show', $supplier))->assertOk();
        $this->actingAs($manajer)->get(route('items.index'))->assertOk()->assertDontSee('Tambah Barang');
        $this->actingAs($manajer)->get(route('items.show', $item))->assertOk();

        // Mutations forbidden
        $this->actingAs($manajer)->get(route('categories.create'))->assertForbidden();
        $this->actingAs($manajer)->post(route('categories.store'), [])->assertForbidden();
        $this->actingAs($manajer)->get(route('items.create'))->assertForbidden();
        $this->actingAs($manajer)->post(route('items.store'), [])->assertForbidden();
        $this->actingAs($manajer)->delete(route('items.destroy', $item))->assertForbidden();
        $this->actingAs($manajer)->get(route('warehouses.edit', $warehouse))->assertForbidden();
        $this->actingAs($manajer)->delete(route('suppliers.destroy', $supplier))->assertForbidden();
    }

    public function test_staf_gudang_can_crud_categories_with_parent_child_hierarchy(): void
    {
        $staf = User::factory()->create();
        $staf->assignRole('Staf Gudang');

        $this->actingAs($staf)->post(route('categories.store'), [
            'code' => 'cat-atk',
            'name' => 'Alat Tulis Kantor',
            'is_active' => '1',
        ])->assertRedirect(route('categories.index'));

        $parent = Category::query()->where('code', 'CAT-ATK')->firstOrFail();

        $this->actingAs($staf)->post(route('categories.store'), [
            'code' => 'cat-kertas',
            'name' => 'Kertas & Cetak',
            'parent_id' => $parent->id,
            'is_active' => '1',
        ])->assertRedirect(route('categories.index'));

        $child = Category::query()->where('code', 'CAT-KERTAS')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);

        // Cannot delete parent that still has child
        $this->actingAs($staf)
            ->delete(route('categories.destroy', $parent))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('error');
        $this->assertNotSoftDeleted('categories', ['id' => $parent->id]);

        // Prevent circular parent assignment
        $this->actingAs($staf)
            ->put(route('categories.update', $parent), [
                'code' => $parent->code,
                'name' => $parent->name,
                'parent_id' => $child->id,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('parent_id');

        // Delete child then parent succeeds (soft delete)
        $this->actingAs($staf)->delete(route('categories.destroy', $child))->assertRedirect(route('categories.index'));
        $this->assertSoftDeleted('categories', ['id' => $child->id]);

        $this->actingAs($staf)->delete(route('categories.destroy', $parent))->assertRedirect(route('categories.index'));
        $this->assertSoftDeleted('categories', ['id' => $parent->id]);
    }

    public function test_staf_gudang_can_crud_warehouses_locations_and_suppliers(): void
    {
        $staf = User::factory()->create();
        $staf->assignRole('Staf Gudang');

        // Warehouse
        $this->actingAs($staf)->post(route('warehouses.store'), [
            'code' => 'gdg-barat',
            'name' => 'Gudang Barat',
            'address' => 'Jl. Industri No. 12',
            'is_active' => '1',
        ])->assertRedirect(route('warehouses.index'));

        $warehouse = Warehouse::query()->where('code', 'GDG-BARAT')->firstOrFail();

        // Location
        $this->actingAs($staf)->post(route('locations.store'), [
            'warehouse_id' => $warehouse->id,
            'code' => 'loc-b1-01',
            'rack_zone' => 'Rak B1',
            'bin_position' => 'Bin 01',
            'capacity' => '250',
            'is_active' => '1',
        ])->assertRedirect(route('locations.index'));

        $location = Location::query()->where('code', 'LOC-B1-01')->firstOrFail();

        $this->actingAs($staf)->get(route('warehouses.show', $warehouse))
            ->assertOk()
            ->assertSee('LOC-B1-01');

        // Cannot delete warehouse while location exists
        $this->actingAs($staf)->delete(route('warehouses.destroy', $warehouse))
            ->assertSessionHas('error');

        // Supplier
        $this->actingAs($staf)->post(route('suppliers.store'), [
            'code' => 'sup-utama',
            'name' => 'PT Nusantara Niaga',
            'contact_person' => 'Andi Wijaya',
            'phone' => '0215551234',
            'email' => 'order@nusantara.test',
            'is_active' => '1',
        ])->assertRedirect(route('suppliers.index'));

        $supplier = Supplier::query()->where('code', 'SUP-UTAMA')->firstOrFail();
        $this->actingAs($staf)->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('PT Nusantara Niaga');

        $this->actingAs($staf)->delete(route('locations.destroy', $location))->assertRedirect(route('locations.index'));
        $this->assertSoftDeleted('locations', ['id' => $location->id]);

        $this->actingAs($staf)->delete(route('warehouses.destroy', $warehouse))->assertRedirect(route('warehouses.index'));
        $this->assertSoftDeleted('warehouses', ['id' => $warehouse->id]);

        $this->actingAs($staf)->delete(route('suppliers.destroy', $supplier))->assertRedirect(route('suppliers.index'));
        $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);
    }

    public function test_staf_gudang_can_crud_items_and_stock_status_badges_reflect_real_stock(): void
    {
        Storage::fake('public');

        $staf = User::factory()->create();
        $staf->assignRole('Staf Gudang');

        $category = Category::query()->create(['code' => 'CAT-IT', 'name' => 'Perangkat IT', 'is_active' => true]);
        $unit = Unit::query()->where('abbreviation', 'unit')->firstOrFail();
        $warehouse = Warehouse::query()->create(['code' => 'GDG-01', 'name' => 'Gudang Pusat', 'is_active' => true]);
        $location = Location::query()->create([
            'warehouse_id' => $warehouse->id,
            'code' => 'LOC-IT-01',
            'rack_zone' => 'Rak IT',
            'is_active' => true,
        ]);

        // Create item with image and prices
        $this->actingAs($staf)->post(route('items.store'), [
            'sku_code' => 'it-lpt-01',
            'name' => 'Laptop Operasional',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'purchase_price' => '8500000',
            'selling_price' => '9800000',
            'min_stock' => '10',
            'description' => 'Laptop operasional admin gudang',
            'image' => UploadedFile::fake()->image('laptop.jpg', 200, 200),
            'is_active' => '1',
        ])->assertRedirect(route('items.index'));

        $item = Item::query()->where('sku_code', 'IT-LPT-01')->firstOrFail();
        $this->assertNotNull($item->image_path);
        Storage::disk('public')->assertExists($item->image_path);

        // 0 stock -> Stok Habis
        $this->actingAs($staf)->get(route('items.index', ['stock_status' => 'out_of_stock']))
            ->assertOk()
            ->assertSee('IT-LPT-01')
            ->assertSee('Stok Habis');

        // 5 stock <= min_stock(10) -> Stok Kritis
        $stock = ItemStock::query()->create([
            'item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'location_id' => $location->id,
            'quantity' => 5,
        ]);

        $this->actingAs($staf)->get(route('items.index', ['stock_status' => 'low_stock']))
            ->assertOk()
            ->assertSee('IT-LPT-01')
            ->assertSee('Stok Kritis');

        // Cannot delete while stock > 0
        $this->actingAs($staf)->delete(route('items.destroy', $item))
            ->assertSessionHas('error');

        // 15 stock > min_stock(10) -> Stok Aman
        $stock->update(['quantity' => 15]);
        $this->actingAs($staf)->get(route('items.index', ['stock_status' => 'in_stock']))
            ->assertOk()
            ->assertSee('IT-LPT-01')
            ->assertSee('Stok Aman')
            ->assertSee('Rp 8.500.000')
            ->assertSee('Rp 9.800.000');

        // Zero stock then soft delete
        $stock->update(['quantity' => 0]);
        $this->actingAs($staf)->delete(route('items.destroy', $item))
            ->assertRedirect(route('items.index'));
        $this->assertSoftDeleted('items', ['id' => $item->id]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staf->id,
            'action' => AuditLog::ACTION_CREATE,
            'module' => 'items',
            'record_id' => $item->id,
        ]);
    }
}
