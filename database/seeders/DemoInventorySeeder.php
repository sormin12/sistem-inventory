<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\InboundTransaction;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\Notification;
use App\Models\OutboundTransaction;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DocumentNumberService;
use App\Services\InventoryStockService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DemoInventorySeeder extends Seeder
{
    public function run(): void
    {
        // Guard against duplicate execution if demo data already exists.
        if (Item::query()->where('sku_code', 'SKU-NET-001')->exists()) {
            return;
        }

        $superAdmin = User::query()->where('email', 'superadmin@inventory.test')->firstOrFail();
        $manajer = User::query()->where('email', 'manajer@inventory.test')->firstOrFail();
        $staf = User::query()->where('email', 'staf@inventory.test')->firstOrFail();
        $auditor = User::query()->where('email', 'auditor@inventory.test')->firstOrFail();

        $docNumbers = app(DocumentNumberService::class);
        $stockService = app(InventoryStockService::class);

        // Extra unit for packaging rolls
        Unit::query()->updateOrCreate(
            ['abbreviation' => 'roll'],
            ['name' => 'Roll', 'is_active' => true]
        );

        $unitMap = Unit::query()->pluck('id', 'abbreviation');

        // 1. Hierarchical Categories
        $catElk = Category::query()->create(['code' => 'ELK', 'name' => 'Perangkat Elektronik & IT', 'is_active' => true]);
        $catNet = Category::query()->create(['parent_id' => $catElk->id, 'code' => 'ELK-NET', 'name' => 'Jaringan & Konektivitas', 'is_active' => true]);
        $catPos = Category::query()->create(['parent_id' => $catElk->id, 'code' => 'ELK-POS', 'name' => 'Perangkat Kasir & Barcode', 'is_active' => true]);

        $catKms = Category::query()->create(['code' => 'KMS', 'name' => 'Kemasan & Pengiriman', 'is_active' => true]);
        $catBox = Category::query()->create(['parent_id' => $catKms->id, 'code' => 'KMS-BOX', 'name' => 'Kardus & Box', 'is_active' => true]);
        $catLbl = Category::query()->create(['parent_id' => $catKms->id, 'code' => 'KMS-LBL', 'name' => 'Label & Lakban', 'is_active' => true]);

        $catAtk = Category::query()->create(['code' => 'ATK', 'name' => 'Perlengkapan Kantor', 'is_active' => true]);
        $catBbk = Category::query()->create(['code' => 'BBK', 'name' => 'Bahan Pendukung & Cairan', 'is_active' => true]);

        // 2. Suppliers
        $supTech = Supplier::query()->create([
            'code' => 'SUP-001',
            'name' => 'PT Nusantara Perangkat Teknologi',
            'contact_person' => 'Budi Santoso',
            'phone' => '021-5550142',
            'email' => 'sales@nusantaratech.co.id',
            'address' => 'Jl. Mangga Dua Raya No. 18, Jakarta Pusat',
            'notes' => 'Pemasok utama perangkat jaringan dan POS bergaransi resmi.',
            'is_active' => true,
        ]);

        $supKms = Supplier::query()->create([
            'code' => 'SUP-002',
            'name' => 'CV Kemasan Jaya Mandiri',
            'contact_person' => 'Rina Kartika',
            'phone' => '021-8890411',
            'email' => 'order@kemasanjaya.id',
            'address' => 'Kawasan Industri Jababeka Blok C-12, Bekasi',
            'notes' => 'Pengiriman rutin material kemasan setiap minggu.',
            'is_active' => true,
        ]);

        $supKim = Supplier::query()->create([
            'code' => 'SUP-003',
            'name' => 'PT Logistik Kimia Sejahtera',
            'contact_person' => 'Agus Setiawan',
            'phone' => '022-7312904',
            'email' => 'procurement@kimiasejahtera.co.id',
            'address' => 'Jl. Soekarno-Hatta No. 412, Bandung',
            'notes' => 'Pemasok cairan pembersih dan perawatan mesin.',
            'is_active' => true,
        ]);

        // 3. Warehouses & Locations
        $whPusat = Warehouse::query()->create([
            'code' => 'GDG-PST',
            'name' => 'Gudang Pusat Jakarta',
            'address' => 'Jl. Cakung Cilincing Km. 4, Jakarta Timur',
            'is_active' => true,
        ]);

        $whSurabaya = Warehouse::query()->create([
            'code' => 'GDG-SBY',
            'name' => 'Gudang Cabang Surabaya',
            'address' => 'Jl. Rungkut Industri III No. 25, Surabaya',
            'is_active' => true,
        ]);

        $locPstA1 = Location::query()->create(['warehouse_id' => $whPusat->id, 'code' => 'PST-A1-01', 'rack_zone' => 'Zona A - Elektronik', 'bin_position' => 'Rak A1 / Bin 01', 'capacity' => 500, 'is_active' => true]);
        $locPstA2 = Location::query()->create(['warehouse_id' => $whPusat->id, 'code' => 'PST-A1-02', 'rack_zone' => 'Zona A - Elektronik', 'bin_position' => 'Rak A1 / Bin 02', 'capacity' => 500, 'is_active' => true]);
        $locPstB1 = Location::query()->create(['warehouse_id' => $whPusat->id, 'code' => 'PST-B1-01', 'rack_zone' => 'Zona B - Kemasan', 'bin_position' => 'Rak B1 / Bin 01', 'capacity' => 1000, 'is_active' => true]);

        $locSbyA1 = Location::query()->create(['warehouse_id' => $whSurabaya->id, 'code' => 'SBY-A1-01', 'rack_zone' => 'Zona A - Distribusi', 'bin_position' => 'Rak A1 / Bin 01', 'capacity' => 400, 'is_active' => true]);
        $locSbyC1 = Location::query()->create(['warehouse_id' => $whSurabaya->id, 'code' => 'SBY-C1-01', 'rack_zone' => 'Zona C - Bahan Cair', 'bin_position' => 'Rak C1 / Bin 01', 'capacity' => 300, 'is_active' => true]);

        // 4. Master Items (10 realistic SKUs)
        $itemNet1 = Item::query()->create([
            'sku_code' => 'SKU-NET-001',
            'name' => 'Router MikroTik Gigabit hEX',
            'category_id' => $catNet->id,
            'unit_id' => $unitMap['unit'],
            'purchase_price' => 850000,
            'selling_price' => 1150000,
            'min_stock' => 5,
            'description' => 'Router Ethernet 5 port Gigabit untuk kebutuhan jaringan kantor cabang.',
            'is_active' => true,
        ]);

        $itemNet2 = Item::query()->create([
            'sku_code' => 'SKU-NET-002',
            'name' => 'Access Point Wi-Fi 6 Dual Band',
            'category_id' => $catNet->id,
            'unit_id' => $unitMap['unit'],
            'purchase_price' => 1450000,
            'selling_price' => 1890000,
            'min_stock' => 6,
            'description' => 'Perangkat wireless indoor Wi-Fi 6 berkapasitas tinggi.',
            'is_active' => true,
        ]);

        $itemPos1 = Item::query()->create([
            'sku_code' => 'SKU-POS-001',
            'name' => 'Barcode Scanner Wireless 2D',
            'category_id' => $catPos->id,
            'unit_id' => $unitMap['unit'],
            'purchase_price' => 520000,
            'selling_price' => 740000,
            'min_stock' => 5,
            'description' => 'Pemindai barcode 1D/2D nirkabel dengan dongle USB.',
            'is_active' => true,
        ]);

        $itemPos2 = Item::query()->create([
            'sku_code' => 'SKU-POS-002',
            'name' => 'Printer Struk Thermal 80mm USB',
            'category_id' => $catPos->id,
            'unit_id' => $unitMap['unit'],
            'purchase_price' => 680000,
            'selling_price' => 920000,
            'min_stock' => 8,
            'description' => 'Printer kasir thermal berkecepatan cetak tinggi dengan auto-cutter.',
            'is_active' => true,
        ]);

        $itemPos3 = Item::query()->create([
            'sku_code' => 'SKU-POS-003',
            'name' => 'Laci Kasir Besi 5 Slot',
            'category_id' => $catPos->id,
            'unit_id' => $unitMap['unit'],
            'purchase_price' => 490000,
            'selling_price' => 650000,
            'min_stock' => 4,
            'description' => 'Cash drawer baja dengan koneksi RJ-11 ke printer kasir.',
            'is_active' => true,
        ]);

        $itemBox1 = Item::query()->create([
            'sku_code' => 'SKU-BOX-001',
            'name' => 'Kardus Packing E-Commerce 30x20x15 cm',
            'category_id' => $catBox->id,
            'unit_id' => $unitMap['pcs'],
            'purchase_price' => 4500,
            'selling_price' => 6500,
            'min_stock' => 100,
            'description' => 'Kardus single wall B-flute untuk pengiriman paket standar.',
            'is_active' => true,
        ]);

        $itemLbl1 = Item::query()->create([
            'sku_code' => 'SKU-LBL-001',
            'name' => 'Kertas Label Thermal 100x150 mm',
            'category_id' => $catLbl->id,
            'unit_id' => $unitMap['roll'],
            'purchase_price' => 28000,
            'selling_price' => 42000,
            'min_stock' => 25,
            'description' => 'Stiker resi pengiriman isi 500 lembar per roll.',
            'is_active' => true,
        ]);

        $itemLbl2 = Item::query()->create([
            'sku_code' => 'SKU-LBL-002',
            'name' => 'Lakban Bening OPP 48mm x 90y',
            'category_id' => $catLbl->id,
            'unit_id' => $unitMap['box'],
            'purchase_price' => 195000,
            'selling_price' => 250000,
            'min_stock' => 10,
            'description' => '1 box berisi 24 roll lakban bening daya rekat kuat.',
            'is_active' => true,
        ]);

        $itemAtk1 = Item::query()->create([
            'sku_code' => 'SKU-ATK-001',
            'name' => 'Kertas HVS A4 80gr',
            'category_id' => $catAtk->id,
            'unit_id' => $unitMap['box'],
            'purchase_price' => 240000,
            'selling_price' => 295000,
            'min_stock' => 10,
            'description' => '1 box berisi 5 rim kertas A4 80 gram untuk administrasi gudang.',
            'is_active' => true,
        ]);

        $itemBbk1 = Item::query()->create([
            'sku_code' => 'SKU-BBK-001',
            'name' => 'Cairan Pembersih Head Printer',
            'category_id' => $catBbk->id,
            'unit_id' => $unitMap['liter'],
            'purchase_price' => 95000,
            'selling_price' => 140000,
            'min_stock' => 12,
            'description' => 'Larutan pembersih khusus komponen head printer thermal.',
            'is_active' => true,
        ]);

        $baseNow = CarbonImmutable::now('Asia/Jakarta');

        $setClock = static function (CarbonImmutable $dt): void {
            Carbon::setTestNow($dt->toMutable());
            CarbonImmutable::setTestNow($dt);
        };

        try {
            // Day -9: Finalized Inbound Electronics at Pusat
            $setClock($baseNow->subDays(9)->setTime(9, 30));
            $in1 = InboundTransaction::query()->create([
                'document_number' => $docNumbers->generate('inbound_number_format', 'IN/{YYYY}{MM}/{SEQ}', 'inbound_transactions', now('Asia/Jakarta')),
                'date' => now('Asia/Jakarta')->toDateString(),
                'supplier_id' => $supTech->id,
                'warehouse_id' => $whPusat->id,
                'reference_no' => 'SJ-NPT-20261201',
                'status' => InboundTransaction::STATUS_DRAFT,
                'notes' => 'Pengadaan awal perangkat jaringan & kasir kuartal IV.',
                'created_by' => $staf->id,
            ]);
            $in1->items()->createMany([
                ['item_id' => $itemNet1->id, 'location_id' => $locPstA1->id, 'quantity' => 20, 'notes' => 'Batch segel pabrik'],
                ['item_id' => $itemNet2->id, 'location_id' => $locPstA1->id, 'quantity' => 8, 'notes' => 'Garansi distributor 2 tahun'],
                ['item_id' => $itemPos1->id, 'location_id' => $locPstA2->id, 'quantity' => 18, 'notes' => null],
                ['item_id' => $itemPos2->id, 'location_id' => $locPstA2->id, 'quantity' => 12, 'notes' => null],
                ['item_id' => $itemPos3->id, 'location_id' => $locPstA2->id, 'quantity' => 4, 'notes' => null],
            ]);
            $stockService->finalizeInbound($in1, $staf->id);

            // Day -8: Finalized Inbound Packaging & ATK at Pusat
            $setClock($baseNow->subDays(8)->setTime(11, 15));
            $in2 = InboundTransaction::query()->create([
                'document_number' => $docNumbers->generate('inbound_number_format', 'IN/{YYYY}{MM}/{SEQ}', 'inbound_transactions', now('Asia/Jakarta')),
                'date' => now('Asia/Jakarta')->toDateString(),
                'supplier_id' => $supKms->id,
                'warehouse_id' => $whPusat->id,
                'reference_no' => 'SJ-KJM-8841',
                'status' => InboundTransaction::STATUS_DRAFT,
                'notes' => 'Stok kemasan dan label pengiriman bulanan.',
                'created_by' => $staf->id,
            ]);
            $in2->items()->createMany([
                ['item_id' => $itemBox1->id, 'location_id' => $locPstB1->id, 'quantity' => 320, 'notes' => null],
                ['item_id' => $itemLbl1->id, 'location_id' => $locPstB1->id, 'quantity' => 35, 'notes' => null],
                ['item_id' => $itemLbl2->id, 'location_id' => $locPstB1->id, 'quantity' => 30, 'notes' => null],
                ['item_id' => $itemAtk1->id, 'location_id' => $locPstB1->id, 'quantity' => 20, 'notes' => null],
            ]);
            $stockService->finalizeInbound($in2, $staf->id);

            // Day -7: Finalized Inbound + Reversal (REV-...) demonstration
            $setClock($baseNow->subDays(7)->setTime(10, 0));
            $inRevSource = InboundTransaction::query()->create([
                'document_number' => $docNumbers->generate('inbound_number_format', 'IN/{YYYY}{MM}/{SEQ}', 'inbound_transactions', now('Asia/Jakarta')),
                'date' => now('Asia/Jakarta')->toDateString(),
                'supplier_id' => $supTech->id,
                'warehouse_id' => $whPusat->id,
                'reference_no' => 'SJ-ERR-009',
                'status' => InboundTransaction::STATUS_DRAFT,
                'notes' => 'Input ganda surat jalan untuk demonstrasi pembatalan.',
                'created_by' => $staf->id,
            ]);
            $inRevSource->items()->create([
                'item_id' => $itemPos3->id,
                'location_id' => $locPstA2->id,
                'quantity' => 4,
                'notes' => 'Kesalahan input ganda',
            ]);
            $stockService->finalizeInbound($inRevSource, $staf->id);
            $setClock($baseNow->subDays(7)->setTime(14, 20));
            $stockService->reverseInbound($inRevSource->fresh(), $staf->id);

            // Day -6: Finalized Inbound at Cabang Surabaya
            $setClock($baseNow->subDays(6)->setTime(13, 45));
            $inSby = InboundTransaction::query()->create([
                'document_number' => $docNumbers->generate('inbound_number_format', 'IN/{YYYY}{MM}/{SEQ}', 'inbound_transactions', now('Asia/Jakarta')),
                'date' => now('Asia/Jakarta')->toDateString(),
                'supplier_id' => $supKim->id,
                'warehouse_id' => $whSurabaya->id,
                'reference_no' => 'SJ-LKS-312',
                'status' => InboundTransaction::STATUS_DRAFT,
                'notes' => 'Penerimaan bahan cairan dan kardus cadangan di Gudang Surabaya.',
                'created_by' => $staf->id,
            ]);
            $inSby->items()->createMany([
                ['item_id' => $itemBbk1->id, 'location_id' => $locSbyC1->id, 'quantity' => 15, 'notes' => 'Simpan terpisah dari elektronik'],
                ['item_id' => $itemBox1->id, 'location_id' => $locSbyA1->id, 'quantity' => 100, 'notes' => null],
            ]);
            $stockService->finalizeInbound($inSby, $staf->id);

            // Day -5: Atomic Inter-Warehouse Transfer Pusat -> Surabaya
            $setClock($baseNow->subDays(5)->setTime(15, 10));
            $stockService->executeTransfer(
                [
                    'date' => now('Asia/Jakarta')->toDateString(),
                    'from_warehouse_id' => $whPusat->id,
                    'to_warehouse_id' => $whSurabaya->id,
                    'notes' => 'Penyeimbangan stok perangkat operasional untuk cabang Surabaya.',
                ],
                [
                    ['item_id' => $itemNet1->id, 'from_location_id' => $locPstA1->id, 'to_location_id' => $locSbyA1->id, 'quantity' => 5, 'notes' => 'Alokasi cabang'],
                    ['item_id' => $itemPos1->id, 'from_location_id' => $locPstA2->id, 'to_location_id' => $locSbyA1->id, 'quantity' => 4, 'notes' => 'Alokasi cabang'],
                ],
                $staf->id
            );

            // Day -4: Completed Outbound (creates Stok Kritis & Stok Habis states)
            $setClock($baseNow->subDays(4)->setTime(10, 40));
            $out1 = OutboundTransaction::query()->create([
                'document_number' => $docNumbers->generate('outbound_number_format', 'OUT/{YYYY}{MM}/{SEQ}', 'outbound_transactions', now('Asia/Jakarta')),
                'date' => now('Asia/Jakarta')->toDateString(),
                'destination' => 'Instalasi Outlet Ritel Jakarta Selatan',
                'warehouse_id' => $whPusat->id,
                'status' => OutboundTransaction::STATUS_APPROVED,
                'requested_by' => $staf->id,
                'approved_by' => $manajer->id,
                'approved_at' => now()->addMinutes(20),
                'notes' => 'Kebutuhan pembukaan 2 gerai baru.',
            ]);
            $lNet2 = $out1->items()->create(['item_id' => $itemNet2->id, 'location_id' => $locPstA1->id, 'requested_qty' => 4, 'fulfilled_qty' => 0]);
            $lPos2 = $out1->items()->create(['item_id' => $itemPos2->id, 'location_id' => $locPstA2->id, 'requested_qty' => 6, 'fulfilled_qty' => 0]);
            $lPos3 = $out1->items()->create(['item_id' => $itemPos3->id, 'location_id' => $locPstA2->id, 'requested_qty' => 4, 'fulfilled_qty' => 0]);
            $setClock($baseNow->subDays(4)->setTime(11, 30));
            $stockService->processOutbound($out1, [
                $lNet2->id => ['location_id' => $locPstA1->id, 'issue_qty' => 4],
                $lPos2->id => ['location_id' => $locPstA2->id, 'issue_qty' => 6],
                $lPos3->id => ['location_id' => $locPstA2->id, 'issue_qty' => 4],
            ], $staf->id);

            // Day -3: Restock Inbound + Outbound Packaging Fulfillment
            $setClock($baseNow->subDays(3)->setTime(9, 15));
            $inRestock = InboundTransaction::query()->create([
                'document_number' => $docNumbers->generate('inbound_number_format', 'IN/{YYYY}{MM}/{SEQ}', 'inbound_transactions', now('Asia/Jakarta')),
                'date' => now('Asia/Jakarta')->toDateString(),
                'supplier_id' => $supTech->id,
                'warehouse_id' => $whPusat->id,
                'reference_no' => 'SJ-NPT-20261209',
                'status' => InboundTransaction::STATUS_DRAFT,
                'notes' => 'Tambahan unit router untuk stok cadangan pusat.',
                'created_by' => $staf->id,
            ]);
            $inRestock->items()->create(['item_id' => $itemNet1->id, 'location_id' => $locPstA1->id, 'quantity' => 3]);
            $stockService->finalizeInbound($inRestock, $staf->id);

            $setClock($baseNow->subDays(3)->setTime(16, 0));
            $out2 = OutboundTransaction::query()->create([
                'document_number' => $docNumbers->generate('outbound_number_format', 'OUT/{YYYY}{MM}/{SEQ}', 'outbound_transactions', now('Asia/Jakarta')),
                'date' => now('Asia/Jakarta')->toDateString(),
                'destination' => 'Divisi Fulfillment & Pengiriman Harian',
                'warehouse_id' => $whPusat->id,
                'status' => OutboundTransaction::STATUS_APPROVED,
                'requested_by' => $staf->id,
                'approved_by' => $manajer->id,
                'approved_at' => now()->subMinutes(30),
                'notes' => 'Pengambilan material packing mingguan.',
            ]);
            $lBox1 = $out2->items()->create(['item_id' => $itemBox1->id, 'location_id' => $locPstB1->id, 'requested_qty' => 170, 'fulfilled_qty' => 0]);
            $lLbl1 = $out2->items()->create(['item_id' => $itemLbl1->id, 'location_id' => $locPstB1->id, 'requested_qty' => 20, 'fulfilled_qty' => 0]);
            $lLbl2 = $out2->items()->create(['item_id' => $itemLbl2->id, 'location_id' => $locPstB1->id, 'requested_qty' => 8, 'fulfilled_qty' => 0]);
            $lAtk1 = $out2->items()->create(['item_id' => $itemAtk1->id, 'location_id' => $locPstB1->id, 'requested_qty' => 4, 'fulfilled_qty' => 0]);
            $stockService->processOutbound($out2, [
                $lBox1->id => ['location_id' => $locPstB1->id, 'issue_qty' => 170],
                $lLbl1->id => ['location_id' => $locPstB1->id, 'issue_qty' => 20],
                $lLbl2->id => ['location_id' => $locPstB1->id, 'issue_qty' => 8],
                $lAtk1->id => ['location_id' => $locPstB1->id, 'issue_qty' => 4],
            ], $staf->id);

            // Day -2: Partial Outbound in Surabaya + Approved Stock Opname in Pusat
            $setClock($baseNow->subDays(2)->setTime(11, 20));
            $outPartial = OutboundTransaction::query()->create([
                'document_number' => $docNumbers->generate('outbound_number_format', 'OUT/{YYYY}{MM}/{SEQ}', 'outbound_transactions', now('Asia/Jakarta')),
                'date' => now('Asia/Jakarta')->toDateString(),
                'destination' => 'Tim Teknisi Pemeliharaan Cabang Timur',
                'warehouse_id' => $whSurabaya->id,
                'status' => OutboundTransaction::STATUS_APPROVED,
                'requested_by' => $staf->id,
                'approved_by' => $manajer->id,
                'approved_at' => now()->subMinutes(15),
                'notes' => 'Dikirim bertahap sesuai jadwal kunjungan cabang.',
            ]);
            $lBbk1 = $outPartial->items()->create(['item_id' => $itemBbk1->id, 'location_id' => $locSbyC1->id, 'requested_qty' => 10, 'fulfilled_qty' => 0]);
            $stockService->processOutbound($outPartial, [
                $lBbk1->id => ['location_id' => $locSbyC1->id, 'issue_qty' => 7],
            ], $staf->id);

            $setClock($baseNow->subDays(2)->setTime(15, 30));
            $opnApproved = StockOpname::query()->create([
                'document_number' => $docNumbers->generate('opname_number_format', 'OPN/{YYYY}{MM}/{SEQ}', 'stock_opnames', now('Asia/Jakarta')),
                'warehouse_id' => $whPusat->id,
                'location_id' => $locPstA1->id,
                'opname_date' => now('Asia/Jakarta')->toDateString(),
                'status' => StockOpname::STATUS_SUBMITTED,
                'notes' => 'Opname berkala rak elektronik PST-A1-01.',
                'created_by' => $staf->id,
            ]);
            $net1Qty = (float) ItemStock::query()->where('item_id', $itemNet1->id)->where('location_id', $locPstA1->id)->value('quantity');
            $net2Qty = (float) ItemStock::query()->where('item_id', $itemNet2->id)->where('location_id', $locPstA1->id)->value('quantity');
            $opnApproved->items()->createMany([
                [
                    'item_id' => $itemNet1->id,
                    'location_id' => $locPstA1->id,
                    'system_qty' => $net1Qty,
                    'physical_qty' => $net1Qty - 1,
                    'difference_qty' => -1,
                    'reason' => '1 unit dipindahkan ke unit demo QC.',
                ],
                [
                    'item_id' => $itemNet2->id,
                    'location_id' => $locPstA1->id,
                    'system_qty' => $net2Qty,
                    'physical_qty' => $net2Qty,
                    'difference_qty' => 0,
                    'reason' => null,
                ],
            ]);
            $stockService->approveStockOpname($opnApproved, $manajer->id);

            // Day -1: Draft Inbound, Rejected Outbound, and Submitted Stock Opname awaiting approval
            $setClock($baseNow->subDays(1)->setTime(10, 15));
            $inDraft = InboundTransaction::query()->create([
                'document_number' => $docNumbers->generate('inbound_number_format', 'IN/{YYYY}{MM}/{SEQ}', 'inbound_transactions', now('Asia/Jakarta')),
                'date' => now('Asia/Jakarta')->toDateString(),
                'supplier_id' => $supTech->id,
                'warehouse_id' => $whPusat->id,
                'reference_no' => 'PO-DRAFT-442',
                'status' => InboundTransaction::STATUS_DRAFT,
                'notes' => 'Menunggu pemeriksaan fisik laci kasir yang baru tiba.',
                'created_by' => $staf->id,
            ]);
            $inDraft->items()->create([
                'item_id' => $itemPos3->id,
                'location_id' => $locPstA2->id,
                'quantity' => 10,
                'notes' => 'Draft belum difinalisasi',
            ]);

            $setClock($baseNow->subDays(1)->setTime(13, 0));
            $outRejected = OutboundTransaction::query()->create([
                'document_number' => $docNumbers->generate('outbound_number_format', 'OUT/{YYYY}{MM}/{SEQ}', 'outbound_transactions', now('Asia/Jakarta')),
                'date' => now('Asia/Jakarta')->toDateString(),
                'destination' => 'Peminjaman Event Pameran',
                'warehouse_id' => $whPusat->id,
                'status' => OutboundTransaction::STATUS_REJECTED,
                'requested_by' => $staf->id,
                'approved_by' => $manajer->id,
                'approved_at' => now()->addMinutes(25),
                'rejection_reason' => 'Stok Access Point sedang menipis; ditahan untuk kebutuhan instalasi pelanggan prioritas.',
                'notes' => 'Permintaan unit cadangan pameran.',
            ]);
            $outRejected->items()->create([
                'item_id' => $itemNet2->id,
                'location_id' => $locPstA1->id,
                'requested_qty' => 2,
                'fulfilled_qty' => 0,
            ]);

            $setClock($baseNow->subDays(1)->setTime(16, 40));
            $opnSubmitted = StockOpname::query()->create([
                'document_number' => $docNumbers->generate('opname_number_format', 'OPN/{YYYY}{MM}/{SEQ}', 'stock_opnames', now('Asia/Jakarta')),
                'warehouse_id' => $whPusat->id,
                'location_id' => $locPstB1->id,
                'opname_date' => now('Asia/Jakarta')->toDateString(),
                'status' => StockOpname::STATUS_SUBMITTED,
                'notes' => 'Opname akhir minggu Zona B siap ditinjau Manajer.',
                'created_by' => $staf->id,
            ]);
            $lbl1Qty = (float) ItemStock::query()->where('item_id', $itemLbl1->id)->where('location_id', $locPstB1->id)->value('quantity');
            $box1Qty = (float) ItemStock::query()->where('item_id', $itemBox1->id)->where('location_id', $locPstB1->id)->value('quantity');
            $opnSubmitted->items()->createMany([
                [
                    'item_id' => $itemLbl1->id,
                    'location_id' => $locPstB1->id,
                    'system_qty' => $lbl1Qty,
                    'physical_qty' => max(0, $lbl1Qty - 2),
                    'difference_qty' => -2,
                    'reason' => '2 roll label tergores dan tidak layak pakai.',
                ],
                [
                    'item_id' => $itemBox1->id,
                    'location_id' => $locPstB1->id,
                    'system_qty' => $box1Qty,
                    'physical_qty' => $box1Qty,
                    'difference_qty' => 0,
                    'reason' => null,
                ],
            ]);

            // Today: Pending Outbound Request awaiting Manajer approval
            $setClock($baseNow->setTime(9, 15));
            $outPending = OutboundTransaction::query()->create([
                'document_number' => $docNumbers->generate('outbound_number_format', 'OUT/{YYYY}{MM}/{SEQ}', 'outbound_transactions', now('Asia/Jakarta')),
                'date' => now('Asia/Jakarta')->toDateString(),
                'destination' => 'Tim Pengiriman Regional Jawa Barat',
                'warehouse_id' => $whPusat->id,
                'status' => OutboundTransaction::STATUS_PENDING,
                'requested_by' => $staf->id,
                'notes' => 'Dibutuhkan segera untuk pengiriman paket akhir pekan.',
            ]);
            $outPending->items()->create([
                'item_id' => $itemBox1->id,
                'location_id' => $locPstB1->id,
                'requested_qty' => 25,
                'fulfilled_qty' => 0,
            ]);

            Notification::query()->create([
                'user_id' => $manajer->id,
                'type' => 'outbound_pending',
                'title' => 'Permintaan Barang Keluar Baru',
                'message' => "Dokumen {$outPending->document_number} tujuan {$outPending->destination} menunggu persetujuan.",
                'data' => [
                    'outbound_transaction_id' => $outPending->id,
                    'document_number' => $outPending->document_number,
                ],
            ]);

            Notification::query()->create([
                'user_id' => $manajer->id,
                'type' => 'stock_opname_submitted',
                'title' => 'Stock Opname Menunggu Persetujuan',
                'message' => "Sesi stock opname {$opnSubmitted->document_number} siap ditinjau dan disetujui.",
                'data' => [
                    'stock_opname_id' => $opnSubmitted->id,
                    'document_number' => $opnSubmitted->document_number,
                ],
            ]);

            // Sample Login Audit Logs across the 4 roles
            foreach ([$superAdmin, $manajer, $staf, $auditor] as $demoUser) {
                AuditLog::query()->create([
                    'user_id' => $demoUser->id,
                    'action' => AuditLog::ACTION_LOGIN,
                    'module' => 'auth',
                    'record_id' => $demoUser->id,
                    'old_values' => null,
                    'new_values' => ['email' => $demoUser->email, 'role' => $demoUser->getRoleNames()->first()],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'SistemInventorySeeder/1.0',
                    'created_at' => now(),
                ]);
            }
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }
}
