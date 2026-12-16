<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\InventoryReportService;
use App\Services\XlsxExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use LogsAudit;

    public function __construct(
        private readonly InventoryReportService $reports,
        private readonly XlsxExportService $xlsx
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->reports->normalizeFilters($request->query());
        $report = $this->reports->buildReport($filters, paginate: true, perPage: 20);

        return view('reports.index', [
            'tabs' => $this->reports->availableTabs(),
            'filters' => $filters,
            'report' => $report,
            'warehouses' => Warehouse::query()->orderBy('name')->get(['id', 'code', 'name']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'code', 'name']),
            'items' => Item::query()->orderBy('name')->get(['id', 'sku_code', 'name']),
        ]);
    }

    public function export(Request $request): StreamedResponse|BinaryFileResponse|Response
    {
        $format = strtolower(trim((string) $request->query('format', 'csv')));
        if (! in_array($format, ['pdf', 'xlsx', 'csv'], true)) {
            $format = 'csv';
        }

        $filters = $this->reports->normalizeFilters($request->query());
        $report = $this->reports->buildReport($filters, paginate: false);

        $timestamp = CarbonImmutable::now('Asia/Jakarta')->format('Ymd-His');
        $baseFilename = 'laporan-'.$filters['tab'].'-'.$timestamp;

        $this->recordAudit($request, AuditLog::ACTION_EXPORT, 'reports', null, null, [
            'report_type' => $filters['tab'],
            'format' => $format,
            'filters' => $filters,
            'rows_count' => count($report['exportRows']),
        ]);

        if ($format === 'xlsx') {
            $tmpPath = $this->xlsx->generate($report['title'], $report['headings'], $report['exportRows']);

            return response()
                ->download($tmpPath, $baseFilename.'.xlsx', [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ])
                ->deleteFileAfterSend(true);
        }

        if ($format === 'pdf') {
            $organizationName = AppSetting::getValue('organization_name', 'Sistem Inventory');
            $organizationAddress = AppSetting::getValue('organization_address', '');
            $filterLabels = $this->resolveFilterLabels($filters);

            $pdf = Pdf::loadView('reports.pdf', [
                'organizationName' => $organizationName,
                'organizationAddress' => $organizationAddress,
                'title' => $report['title'],
                'summary' => $report['summary'],
                'headings' => $report['headings'],
                'rows' => $report['exportRows'],
                'filterLabels' => $filterLabels,
                'generatedBy' => $request->user()?->name ?? 'Sistem',
                'generatedAt' => CarbonImmutable::now('Asia/Jakarta')->format('d/m/Y H:i').' WIB',
            ])->setPaper('a4', 'landscape');

            return $pdf->download($baseFilename.'.pdf');
        }

        $headings = $report['headings'];
        $exportRows = $report['exportRows'];

        return response()->streamDownload(function () use ($headings, $exportRows): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // Write UTF-8 BOM so Microsoft Excel detects Indonesian characters properly.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headings);

            foreach ($exportRows as $row) {
                fputcsv($handle, array_map(static fn ($cell): string => (string) ($cell ?? ''), $row));
            }

            fclose($handle);
        }, $baseFilename.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, string>
     */
    private function resolveFilterLabels(array $filters): array
    {
        $labels = [];

        if (in_array($filters['tab'], [
            InventoryReportService::TAB_MUTATIONS,
            InventoryReportService::TAB_INBOUND,
            InventoryReportService::TAB_OUTBOUND,
        ], true)) {
            $labels['Periode'] = ($filters['date_from'] ?: 'Awal').' s.d. '.($filters['date_to'] ?: 'Sekarang');
        }

        if ($filters['warehouse_id'] !== '') {
            $wh = Warehouse::query()->find((int) $filters['warehouse_id']);
            if ($wh) {
                $labels['Gudang'] = $wh->name;
            }
        } else {
            $labels['Gudang'] = 'Semua Gudang';
        }

        if ($filters['category_id'] !== '') {
            $cat = Category::query()->find((int) $filters['category_id']);
            if ($cat) {
                $labels['Kategori'] = $cat->name;
            }
        }

        if ($filters['supplier_id'] !== '') {
            $sup = Supplier::query()->find((int) $filters['supplier_id']);
            if ($sup) {
                $labels['Supplier'] = $sup->name;
            }
        }

        if ($filters['item_id'] !== '') {
            $item = Item::query()->find((int) $filters['item_id']);
            if ($item) {
                $labels['Barang'] = $item->sku_code.' - '.$item->name;
            }
        }

        if ($filters['movement_type'] !== '') {
            $labels['Jenis Mutasi'] = $filters['movement_type'];
        }

        if ($filters['status'] !== '') {
            $labels['Status'] = strtoupper($filters['status']);
        }

        return $labels;
    }
}
