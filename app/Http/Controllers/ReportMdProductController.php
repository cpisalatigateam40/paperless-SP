<?php

namespace App\Http\Controllers;

use App\Models\ReportMdProduct;
use App\Models\DetailMdProduct;
use App\Models\PositionMdProduct;
use App\Models\DetailPackagingVerif;
use App\Models\DetailFreezPackaging;
use App\Models\Area;
use App\Models\Product;
use App\Models\MetalDetector;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Services\BestBeforeService;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\MdProductImport;
use App\Exports\MdProductTemplateExport;
use App\Exports\MdProductExport;
use Carbon\Carbon;
use App\Traits\HasBulkApproval;
use App\Traits\HasBulkPdfExport;
use App\Traits\HasSortableReport;
use App\Http\Controllers\Traits\HasAuditController;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Traits\HasExcelImport;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Concerns\GuardsLinkedSources;


class ReportMdProductController extends Controller
{
    use HasBulkApproval, HasBulkPdfExport, HasSortableReport, HasAuditController, GuardsLinkedSources;

    protected function auditModel(): string { return ReportMdProduct::class; }
    protected function auditRoutePrefix(): string { return 'report_md_products'; }
    protected function auditViewPrefix(): string { return 'report_md_products'; }
    protected function auditRelations(): array
    {
        return ['area', 'metalDetector', 'details.product', 'details.positions'];
    }
    protected function auditSearchColumns(): array { return ['shift', 'created_by', 'notes']; }
    protected function auditDateColumn(): string { return 'date'; }
    protected function auditTimeColumn(): string { return 'created_at'; }
    protected function auditPlanColumn(): ?string { return null; }

    protected string $bulkModel = ReportMdProduct::class;

    protected function getBulkExportModelClass(): string
    {
        return ReportMdProduct::class;
    }

    protected function getBulkExportView(): string
    {
        return 'report_md_products.pdf';
    }

    protected function getBulkExportEagerLoad(): array
    {
        return ['details.positions', 'details.product'];
    }

    protected function getBulkExportExtraData($report): array
    {
        $createdInfo = "Dibuat oleh: {$report->created_by}\nTanggal: " . $report->created_at->format('Y-m-d H:i');
        $createdQr = QrCode::format('png')->size(150)->generate($createdInfo);

        $approvedInfo = $report->approved_by
            ? "Disetujui oleh: {$report->approved_by}\nTanggal: " . \Carbon\Carbon::parse($report->approved_at)->format('Y-m-d H:i')
            : "Belum disetujui";
        $approvedQr = QrCode::format('png')->size(150)->generate($approvedInfo);

        $knownInfo = $report->known_by ? "Diketahui oleh: {$report->known_by}" : "Belum disetujui";
        $knownQr = QrCode::format('png')->size(150)->generate($knownInfo);

        return [
            'createdQr'  => 'data:image/png;base64,' . base64_encode($createdQr),
            'approvedQr' => 'data:image/png;base64,' . base64_encode($approvedQr),
            'knownQr'    => 'data:image/png;base64,' . base64_encode($knownQr),
        ];
    }

    protected function getBulkExportFileName(): string
    {
        return 'laporan_md_products';
    }

    use HasExcelImport;

    protected function getImportModelClass(): string
    {
        return ReportMdProduct::class;
    }

    protected function getTemplateFilename(): string
    {
        return 'template-import-md-produk.xlsx';
    }

    // Dipanggil SEKALI per upload; import_batch menandai semua baris dari upload yang sama
    protected function getAdditionalImportData(): array
    {
        $u = auth()->user();

        return [
            'area_uuid'    => $u->area_uuid,
            'created_by'   => $u->name,
            'import_batch' => (string) Str::uuid(),
        ];
    }

    public function index(Request $request)
    {
        $query = ReportMdProduct::operasional()->with([
            'area',
            'metalDetector',
            'details.product',
            'details.positions'
        ]);

        if (
            auth()->user()->hasAnyRole(['admin', 'superadmin']) &&
            $request->filled('area')
        ) {
            $query->where('area_uuid', $request->area);
        }

        // 🔍 GLOBAL SEARCH
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('date', 'like', "%{$search}%")
                    ->orWhere('shift', 'like', "%{$search}%")
                    ->orWhere('created_by', 'like', "%{$search}%")
                    ->orWhere('known_by', 'like', "%{$search}%")
                    ->orWhere('approved_by', 'like', "%{$search}%");

                $q->orWhereHas('area', function ($a) use ($search) {
                    $a->where('name', 'like', "%{$search}%");
                });

                $q->orWhereHas('metalDetector', function ($m) use ($search) {
                    $m->where('merk', 'like', "%{$search}%")
                        ->orWhere('type_model', 'like', "%{$search}%")
                        ->orWhere('no_series', 'like', "%{$search}%");
                });

                $q->orWhereHas('details', function ($d) use ($search) {
                    $d->where('production_code', 'like', "%{$search}%")
                        ->orWhere('corrective_action', 'like', "%{$search}%")
                        ->orWhere('verification', 'like', "%{$search}%")
                        ->orWhere('gramase', 'like', "%{$search}%")
                        ->orWhere('best_before', 'like', "%{$search}%")
                        ->orWhere('time', 'like', "%{$search}%");

                    $d->orWhereHas('product', function ($p) use ($search) {
                        $p->where('product_name', 'like', "%{$search}%")
                            ->orWhere('production_code', 'like', "%{$search}%");
                    });

                    $d->orWhereHas('positions', function ($pos) use ($search) {
                        $pos->where('specimen', 'like', "%{$search}%")
                            ->orWhere('position', 'like', "%{$search}%");
                        if (in_array(strtolower($search), ['ok'])) {
                            $pos->orWhere('status', true);
                        }
                        if (in_array(strtolower($search), ['tidak ok', 'ng'])) {
                            $pos->orWhere('status', false);
                        }
                    });
                });
            });
        }

        // 📅 FILTER TANGGAL REPORT
        if ($request->filled('report_date')) {
            $query->whereDate('date', $request->report_date);
        }

        // 🔽 SORTING
        $this->applyReportSort($query, $request, [
            'report_date_column' => 'date',
            'production_code' => [
                'relation' => 'details',
                'column' => 'production_code',
            ],
        ]);

        $reports = $query->paginate(10)->withQueryString();

        // 🔥 HITUNG KETIDAKSESUAIAN — berdasarkan status specimen saja
        foreach ($reports as $report) {
            $totalNonConform = 0;
            foreach ($report->details as $detail) {
                if ($detail->positions->contains('status', false)) {
                    $totalNonConform++;
                }
            }
            $report->ketidaksesuaian = $totalNonConform;
        }

        $areas = auth()->user()->hasAnyRole(['admin', 'superadmin'])
            ? Area::orderBy('name')->get()
            : collect();

        return view('report_md_products.index', compact('reports', 'areas'));
    }

    public function create()
    {
        $products = Product::selectRaw('MIN(uuid) as uuid, product_name')
            ->groupBy('product_name')
            ->get();

        $metalDetectors = MetalDetector::get();

        return view('report_md_products.create', compact('products', 'metalDetectors'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'metal_detector_uuid' => 'required|exists:metal_detectors,uuid',
        ]);

        $shift = auth()->user()->hasRole('QC Inspector')
            ? session('shift_number') . '-' . session('shift_group')
            : ($request->shift ?? 'NON-SHIFT');

        $report = ReportMdProduct::create([
            'uuid' => Str::uuid(),
            'area_uuid' => Auth::user()->area_uuid,
            'metal_detector_uuid' => $request->metal_detector_uuid,
            'date' => $request->date,
            'shift' => $shift,
            'created_by' => Auth::user()->name,
            'notes' => $request->notes,
        ]);

        if ($request->has('details')) {
            foreach ($request->details as $detail) {
                $isTestPiece = ($detail['product_uuid'] ?? null) === 'test-pieces';
                $src = $this->resolveProdCode(
                    $detail['production_code'] ?? null,
                    $isTestPiece ? null : ($detail['product_uuid'] ?? null)
                );

                $detailModel = DetailMdProduct::create([
                    'uuid' => Str::uuid(),
                    'report_uuid' => $report->uuid,
                    'product_uuid' => $isTestPiece ? null : ($detail['product_uuid'] ?? null),
                    'is_test_piece' => $isTestPiece,
                    'production_code' => $src['prod_code'],
                    'source_type'     => $src['source_type'],
                    'source_uuid'     => $src['source_uuid'],
                    'gramase' => $src['gramase'] ?? $this->numericOrNull($detail['gramase'] ?? null),
                    'best_before' => $detail['best_before'] ?? null,
                    'time' => $detail['time'] ?? null,
                    'program_number' => $detail['program_number'] ?? null,
                    'corrective_action' => $detail['corrective_action'] ?? null,
                    'verification' => $detail['verification'] ?? null,
                    'status' => isset($detail['status']) ? (bool) $detail['status'] : true,
                ]);

                if (!empty($detail['positions'])) {
                    foreach ($detail['positions'] as $position) {
                        PositionMdProduct::create([
                            'uuid' => Str::uuid(),
                            'detail_uuid' => $detailModel->uuid,
                            'specimen' => $position['specimen'] ?? null,
                            'position' => $position['position'] ?? null,
                            'status' => isset($position['status']) ? (bool) $position['status'] : false,
                        ]);
                    }
                }
            }
        }

        return redirect()->route('report_md_products.index')
            ->with('success', 'Report berhasil disimpan.');
    }

    private const PROD_CODE_LOOKBACK_DAYS = 1; // hari ini + kemarin

    public function getPackagingOptions(Request $request)
    {
        $productName = Product::where('uuid', $request->product_uuid)->value('product_name');
        if (!$productName) {
            return response()->json([]);
        }

        $to   = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();
        $from = $to->copy()->subDays(self::PROD_CODE_LOOKBACK_DAYS);

        $rows = DetailPackagingVerif::with('report:uuid,date')
            ->whereHas('product', fn ($q) => $q->where('product_name', $productName))
            ->whereNotNull('production_code')->where('production_code', '!=', '')
            ->whereHas('report', fn ($q) => $q->where('is_audit', false)
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()]))
            ->get();

        return response()->json(
            $rows->sortByDesc(fn ($d) => Carbon::parse($d->report->date))
                ->unique(fn ($d) => mb_strtoupper(trim($d->production_code)))
                ->map(fn ($d) => [
                    'value'   => 'packaging_verif:' . $d->uuid,
                    'text'    => $d->production_code,
                    'gramase' => is_numeric($d->gramase) ? (float) $d->gramase : null,
                ])
                ->values()
        );
    }

    private function resolveProdCode(?string $raw, ?string $productUuid): array
    {
        $none   = ['prod_code' => null, 'gramase' => null, 'source_type' => null, 'source_uuid' => null];
        $raw    = trim((string) $raw);
        $prefix = 'packaging_verif:';

        if ($raw === '') return $none;

        if (str_starts_with($raw, $prefix)) {
            $src = DetailPackagingVerif::with('product')
                ->where('uuid', substr($raw, strlen($prefix)))
                ->whereHas('report', fn ($q) => $q->where('is_audit', false))
                ->first();

            $name = fn ($v) => mb_strtolower(trim((string) $v));
            $rowProduct = Product::where('uuid', $productUuid)->value('product_name');

            return ($src && $name($src->product?->product_name) === $name($rowProduct))
                ? [
                    'prod_code'   => $src->production_code,
                    'gramase'     => $src->gramase,
                    'source_type' => 'packaging_verif',
                    'source_uuid' => $src->uuid,
                ]
                : $none;
        }

        return ['prod_code' => $raw, 'gramase' => null, 'source_type' => null, 'source_uuid' => null];
    }

    private function numericOrNull($v)
    {
        $v = trim((string) $v);
        return is_numeric($v) ? $v : null;
    }

    public function destroy($uuid)
    {
        $report = ReportMdProduct::where('uuid', $uuid)->firstOrFail();

        // TODO: aktifkan setelah form berikutnya ter-link ke QM 15
        if (!$report->is_audit) {
            $this->abortIfUsedInFreezing($report->details()->pluck('uuid')->all());
        }

        $report->delete();

        return redirect()->route('report_md_products.index')
            ->with('success', 'Report berhasil dihapus.');
    }

    public function addDetailForm($uuid)
    {
        $report = ReportMdProduct::where('uuid', $uuid)->firstOrFail();
        $products = Product::selectRaw('MIN(uuid) as uuid, product_name')
            ->groupBy('product_name')
            ->get();
        return view('report_md_products.add-detail', compact('report', 'products'));
    }
 
    public function storeDetail(Request $request, $uuid)
    {
        $report = ReportMdProduct::where('uuid', $uuid)->firstOrFail();
 
        if ($request->details) {
            foreach ($request->details as $detail) {
                $isTestPiece = ($detail['product_uuid'] ?? null) === 'test-pieces';
                $src = $this->resolveProdCode(
                    $detail['production_code'] ?? null,
                    $isTestPiece ? null : ($detail['product_uuid'] ?? null)
                );

                $detailModel = DetailMdProduct::create([
                    'uuid' => \Illuminate\Support\Str::uuid(),
                    'report_uuid' => $report->uuid,
                    'product_uuid' => $isTestPiece ? null : ($detail['product_uuid'] ?? null),
                    'is_test_piece' => $isTestPiece,
                    'production_code' => $src['prod_code'],
                    'source_type'     => $src['source_type'],
                    'source_uuid'     => $src['source_uuid'],
                    'gramase' => $src['gramase'] ?? $this->numericOrNull($detail['gramase'] ?? null),
                    'best_before' => $detail['best_before'] ?? null,
                    'time' => $detail['time'] ?? null,
                    'program_number' => $detail['program_number'] ?? null,
                    'corrective_action' => $detail['corrective_action'] ?? null,
                    'verification' => $detail['verification'] ?? null,
                    'status' => isset($detail['status']) ? (bool) $detail['status'] : true,
                    'process_type' => $detail['process_type'] ?? null,
                ]);
 
                if (!empty($detail['positions'])) {
                    foreach ($detail['positions'] as $position) {
                        \App\Models\PositionMdProduct::create([
                            'uuid' => \Illuminate\Support\Str::uuid(),
                            'detail_uuid' => $detailModel->uuid,
                            'specimen' => $position['specimen'] ?? null,
                            'position' => $position['position'] ?? null,
                            'status' => isset($position['status']) ? (bool) $position['status'] : false,
                        ]);
                    }
                }
            }
        }
 
        return redirect()->route('report_md_products.index')
            ->with('success', 'Detail berhasil ditambahkan.');
    }

    public function approve($id)
    {
        $report = ReportMdProduct::findOrFail($id);
        $user = Auth::user();

        if ($report->approved_by) {
            return redirect()->back()->with('error', 'Laporan sudah disetujui.');
        }

        $report->approved_by = $user->name;
        $report->approved_at = now();
        $report->save();

        return redirect()->back()->with('success', 'Laporan berhasil disetujui.');
    }

    public function known($id)
    {
        $report = ReportMdProduct::findOrFail($id);
        $user = Auth::user();

        if ($report->known_by) {
            return redirect()->back()->with('error', 'Laporan sudah diketahui.');
        }

        $report->known_by = $user->name;
        $report->save();

        return redirect()->back()->with('success', 'Laporan berhasil diketahui.');
    }

    public function exportPdf($uuid)
    {
        $report = ReportMdProduct::where('uuid', $uuid)
            ->with(['area', 'metalDetector', 'details.positions', 'details.product'])
            ->firstOrFail();

        // Generate QR untuk created_by
        $createdInfo = "Dibuat oleh: {$report->created_by}\nTanggal: " . $report->created_at->format('Y-m-d H:i');
        $createdQrImage = QrCode::format('png')->size(150)->generate($createdInfo);
        $createdQrBase64 = 'data:image/png;base64,' . base64_encode($createdQrImage);

        // Generate QR untuk approved_by
        $approvedInfo = $report->approved_by
            ? "Disetujui oleh: {$report->approved_by}\nTanggal: " . \Carbon\Carbon::parse($report->approved_at)->format('Y-m-d H:i')
            : "Belum disetujui";
        $approvedQrImage = QrCode::format('png')->size(150)->generate($approvedInfo);
        $approvedQrBase64 = 'data:image/png;base64,' . base64_encode($approvedQrImage);

        // Generate QR untuk known_by
        $knownInfo = $report->known_by
            ? "Diketahui oleh: {$report->known_by}"
            : "Belum disetujui";
        $knownQrImage = QrCode::format('png')->size(150)->generate($knownInfo);
        $knownQrBase64 = 'data:image/png;base64,' . base64_encode($knownQrImage);

        $formNumber = \App\Models\FormNumber::get($report->area->uuid, 'report_md_products');

        $view = $report->metal_detector_uuid
            ? 'report_md_products.pdf'
            : 'report_md_products.export-pdf-legacy';

        $pdf = Pdf::loadView($view, [
            'report' => $report,
            'createdQr' => $createdQrBase64,
            'knownQr' => $knownQrBase64,
            'approvedQr' => $approvedQrBase64,
            'formNumber' => $formNumber,
        ]);

        return $pdf->stream('verifikasi-md-product-' . $report->uuid . '.pdf');
    }

    public function edit($uuid)
    {
        $report = ReportMdProduct::with(['details.positions', 'details.product'])
            ->where('uuid', $uuid)
            ->firstOrFail();
 
        $products = Product::selectRaw('MIN(uuid) as uuid, product_name, MAX(shelf_life) as shelf_life, MAX(created_at) as created_at')
        ->groupBy('product_name')
        ->get();
        return view('report_md_products.edit', compact('report', 'products'));
    }

    public function update(Request $request, $uuid)
    {
        $report = DB::transaction(function () use ($request, $uuid) {

            // Lock baris report: request kedua harus menunggu request pertama selesai
            $report = ReportMdProduct::where('uuid', $uuid)
                ->lockForUpdate()
                ->firstOrFail();

            $oldDetailUuids = DetailMdProduct::where('report_uuid', $report->uuid)->pluck('uuid');
            $keptUuids = collect($request->input('details', []))->pluck('uuid')->filter();

            // TODO: aktifkan bersama guard di destroy
            if (!$report->is_audit) {
                $this->abortIfUsedInFreezing($oldDetailUuids->diff($keptUuids)->values()->all());

                $oldDetails = DetailMdProduct::with('product')
                    ->where('report_uuid', $report->uuid)->get()->keyBy('uuid');
                $names = Product::whereIn('uuid', collect($request->input('details', []))->pluck('product_uuid')->filter())
                    ->pluck('product_name', 'uuid');
                $norm = fn ($v) => mb_strtolower(trim((string) $v));

                $changed = collect($request->input('details', []))
                    ->filter(fn ($d) => $oldDetails->has($d['uuid'] ?? '')
                        && $norm($oldDetails[$d['uuid']]->product?->product_name) !== $norm($names[$d['product_uuid'] ?? ''] ?? null))
                    ->pluck('uuid')->all();

                if ($changed && DetailFreezPackaging::usingSource('md_product', $changed)->exists()) {
                    throw ValidationException::withMessages([
                        'details' => 'Produk tidak bisa diubah karena baris ini sudah dipakai di QM 20.',
                    ]);
                }
            }

            // Update header
            $report->update([
                'date'  => $request->date,
                'shift' => $request->shift,
                'notes' => $request->notes,
            ]);

            PositionMdProduct::whereIn('detail_uuid', $oldDetailUuids)->delete();
            DetailMdProduct::where('report_uuid', $report->uuid)->delete();

            // Simpan detail baru dari form edit
            foreach ($request->input('details', []) as $detail) {
                $isTestPiece = ($detail['product_uuid'] ?? null) === 'test-pieces';
                $src = $this->resolveProdCode(
                    $detail['production_code'] ?? null,
                    $isTestPiece ? null : ($detail['product_uuid'] ?? null)
                );
                if (trim((string) ($detail['production_code'] ?? '')) !== '' && $src['prod_code'] === null) {
                    throw ValidationException::withMessages([
                        'details' => 'Kode produksi tidak valid / tidak sesuai dengan produk.',
                    ]);
                }
                $detailModel = DetailMdProduct::create([
                    'uuid' => $oldDetailUuids->contains($detail['uuid'] ?? null) ? $detail['uuid'] : (string) Str::uuid(),
                    'report_uuid'       => $report->uuid,
                    'product_uuid'      => $isTestPiece ? null : ($detail['product_uuid'] ?? null),
                    'is_test_piece'     => $isTestPiece,
                    'production_code' => $src['prod_code'],
                    'source_type'     => $src['source_type'],
                    'source_uuid'     => $src['source_uuid'],
                    'gramase' => $src['gramase'] ?? $this->numericOrNull($detail['gramase'] ?? null),
                    'best_before'       => $detail['best_before'] ?? null,
                    'time'              => $detail['time'] ?? null,
                    'program_number'    => $detail['program_number'] ?? null,
                    'corrective_action' => $detail['corrective_action'] ?? null,
                    'verification'      => $detail['verification'] ?? null,
                    'status'            => isset($detail['status']) ? (bool) $detail['status'] : true,
                    'process_type'      => $detail['process_type'] ?? null,
                ]);

                if (!$report->is_audit && $oldDetailUuids->contains($detailModel->uuid)) {
                    $data = array_filter([
                        'production_code' => $detailModel->production_code,
                        'gramase'         => $detailModel->gramase,
                    ], fn ($v) => $v !== null && $v !== '');

                    if ($data) {
                        DetailFreezPackaging::usingSource('md_product', [$detailModel->uuid])->update($data);
                    }
                }

                // Simpan ulang posisi
                foreach (($detail['positions'] ?? []) as $position) {
                    PositionMdProduct::create([
                        'uuid'        => Str::uuid(),
                        'detail_uuid' => $detailModel->uuid,
                        'specimen'    => $position['specimen'] ?? null,
                        'position'    => $position['position'] ?? null,
                        'status'      => isset($position['status']) ? (bool) $position['status'] : false,
                    ]);
                }
            }

            return $report;
        });

        return redirect()
            ->route($report->is_audit ? 'report_md_products.audit' : 'report_md_products.index')
            ->with('success', $report->is_audit
                ? 'Data audit berhasil diperbarui.'
                : 'Data berhasil diperbarui.');
    }

    /* ================= IMPORT EXCEL ================= */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        Excel::import(new MdProductImport, $request->file('file'));

        return redirect()
            ->route('report_md_products.index')
            ->with('success', 'Import MD Produk berhasil.');
    }

    public function exportExcel(Request $request)
    {
        $request->validate([
            'filter_type' => 'required|in:range,month',
            'date_from'   => 'required_if:filter_type,range|nullable|date',
            'date_to'     => 'required_if:filter_type,range|nullable|date|after_or_equal:date_from',
            'month'       => 'required_if:filter_type,month|nullable|date_format:Y-m',
        ]);
    
        if ($request->filter_type === 'month') {
            $dateFrom    = Carbon::createFromFormat('Y-m', $request->month)->startOfMonth();
            $dateTo      = $dateFrom->copy()->endOfMonth();
            $periodLabel = $dateFrom->translatedFormat('F Y');
        } else {
            $dateFrom    = Carbon::parse($request->date_from)->startOfDay();
            $dateTo      = Carbon::parse($request->date_to)->endOfDay();
            $periodLabel = $dateFrom->format('d/m/Y') . ' – ' . $dateTo->format('d/m/Y');
        }
    
        $reports = ReportMdProduct::operasional()
            ->with([
                'details.product',
                'details.positions',
            ])
            ->where('area_uuid', auth()->user()->area_uuid)
            ->whereBetween('date', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->orderBy('date')
            ->orderBy('shift')
            ->get();
    
        $filename = 'MD_Produk_'
            . $dateFrom->format('Ymd') . '_'
            . $dateTo->format('Ymd') . '.xlsx';
    
        return Excel::download(new MdProductExport($reports, $periodLabel), $filename);
    }


}