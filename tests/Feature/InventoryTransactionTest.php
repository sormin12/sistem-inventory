<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\InboundTransaction;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\Notification;
use App\Models\OutboundTransaction;
use App\Models\StockLedger;
use App\Models\StockOpname;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\AppSettingSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $manajer;

    private User $staf;

    private User $auditor;

    private Warehouse $whA;

    private Warehouse $whB;

    private Location $locA1;

    private Location $locA2;

    private Location $locB1;

    private Supplier $supplier;

    private Category $category;

    private Item $item;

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

        $this->category = Category::query()->create(['code' => 'CAT-TRX', 'name' => 'Perangkat Keras', 'is_active' => true]);
        $unit = Unit::query()->firstOrFail();

        $this->item = Item::query()->create([
            'sku_code' => 'SKU-TRX-01',
            'name' => 'Barcode Scanner Pro',
            'category_id' => $this->category->id,
            'unit_id' => $unit->id,
            'purchase_price' => 450000,
            'selling_price' => 625000,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $this->supplier = Supplier::query()->create(['code' => 'SUP-TRX', 'name' => 'PT Distribusi Nusantara', 'is_active' => true]);
        $this->whA = Warehouse::query()->create(['code' => 'WH-A', 'name' => 'Gudang Pusat', 'is_active' => true]);
        $this->whB = Warehouse::query()->create(['code' => 'WH-B', 'name' => 'Gudang Cabang', 'is_active' => true]);

        $this->locA1 = Location::query()->create(['warehouse_id' => $this->whA->id, 'code' => 'A-01', 'rack_zone' => 'Zona A', 'is_active' => true]);
        $this->locA2 = Location::query()->create(['warehouse_id' => $this->whA->id, 'code' => 'A-02', 'rack_zone' => 'Zona A', 'is_active' => true]);
        $this->locB1 = Location::query()->create(['warehouse_id' => $this->whB->id, 'code' => 'B-01', 'rack_zone' => 'Zona B', 'is_active' => true]);
    }

    public function test_rbac_permissions_are_enforced_across_transaction_routes(): void
    {
        // Auditor blocked from all transaction routes
        $this->actingAs($this->auditor)->get(route('inbound.index'))->assertForbidden();
        $this->actingAs($this->auditor)->get(route('outbound.index'))->assertForbidden();
        $this->actingAs($this->auditor)->get(route('transfers.index'))->assertForbidden();
        $this->actingAs($this->auditor)->get(route('stock-ledgers.index'))->assertForbidden();
        $this->actingAs($this->auditor)->get(route('stock-opnames.index'))->assertForbidden();

        // Manajer can view inbound/outbound/ledgers/opnames and create opnames, but cannot create inbound/outbound/transfers
        $this->actingAs($this->manajer)->get(route('inbound.index'))->assertOk()->assertDontSee('Catat Barang Masuk');
        $this->actingAs($this->manajer)->get(route('inbound.create'))->assertForbidden();
        $this->actingAs($this->manajer)->get(route('outbound.index'))->assertOk()->assertDontSee('Ajukan Barang Keluar');
        $this->actingAs($this->manajer)->get(route('outbound.create'))->assertForbidden();
        $this->actingAs($this->manajer)->get(route('transfers.index'))->assertOk()->assertDontSee('Buat Transfer Stok');
        $this->actingAs($this->manajer)->get(route('transfers.create'))->assertForbidden();
        $this->actingAs($this->manajer)->post(route('transfers.store'), [])->assertForbidden();
        $this->actingAs($this->manajer)->get(route('stock-ledgers.index'))->assertOk();
        $this->actingAs($this->manajer)->get(route('stock-opnames.index'))->assertOk();
        $this->actingAs($this->manajer)->get(route('stock-opnames.create'))->assertOk();

        // Staf Gudang can access all operational transaction pages
        $this->actingAs($this->staf)->get(route('inbound.index'))->assertOk();
        $this->actingAs($this->staf)->get(route('inbound.create'))->assertOk();
        $this->actingAs($this->staf)->get(route('outbound.index'))->assertOk();
        $this->actingAs($this->staf)->get(route('outbound.create'))->assertOk();
        $this->actingAs($this->staf)->get(route('transfers.index'))->assertOk();
        $this->actingAs($this->staf)->get(route('transfers.create'))->assertOk();
        $this->actingAs($this->staf)->get(route('stock-ledgers.index'))->assertOk();
        $this->actingAs($this->staf)->get(route('stock-opnames.index'))->assertOk();
        $this->actingAs($this->staf)->get(route('stock-opnames.create'))->assertOk();
    }

    public function test_inbound_draft_edit_finalize_and_reversal_flow(): void
    {
        // 1. Create draft
        $createRes = $this->actingAs($this->staf)->post(route('inbound.store'), [
            'date' => '2026-12-16',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->whA->id,
            'reference_no' => 'SJ-001',
            'action' => 'draft',
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'location_id' => $this->locA1->id,
                    'quantity' => 25,
                    'notes' => 'Batch A',
                ],
            ],
        ]);

        $inbound = InboundTransaction::query()->firstOrFail();
        $createRes->assertRedirect(route('inbound.show', $inbound));
        $this->assertSame(InboundTransaction::STATUS_DRAFT, $inbound->status);
        $this->assertEquals(0.0, (float) (ItemStock::query()->where('item_id', $this->item->id)->value('quantity') ?? 0));

        // View pages return 200 OK
        $this->actingAs($this->staf)->get(route('inbound.show', $inbound))->assertOk()->assertSee($inbound->document_number);
        $this->actingAs($this->staf)->get(route('inbound.edit', $inbound))->assertOk();

        // 2. Edit draft quantity 25 -> 40
        $this->actingAs($this->staf)->put(route('inbound.update', $inbound), [
            'date' => '2026-12-16',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->whA->id,
            'reference_no' => 'SJ-001-REV',
            'action' => 'draft',
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'location_id' => $this->locA1->id,
                    'quantity' => 40,
                    'notes' => 'Updated batch',
                ],
            ],
        ])->assertRedirect(route('inbound.show', $inbound));

        // 3. Finalize (Manajer cannot finalize, Staf can)
        $this->actingAs($this->manajer)->post(route('inbound.finalize', $inbound))->assertForbidden();

        $this->actingAs($this->staf)->post(route('inbound.finalize', $inbound))
            ->assertRedirect(route('inbound.show', $inbound));

        $inbound->refresh();
        $this->assertSame(InboundTransaction::STATUS_FINAL, $inbound->status);

        $stock = ItemStock::query()->where('item_id', $this->item->id)->where('location_id', $this->locA1->id)->firstOrFail();
        $this->assertSame(40.0, (float) $stock->quantity);

        $this->assertDatabaseHas('stock_ledgers', [
            'item_id' => $this->item->id,
            'location_id' => $this->locA1->id,
            'document_number' => $inbound->document_number,
            'type' => StockLedger::TYPE_IN,
            'qty_in' => 40,
            'balance_after' => 40,
        ]);

        // Cannot delete finalized inbound
        $this->actingAs($this->staf)->delete(route('inbound.destroy', $inbound))->assertRedirect(route('inbound.show', $inbound));
        $this->assertDatabaseHas('inbound_transactions', ['id' => $inbound->id]);

        // 4. Reverse finalized inbound
        $this->actingAs($this->manajer)->post(route('inbound.reverse', $inbound))->assertForbidden();

        $this->actingAs($this->staf)->post(route('inbound.reverse', $inbound))
            ->assertRedirect(route('inbound.show', $inbound));

        $inbound->refresh();
        $this->assertSame(InboundTransaction::STATUS_REVERSED, $inbound->status);

        $reversal = InboundTransaction::query()->where('reversed_from_id', $inbound->id)->firstOrFail();
        $this->assertStringStartsWith('REV-', $reversal->document_number);

        $stock->refresh();
        $this->assertSame(0.0, (float) $stock->quantity);

        $this->assertDatabaseHas('stock_ledgers', [
            'document_number' => $reversal->document_number,
            'type' => StockLedger::TYPE_OUT,
            'qty_out' => 40,
            'balance_after' => 0,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => AuditLog::ACTION_REVERSE,
            'module' => 'inbound_transactions',
            'record_id' => $inbound->id,
        ]);
    }

    public function test_inbound_reversal_is_blocked_when_stock_has_already_been_consumed(): void
    {
        $this->actingAs($this->staf)->post(route('inbound.store'), [
            'date' => '2026-12-16',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->whA->id,
            'action' => 'final',
            'items' => [
                ['item_id' => $this->item->id, 'location_id' => $this->locA1->id, 'quantity' => 10],
            ],
        ])->assertRedirect();

        $inbound = InboundTransaction::query()->firstOrFail();

        // Simulate consumption leaving only 6
        ItemStock::query()->where('item_id', $this->item->id)->where('location_id', $this->locA1->id)->update(['quantity' => 6]);

        $this->actingAs($this->staf)->post(route('inbound.reverse', $inbound))
            ->assertSessionHasErrors('stock');

        $inbound->refresh();
        $this->assertSame(InboundTransaction::STATUS_FINAL, $inbound->status);
    }

    public function test_outbound_request_approval_rejection_partial_fulfillment_and_low_stock_notification(): void
    {
        ItemStock::query()->create([
            'item_id' => $this->item->id,
            'warehouse_id' => $this->whA->id,
            'location_id' => $this->locA1->id,
            'quantity' => 20,
        ]);

        // Over-request blocked by FormRequest validation
        $this->actingAs($this->staf)->post(route('outbound.store'), [
            'date' => '2026-12-16',
            'destination' => 'Divisi Perakitan',
            'warehouse_id' => $this->whA->id,
            'items' => [
                ['item_id' => $this->item->id, 'location_id' => $this->locA1->id, 'requested_qty' => 25],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertSame(0, OutboundTransaction::query()->count());

        // Valid request for 15 units
        $this->actingAs($this->staf)->post(route('outbound.store'), [
            'date' => '2026-12-16',
            'destination' => 'Divisi Perakitan',
            'warehouse_id' => $this->whA->id,
            'items' => [
                ['item_id' => $this->item->id, 'requested_qty' => 15],
            ],
        ])->assertRedirect();

        $outbound = OutboundTransaction::query()->firstOrFail();
        $line = $outbound->items()->firstOrFail();
        $this->assertSame(OutboundTransaction::STATUS_PENDING, $outbound->status);

        // Staf Gudang cannot approve or reject
        $this->actingAs($this->staf)->post(route('outbound.approve', $outbound))->assertForbidden();

        // Cannot process before approval
        $this->actingAs($this->staf)->post(route('outbound.process', $outbound), [
            'items' => [
                $line->id => ['location_id' => $this->locA1->id, 'issue_qty' => 5],
            ],
        ])->assertSessionHasErrors('status');

        // Create second outbound to verify rejection flow
        $this->actingAs($this->staf)->post(route('outbound.store'), [
            'date' => '2026-12-16',
            'destination' => 'Divisi Uji',
            'warehouse_id' => $this->whA->id,
            'items' => [
                ['item_id' => $this->item->id, 'requested_qty' => 2],
            ],
        ])->assertRedirect();
        $rejectedDoc = OutboundTransaction::query()->where('id', '!=', $outbound->id)->firstOrFail();

        $this->actingAs($this->manajer)->post(route('outbound.reject', $rejectedDoc), [
            'rejection_reason' => 'Alokasi stok diprioritaskan untuk Divisi Perakitan.',
        ])->assertRedirect(route('outbound.show', $rejectedDoc));

        $rejectedDoc->refresh();
        $this->assertSame(OutboundTransaction::STATUS_REJECTED, $rejectedDoc->status);
        $this->assertSame('Alokasi stok diprioritaskan untuk Divisi Perakitan.', $rejectedDoc->rejection_reason);

        // Manager approves primary outbound
        $this->actingAs($this->manajer)->post(route('outbound.approve', $outbound))
            ->assertRedirect(route('outbound.show', $outbound));

        $outbound->refresh();
        $this->assertSame(OutboundTransaction::STATUS_APPROVED, $outbound->status);
        $this->actingAs($this->staf)->get(route('outbound.show', $outbound))->assertOk();

        // Partial fulfillment: 6 out of 15
        $this->actingAs($this->staf)->post(route('outbound.process', $outbound), [
            'items' => [
                $line->id => ['location_id' => $this->locA1->id, 'issue_qty' => 6],
            ],
        ])->assertRedirect(route('outbound.show', $outbound));

        $outbound->refresh();
        $line->refresh();
        $this->assertSame(OutboundTransaction::STATUS_PARTIAL, $outbound->status);
        $this->assertSame(6.0, (float) $line->fulfilled_qty);
        $this->assertSame(14.0, (float) ItemStock::query()->where('location_id', $this->locA1->id)->value('quantity'));

        // Over-issuance above remaining 9 is blocked
        $this->actingAs($this->staf)->post(route('outbound.process', $outbound), [
            'items' => [
                $line->id => ['location_id' => $this->locA1->id, 'issue_qty' => 10],
            ],
        ])->assertSessionHasErrors('items');

        // Final fulfillment: remaining 9 -> leaves 5 (min_stock = 5), triggers low_stock alert
        $this->actingAs($this->staf)->post(route('outbound.process', $outbound), [
            'items' => [
                $line->id => ['location_id' => $this->locA1->id, 'issue_qty' => 9],
            ],
        ])->assertRedirect(route('outbound.show', $outbound));

        $outbound->refresh();
        $this->assertSame(OutboundTransaction::STATUS_COMPLETED, $outbound->status);
        $this->assertSame(5.0, (float) ItemStock::query()->where('location_id', $this->locA1->id)->value('quantity'));

        $lowStockNotifsForStaf = Notification::query()
            ->where('type', 'low_stock')
            ->where('user_id', $this->staf->id)
            ->count();
        $this->assertSame(1, $lowStockNotifsForStaf);

        // Second outbound on same day must NOT duplicate low_stock notification (PRD 2D #6)
        $this->actingAs($this->staf)->post(route('outbound.store'), [
            'date' => '2026-12-16',
            'destination' => 'Divisi Tambahan',
            'warehouse_id' => $this->whA->id,
            'items' => [
                ['item_id' => $this->item->id, 'requested_qty' => 1],
            ],
        ])->assertRedirect();
        $secondOutbound = OutboundTransaction::query()->latest('id')->firstOrFail();
        $this->actingAs($this->manajer)->post(route('outbound.approve', $secondOutbound))->assertRedirect();
        $secondLine = $secondOutbound->items()->firstOrFail();
        $this->actingAs($this->staf)->post(route('outbound.process', $secondOutbound), [
            'items' => [
                $secondLine->id => ['location_id' => $this->locA1->id, 'issue_qty' => 1],
            ],
        ])->assertRedirect();

        $this->assertSame(
            1,
            Notification::query()->where('type', 'low_stock')->where('user_id', $this->staf->id)->count()
        );
    }

    public function test_allow_negative_stock_setting_permits_negative_issue_when_enabled(): void
    {
        ItemStock::query()->create([
            'item_id' => $this->item->id,
            'warehouse_id' => $this->whA->id,
            'location_id' => $this->locA1->id,
            'quantity' => 2,
        ]);

        AppSetting::query()->updateOrCreate(
            ['key' => 'allow_negative_stock'],
            ['value' => '1', 'group' => 'inventory']
        );

        $this->actingAs($this->staf)->post(route('outbound.store'), [
            'date' => '2026-12-16',
            'destination' => 'Urgent Dispatch',
            'warehouse_id' => $this->whA->id,
            'items' => [
                ['item_id' => $this->item->id, 'location_id' => $this->locA1->id, 'requested_qty' => 5],
            ],
        ])->assertRedirect();

        $outbound = OutboundTransaction::query()->firstOrFail();
        $line = $outbound->items()->firstOrFail();

        $this->actingAs($this->manajer)->post(route('outbound.approve', $outbound))->assertRedirect();
        $this->actingAs($this->staf)->post(route('outbound.process', $outbound), [
            'items' => [
                $line->id => ['location_id' => $this->locA1->id, 'issue_qty' => 5],
            ],
        ])->assertRedirect(route('outbound.show', $outbound));

        $this->assertSame(-3.0, (float) ItemStock::query()->where('location_id', $this->locA1->id)->value('quantity'));
    }

    public function test_stock_transfer_is_atomic_and_records_dual_ledger_entries(): void
    {
        ItemStock::query()->create([
            'item_id' => $this->item->id,
            'warehouse_id' => $this->whA->id,
            'location_id' => $this->locA1->id,
            'quantity' => 30,
        ]);

        // Same location rejected
        $this->actingAs($this->staf)->post(route('transfers.store'), [
            'date' => '2026-12-16',
            'from_warehouse_id' => $this->whA->id,
            'to_warehouse_id' => $this->whA->id,
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'from_location_id' => $this->locA1->id,
                    'to_location_id' => $this->locA1->id,
                    'quantity' => 5,
                ],
            ],
        ])->assertSessionHasErrors('items.0.to_location_id');

        // Exceeding source stock blocked atomically
        $this->actingAs($this->staf)->post(route('transfers.store'), [
            'date' => '2026-12-16',
            'from_warehouse_id' => $this->whA->id,
            'to_warehouse_id' => $this->whB->id,
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'from_location_id' => $this->locA1->id,
                    'to_location_id' => $this->locB1->id,
                    'quantity' => 50,
                ],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertSame(0, StockTransfer::query()->count());
        $this->assertSame(30.0, (float) ItemStock::query()->where('location_id', $this->locA1->id)->value('quantity'));

        // Valid transfer 12 units WH-A LOC-A1 -> WH-B LOC-B1
        $this->actingAs($this->staf)->post(route('transfers.store'), [
            'date' => '2026-12-16',
            'from_warehouse_id' => $this->whA->id,
            'to_warehouse_id' => $this->whB->id,
            'notes' => 'Rebalancing cabang',
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'from_location_id' => $this->locA1->id,
                    'to_location_id' => $this->locB1->id,
                    'quantity' => 12,
                ],
            ],
        ])->assertRedirect();

        $transfer = StockTransfer::query()->firstOrFail();
        $this->assertSame(18.0, (float) ItemStock::query()->where('location_id', $this->locA1->id)->value('quantity'));
        $this->assertSame(12.0, (float) ItemStock::query()->where('location_id', $this->locB1->id)->value('quantity'));

        $this->assertDatabaseHas('stock_ledgers', [
            'document_number' => $transfer->document_number,
            'location_id' => $this->locA1->id,
            'type' => StockLedger::TYPE_TRANSFER,
            'qty_out' => 12,
            'balance_after' => 18,
        ]);

        $this->assertDatabaseHas('stock_ledgers', [
            'document_number' => $transfer->document_number,
            'location_id' => $this->locB1->id,
            'type' => StockLedger::TYPE_TRANSFER,
            'qty_in' => 12,
            'balance_after' => 12,
        ]);

        $this->actingAs($this->staf)->get(route('transfers.show', $transfer))->assertOk()->assertSee($transfer->document_number);
        $this->actingAs($this->staf)->get(route('stock-ledgers.index'))->assertOk()->assertSee($transfer->document_number);
    }

    public function test_stock_opname_snapshot_validation_submission_and_manager_approval_adjustment(): void
    {
        ItemStock::query()->create([
            'item_id' => $this->item->id,
            'warehouse_id' => $this->whA->id,
            'location_id' => $this->locA1->id,
            'quantity' => 25,
        ]);

        // Create session -> snapshot frozen at 25
        $this->actingAs($this->staf)->post(route('stock-opnames.store'), [
            'opname_date' => '2026-12-16',
            'warehouse_id' => $this->whA->id,
            'notes' => 'Audit bulanan Desember',
        ])->assertRedirect();

        $opname = StockOpname::query()->firstOrFail();
        $line = $opname->items()->firstOrFail();
        $this->assertSame(StockOpname::STATUS_DRAFT, $opname->status);
        $this->assertSame(25.0, (float) $line->system_qty);

        // Update physical_qty to 21 WITHOUT reason -> submit must fail
        $this->actingAs($this->staf)->put(route('stock-opnames.update', $opname), [
            'items' => [
                $line->id => ['physical_qty' => 21, 'reason' => ''],
            ],
        ])->assertRedirect(route('stock-opnames.show', $opname));

        $this->actingAs($this->staf)->post(route('stock-opnames.submit', $opname))
            ->assertSessionHasErrors('items');

        // Fill variance reason and also test adding an extra item/location line (locA2)
        $this->actingAs($this->staf)->put(route('stock-opnames.update', $opname), [
            'items' => [
                $line->id => ['physical_qty' => 21, 'reason' => '4 unit rusak ditemukan di rak'],
            ],
            'add_item_id' => $this->item->id,
            'add_location_id' => $this->locA2->id,
        ])->assertRedirect(route('stock-opnames.show', $opname));

        $line->refresh();
        $this->assertSame(-4.0, (float) $line->difference_qty);
        $this->assertSame(2, $opname->items()->count());

        // Submit opname
        $this->actingAs($this->staf)->post(route('stock-opnames.submit', $opname))
            ->assertRedirect(route('stock-opnames.show', $opname));

        $opname->refresh();
        $this->assertSame(StockOpname::STATUS_SUBMITTED, $opname->status);

        // Staf cannot approve
        $this->actingAs($this->staf)->post(route('stock-opnames.approve', $opname))->assertForbidden();

        // Manajer approves -> stock updated to 21 & ADJUSTMENT ledger written
        $this->actingAs($this->manajer)->post(route('stock-opnames.approve', $opname))
            ->assertRedirect(route('stock-opnames.show', $opname));

        $opname->refresh();
        $this->assertSame(StockOpname::STATUS_APPROVED, $opname->status);
        $this->assertSame(21.0, (float) ItemStock::query()->where('location_id', $this->locA1->id)->value('quantity'));

        $this->assertDatabaseHas('stock_ledgers', [
            'document_number' => $opname->document_number,
            'location_id' => $this->locA1->id,
            'type' => StockLedger::TYPE_ADJUSTMENT,
            'qty_out' => 4,
            'balance_after' => 21,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => AuditLog::ACTION_APPROVE,
            'module' => 'stock_opnames',
            'record_id' => $opname->id,
        ]);

        $this->actingAs($this->manajer)->get(route('stock-opnames.show', $opname))->assertOk()->assertSee($opname->document_number);
    }
}
