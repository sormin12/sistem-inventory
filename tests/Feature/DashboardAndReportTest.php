<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\InboundTransaction;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\OutboundTransaction;
use App\Models\StockLedger;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\CarbonImmutable;
use Database\Seeders\AppSettingSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class DashboardAndReportTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $manajer;

    private User $staf;

    private User $auditor;

    private Warehouse $whA;

    private Warehouse $whB;

    private Location $locA1;

    private Location $locB1;

    private Category $catElektronik;

    private Category $catAtk;

    private Supplier $supplier;

    private Item $itemCritical;

    private Item $itemEmpty;

    private Item $itemSafe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            UnitSeeder::class,
            AppSettingSeeder::class,
        ]);

        $this->superAdmin = User::factory()->create(['is_active' => true]);
        $this->superAdmin->assignRole('Super Admin');

        $this->manajer = User::factory()->create(['is_active' => true]);
        $this->manajer->assignRole('Manajer');

        $this->staf = User::factory()->create(['is_active' => true]);
        $this->staf->assignRole('Staf Gudang');

        $this->auditor = User::factory()->create(['is_active' => true]);
        $this->auditor->assignRole('Auditor');

        $this->catElektronik = Category::query()->create(['code' => 'ELK', 'name' => 'Elektronik', 'is_active' => true]);
        $this->catAtk = Category::query()->create(['code' => 'ATK', 'name' => 'Alat Tulis', 'is_active' => true]);
        $unit = Unit::query()->firstOrFail();

        $this->supplier = Supplier::query()->create(['code' => 'SUP-RPT', 'name' => 'PT Sumber Makmur', 'is_active' => true]);
        $this->whA = Warehouse::query()->create(['code' => 'WH-A', 'name' => 'Gudang Pusat', 'is_active' => true]);
        $this->whB = Warehouse::query()->create(['code' => 'WH-B', 'name' => 'Gudang Timur', 'is_active' => true]);
        $this->locA1 = Location::query()->create(['warehouse_id' => $this->whA->id, 'code' => 'A-01', 'rack_zone' => 'Zona A', 'is_active' => true]);
        $this->locB1 = Location::query()->create(['warehouse_id' => $this->whB->id, 'code' => 'B-01', 'rack_zone' => 'Zona B', 'is_active' => true]);

        // Critical: stock 10 <= min_stock 15 -> asset value = 10 * 100,000 = 1,000,000
        $this->itemCritical = Item::query()->create([
            'sku_code' => 'SKU-CRIT-01',
            'name' => 'Router Gigabit X1',
            'category_id' => $this->catElektronik->id,
            'unit_id' => $unit->id,
            'purchase_price' => 100000,
            'selling_price' => 150000,
            'min_stock' => 15,
            'is_active' => true,
        ]);

        // Empty: stock 0 <= min_stock 5 -> asset value = 0
        $this->itemEmpty = Item::query()->create([
            'sku_code' => 'SKU-EMPTY-02',
            'name' => 'Kertas Thermal Roll',
            'category_id' => $this->catAtk->id,
            'unit_id' => $unit->id,
            'purchase_price' => 50000,
            'selling_price' => 75000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        // Safe: stock 20 > min_stock 5 -> asset value = 20 * 25,000 = 500,000
        $this->itemSafe = Item::query()->create([
            'sku_code' => 'SKU-SAFE-03',
            'name' => 'Label Barcode',
            'category_id' => $this->catAtk->id,
            'unit_id' => $unit->id,
            'purchase_price' => 25000,
            'selling_price' => 40000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        ItemStock::query()->create([
            'item_id' => $this->itemCritical->id,
            'warehouse_id' => $this->whA->id,
            'location_id' => $this->locA1->id,
            'quantity' => 10,
        ]);

        ItemStock::query()->create([
            'item_id' => $this->itemSafe->id,
            'warehouse_id' => $this->whB->id,
            'location_id' => $this->locB1->id,
            'quantity' => 20,
        ]);

        // Ledger movements across recent days
        $now = CarbonImmutable::now('Asia/Jakarta');
        StockLedger::query()->create([
            'item_id' => $this->itemCritical->id,
            'warehouse_id' => $this->whA->id,
            'location_id' => $this->locA1->id,
            'reference_type' => InboundTransaction::class,
            'reference_id' => 1,
            'document_number' => 'IN/202612/0001',
            'type' => StockLedger::TYPE_IN,
            'qty_in' => 14,
            'qty_out' => 0,
            'balance_after' => 14,
            'created_by' => $this->staf->id,
            'created_at' => $now->subDays(2)->utc(),
        ]);

        StockLedger::query()->create([
            'item_id' => $this->itemCritical->id,
            'warehouse_id' => $this->whA->id,
            'location_id' => $this->locA1->id,
            'reference_type' => OutboundTransaction::class,
            'reference_id' => 1,
            'document_number' => 'OUT/202612/0001',
            'type' => StockLedger::TYPE_OUT,
            'qty_in' => 0,
            'qty_out' => 4,
            'balance_after' => 10,
            'created_by' => $this->staf->id,
            'created_at' => $now->subDays(1)->utc(),
        ]);
    }

    public function test_dashboard_displays_real_kpis_asset_valuation_low_stock_list_and_filters(): void
    {
        $response = $this->actingAs($this->manajer)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Rp 1.500.000')
            ->assertSee('SKU-CRIT-01')
            ->assertSee('SKU-EMPTY-02')
            ->assertSee('Stok Habis')
            ->assertSee('Stok Kritis')
            ->assertSee('+14,00')
            ->assertSee('-4,00')
            ->assertSee('IN/202612/0001');

        // Filter by WH-A scopes asset valuation to WH-A only (1,000,000)
        $filtered = $this->actingAs($this->manajer)->get(route('dashboard', [
            'warehouse_id' => $this->whA->id,
            'period' => 7,
        ]));

        $filtered->assertOk()
            ->assertSee('Rp 1.000.000')
            ->assertSee('Arus 7 Hari');
    }

    public function test_reports_rbac_allows_auditor_manajer_super_admin_and_blocks_staf_gudang(): void
    {
        $this->actingAs($this->staf)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($this->staf)->get(route('reports.export', ['format' => 'csv']))->assertForbidden();

        foreach ([$this->auditor, $this->manajer, $this->superAdmin] as $authorizedUser) {
            foreach (['stock_summary', 'mutations', 'inbound', 'outbound', 'low_stock'] as $tab) {
                $this->actingAs($authorizedUser)
                    ->get(route('reports.index', ['tab' => $tab]))
                    ->assertOk();
            }
        }
    }

    public function test_reports_support_date_warehouse_and_type_filters(): void
    {
        $today = CarbonImmutable::now('Asia/Jakarta');

        // Add older ledger outside default range & on WH-B
        StockLedger::query()->create([
            'item_id' => $this->itemSafe->id,
            'warehouse_id' => $this->whB->id,
            'location_id' => $this->locB1->id,
            'reference_type' => InboundTransaction::class,
            'reference_id' => 2,
            'document_number' => 'IN/202610/0099',
            'type' => StockLedger::TYPE_IN,
            'qty_in' => 20,
            'qty_out' => 0,
            'balance_after' => 20,
            'created_by' => $this->staf->id,
            'created_at' => $today->subDays(45)->utc(),
        ]);

        // Filter mutations last 5 days in WH-A: sees IN/202612/0001, excludes IN/202610/0099
        $response = $this->actingAs($this->auditor)->get(route('reports.index', [
            'tab' => 'mutations',
            'date_from' => $today->subDays(5)->toDateString(),
            'date_to' => $today->toDateString(),
            'warehouse_id' => $this->whA->id,
        ]));

        $response->assertOk()
            ->assertSee('IN/202612/0001')
            ->assertSee('OUT/202612/0001')
            ->assertDontSee('IN/202610/0099');

        // Stock summary filtered by WH-B shows SKU-SAFE-03 (500,000) and excludes SKU-CRIT-01
        $stockWhB = $this->actingAs($this->auditor)->get(route('reports.index', [
            'tab' => 'stock_summary',
            'warehouse_id' => $this->whB->id,
        ]));

        $stockWhB->assertOk()
            ->assertSee('SKU-SAFE-03')
            ->assertSee('Rp 500.000')
            ->assertViewHas('report', function (array $report): bool {
                return ($report['summary']['row_count'] ?? null) === 1
                    && $report['rows']->count() === 1
                    && $report['rows']->first()->item_id === $this->itemSafe->id;
            });
    }

    public function test_reports_inbound_and_outbound_tabs_render_transaction_lines(): void
    {
        $inbound = InboundTransaction::query()->create([
            'document_number' => 'IN/202612/0777',
            'date' => CarbonImmutable::now('Asia/Jakarta')->toDateString(),
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->whA->id,
            'status' => InboundTransaction::STATUS_FINAL,
            'created_by' => $this->staf->id,
        ]);
        $inbound->items()->create([
            'item_id' => $this->itemCritical->id,
            'location_id' => $this->locA1->id,
            'quantity' => 8,
        ]);

        $outbound = OutboundTransaction::query()->create([
            'document_number' => 'OUT/202612/0888',
            'date' => CarbonImmutable::now('Asia/Jakarta')->toDateString(),
            'destination' => 'Divisi Operasional',
            'warehouse_id' => $this->whA->id,
            'status' => OutboundTransaction::STATUS_COMPLETED,
            'requested_by' => $this->staf->id,
            'approved_by' => $this->manajer->id,
        ]);
        $outbound->items()->create([
            'item_id' => $this->itemCritical->id,
            'location_id' => $this->locA1->id,
            'requested_qty' => 3,
            'fulfilled_qty' => 3,
        ]);

        $today = CarbonImmutable::now('Asia/Jakarta')->toDateString();

        $this->actingAs($this->auditor)->get(route('reports.index', [
            'tab' => 'inbound',
            'date_from' => $today,
            'date_to' => $today,
        ]))->assertOk()->assertSee('IN/202612/0777')->assertSee('PT Sumber Makmur');

        $this->actingAs($this->auditor)->get(route('reports.index', [
            'tab' => 'outbound',
            'date_from' => $today,
            'date_to' => $today,
        ]))->assertOk()->assertSee('OUT/202612/0888')->assertSee('Divisi Operasional');
    }

    public function test_reports_export_downloads_real_csv_xlsx_and_pdf_files_and_writes_audit_logs(): void
    {
        $today = CarbonImmutable::now('Asia/Jakarta');

        // 1. CSV Export
        $csvRes = $this->actingAs($this->auditor)->get(route('reports.export', [
            'tab' => 'stock_summary',
            'format' => 'csv',
        ]));

        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('SKU-CRIT-01', $csvContent);
        $this->assertStringContainsString('SKU-SAFE-03', $csvContent);

        // 2. XLSX Export (verify PK archive + actual sharedStrings XML data)
        $xlsxRes = $this->actingAs($this->manajer)->get(route('reports.export', [
            'tab' => 'mutations',
            'date_from' => $today->subDays(5)->toDateString(),
            'date_to' => $today->toDateString(),
            'format' => 'xlsx',
        ]));

        $xlsxRes->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $xlsxRes->headers->get('content-type')
        );
        $xlsxPath = $xlsxRes->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($xlsxPath) === true);
        $sharedStrings = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        $this->assertIsString($sharedStrings);
        $this->assertStringContainsString('IN/202612/0001', $sharedStrings);
        $this->assertStringContainsString('SKU-CRIT-01', $sharedStrings);

        // 3. PDF Export (verify genuine %PDF- binary generated via DomPDF)
        $pdfRes = $this->actingAs($this->auditor)->get(route('reports.export', [
            'tab' => 'low_stock',
            'format' => 'pdf',
        ]));

        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Verify AuditLog::ACTION_EXPORT recorded for all 3 downloads
        $this->assertSame(
            3,
            AuditLog::query()->where('action', AuditLog::ACTION_EXPORT)->where('module', 'reports')->count()
        );
    }
}
