<?php

namespace App\Http\Controllers;

use App\Models\ReportSteamerCooking;
use App\Models\SteamerCookingBatch;
use App\Models\SteamerCookingDetail;
use App\Models\SteamerCookingCoreTemp;
use App\Models\SteamerStandard;
use App\Models\DetailProcessProd;
use App\Models\Product;
use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Traits\HasBulkApproval;
use App\Traits\HasBulkPdfExport;
use Carbon\Carbon;
use App\Exports\SteamerCookingExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Traits\HasSortableReport;
use App\Http\Controllers\Traits\HasAuditController;

class ReportSteamerCookingController extends Controller
{
    use HasBulkApproval, HasBulkPdfExport, HasSortableReport, HasAuditController;

    protected function auditModel(): string { return ReportSteamerCooking::class; }
    protected function auditRoutePrefix(): string { return 'report_steamer_cookings'; }
    protected function auditViewPrefix(): string { return 'report_steamer_cookings'; }
    protected function auditRelations(): array
    {
        return ['product', 'area', 'batches.details.coreTemps'];
    }
    protected function auditSearchColumns(): array
    {
        return ['shift', 'product_code_range', 'notes', 'created_by'];
    }
    protected function auditDateColumn(): string { return 'date'; }
    protected function auditTimeColumn(): string { return 'created_at'; }
    protected function auditPlanColumn(): ?string { return null; }

    protected string $bulkModel = ReportSteamerCooking::class;

    protected function getBulkExportModelClass(): string
    {
        return ReportSteamerCooking::class;
    }

    protected function getBulkExportView(): string
    {
        return 'report_steamer_cookings.export_pdf';
    }

    protected function getBulkExportEagerLoad(): array
    {
        return ['creator',
            'product',
            'area',
            'batches.details.coreTemps',];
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
        return 'laporan_steamer';
    }

    public function index(Request $request)
    {
        $query = ReportSteamerCooking::operasional()
        ->with(['product', 'area', 'batches.details.coreTemps'])
        ->withCount('batches');

        if (
            auth()->user()->hasAnyRole(['admin', 'superadmin']) &&
            $request->filled('area')
        ) {
            $query->where('area_uuid', $request->area);
        }

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        // 🔍 SEARCH
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {

                // 🔹 HEADER REPORT
                $q->where('shift', 'like', "%{$search}%")
                ->orWhere('product_code_range', 'like', "%{$search}%")
                ->orWhere('gramase', 'like', "%{$search}%")
                ->orWhere('notes', 'like', "%{$search}%")
                ->orWhere('created_by', 'like', "%{$search}%")
                ->orWhere('known_by', 'like', "%{$search}%")
                ->orWhere('approved_by', 'like', "%{$search}%");

                // 🔹 AREA
                $q->orWhereHas('area', function ($a) use ($search) {
                    $a->where('name', 'like', "%{$search}%");
                });

                // 🔹 PRODUCT
                $q->orWhereHas('product', function ($p) use ($search) {
                    $p->where('product_name', 'like', "%{$search}%");
                });

                // 🔹 BATCH
                $q->orWhereHas('batches', function ($b) use ($search) {
                    $b->where('steamer_number', 'like', "%{$search}%")
                    ->orWhere('trolley_count', 'like', "%{$search}%")
                    ->orWhere('tray_per_trolley', 'like', "%{$search}%")

                    // 🔹 DETAIL STEAMER COOKING
                    ->orWhereHas('details', function ($d) use ($search) {
                        $d->where('production_code', 'like', "%{$search}%")
                            ->orWhere('room_temp', 'like', "%{$search}%")
                            ->orWhere('sensory_bentuk', 'like', "%{$search}%")
                            ->orWhere('sensory_warna', 'like', "%{$search}%")
                            ->orWhere('sensory_aroma', 'like', "%{$search}%")
                            ->orWhere('sensory_rasa', 'like', "%{$search}%")
                            ->orWhere('sensory_tekstur', 'like', "%{$search}%")

                            // 🔹 CORE TEMP
                            ->orWhereHas('coreTemps', function ($t) use ($search) {
                                $t->where('temp_value', 'like', "%{$search}%");
                            });
                    });
                });
            });
        }

        // 🔽 SORTING
        $this->applyReportSort($query, $request, [
            'report_date_column' => 'date',
            'production_code' => [
                'column' => 'product_code_range',
            ],
        ]);

        // 📅 FILTER TANGGAL REPORT
        if ($request->filled('report_date')) {
            $query->whereDate('date', $request->report_date);
        }

        $reports = $query->paginate(10);

        foreach ($reports as $report) {
            $report->standard = SteamerStandard::where('product_uuid', $report->product_uuid)
                ->where('area_uuid', $report->area_uuid)
                ->first();
        }

        if (auth()->user()->hasAnyRole(['admin', 'superadmin'])) {

            $areas = Area::orderBy('name')->get();

        } else {

            $areas = collect();
        }

        
        return view('report_steamer_cookings.index', compact('reports', 'areas'));
    }

    public function create()
    {
        $areaUuid = auth()->user()->area_uuid;

        $productUuids = SteamerStandard::where('area_uuid', $areaUuid)
            ->pluck('product_uuid')
            ->unique();

        $products = Product::selectRaw('MIN(uuid) as uuid, product_name')
            ->whereIn('uuid', $productUuids)
            ->groupBy('product_name')
            ->orderBy('product_name')
            ->get();

        return view(
            'report_steamer_cookings.create',
            compact('products')
        );
    }

    public function getStandard($product_uuid)
    {
        $standard = SteamerStandard::where('product_uuid', $product_uuid)
            ->where('area_uuid', Auth::user()->area_uuid)
            ->first();

        if (!$standard) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'room_temp_min' => $standard->room_temp_min,
            'room_temp_max' => $standard->room_temp_max,
            'setup_time_min' => $standard->setup_time_min,
            'setup_time_max' => $standard->setup_time_max,
            'core_temp_min' => $standard->core_temp_min,
            'core_temp_max' => $standard->core_temp_max,
        ]);
    }

    public function store(Request $request)
    {
        $shift = auth()->user()->hasRole('QC Inspector')
            ? session('shift_number') . '-' . session('shift_group')
            : ($request->shift ?? 'NON-SHIFT');

        $validated = $request->validate([
            'date' => 'required|date',
            'product_uuid' => 'required|uuid',
            'product_code_range' => 'nullable|string',
            'gramase' => 'nullable|numeric',
            'notes' => 'nullable|string',
            'curve_url' => 'nullable|url',
            'batches' => 'required|array|min:1',
            'batches.*.steamer_number' => 'nullable|string',
            'batches.*.trolley_count' => 'nullable|integer',
            'batches.*.tray_per_trolley' => 'nullable|integer',
            'batches.*.start_time' => 'nullable',
            'batches.*.end_time' => 'nullable',
            'batches.*.details' => 'required|array|min:1',
            'batches.*.details.*.production_code' => 'nullable|string',
            'batches.*.details.*.start_process' => 'nullable',
            'batches.*.details.*.end_process' => 'nullable',
            'batches.*.details.*.setup_time' => 'nullable|integer',
            'batches.*.details.*.room_temp' => 'nullable|numeric',
            'batches.*.details.*.sensory_bentuk' => 'nullable|string',
            'batches.*.details.*.sensory_warna' => 'nullable|string',
            'batches.*.details.*.sensory_aroma' => 'nullable|string',
            'batches.*.details.*.sensory_rasa' => 'nullable|string',
            'batches.*.details.*.sensory_tekstur' => 'nullable|string',
            'batches.*.details.*.core_temps' => 'nullable|array',
            'batches.*.details.*.core_temps.*' => 'nullable|numeric',
        ]);

        DB::beginTransaction();
        try {
            $report = ReportSteamerCooking::create([
                'uuid' => Str::uuid(),
                'area_uuid' => Auth::user()->area_uuid,
                'date' => $validated['date'],
                'shift' => $shift,
                'product_uuid' => $validated['product_uuid'],
                'product_code_range' => $validated['product_code_range'] ?? null,
                'gramase' => $validated['gramase'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'curve_url' => $validated['curve_url'] ?? null,
                'created_by' => Auth::user()->name,
            ]);

            foreach ($validated['batches'] as $batchData) {
                $batch = SteamerCookingBatch::create([
                    'uuid' => Str::uuid(),
                    'report_uuid' => $report->uuid,
                    'steamer_number' => $batchData['steamer_number'],
                    'trolley_count' => $batchData['trolley_count'] ?? null,
                    'tray_per_trolley' => $batchData['tray_per_trolley'] ?? null,
                    'start_time' => $batchData['start_time'] ?? null,
                    'end_time' => $batchData['end_time'] ?? null,
                ]);

                foreach ($batchData['details'] as $detailData) {
                    $src = $this->resolveProdCode($detailData['production_code'] ?? null, $validated['product_uuid']);
                    $detail = SteamerCookingDetail::create([
                        'uuid' => Str::uuid(),
                        'batch_uuid' => $batch->uuid,
                        'production_code' => $src['prod_code'],
                        'source_type'     => $src['source_type'],
                        'source_uuid'     => $src['source_uuid'],
                        'start_process' => $detailData['start_process'] ?? null,
                        'end_process' => $detailData['end_process'] ?? null,
                        'setup_time' => $detailData['setup_time'] ?? null,
                        'room_temp' => $detailData['room_temp'] ?? null,
                        'sensory_bentuk' => $detailData['sensory_bentuk'] ?? null,
                        'sensory_warna' => $detailData['sensory_warna'] ?? null,
                        'sensory_aroma' => $detailData['sensory_aroma'] ?? null,
                        'sensory_rasa' => $detailData['sensory_rasa'] ?? null,
                        'sensory_tekstur' => $detailData['sensory_tekstur'] ?? null,
                    ]);

                    if (!empty($detailData['core_temps'])) {
                        foreach (array_values($detailData['core_temps']) as $i => $tempValue) {
                            if ($tempValue === null || $tempValue === '') {
                                continue;
                            }

                            SteamerCookingCoreTemp::create([
                                'uuid' => Str::uuid(),
                                'detail_uuid' => $detail->uuid,
                                'sequence' => $i + 1,
                                'temp_value' => $tempValue,
                            ]);
                        }
                    }
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal menyimpan laporan: ' . $e->getMessage());
        }

        return redirect()->route('report_steamer_cookings.index')
            ->with('success', 'Report berhasil disimpan.');
    }

    private const PROD_CODE_LOOKBACK_DAYS = 1; // hari ini + kemarin

    public function getProdCodeOptions(Request $request)
    {
        $productName = Product::where('uuid', $request->product_uuid)->value('product_name');
        if (!$productName) {
            return response()->json([]);
        }

        $to   = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();
        $from = $to->copy()->subDays(self::PROD_CODE_LOOKBACK_DAYS);

        $rows = DetailProcessProd::with('report:uuid,date')
            ->whereHas('product', fn ($q) => $q->where('product_name', $productName))
            ->whereNotNull('production_code')->where('production_code', '!=', '')
            ->whereHas('report', fn ($q) => $q->where('is_audit', false)
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()]))
            ->get();

        return response()->json(
            $rows->sortByDesc(fn ($d) => Carbon::parse($d->report->date))
                ->unique(fn ($d) => mb_strtoupper(trim($d->production_code)))
                ->map(fn ($d) => ['value' => 'process_prod:' . $d->uuid, 'text' => $d->production_code])
                ->values()
        );
    }

    private function resolveProdCode(?string $raw, ?string $productUuid): array
    {
        $none   = ['prod_code' => null, 'source_type' => null, 'source_uuid' => null];
        $raw    = trim((string) $raw);
        $prefix = 'process_prod:';

        if ($raw === '') return $none;

        if (str_starts_with($raw, $prefix)) {
            $src = DetailProcessProd::with('product')
                ->where('uuid', substr($raw, strlen($prefix)))
                ->whereHas('report', fn ($q) => $q->where('is_audit', false))
                ->first();

            // produk di baris QM 06 harus sama dengan produk di QM 03
            $name = fn ($v) => mb_strtolower(trim((string) $v));
            $rowProduct = Product::where('uuid', $productUuid)->value('product_name');

            return ($src && $name($src->product?->product_name) === $name($rowProduct))
                ? ['prod_code' => $src->production_code, 'source_type' => 'process_prod', 'source_uuid' => $src->uuid]
                : $none;
        }

        return ['prod_code' => $raw, 'source_type' => null, 'source_uuid' => null]; // ketik manual
    }

    public function edit(ReportSteamerCooking $report_steamer_cooking)
    {
        $report_steamer_cooking->load('batches.details.coreTemps');

        $productUuids = SteamerStandard::where(
                'area_uuid',
                $report_steamer_cooking->area_uuid
            )
            ->pluck('product_uuid')
            ->unique()
            ->toArray();

        // Pastikan produk yang sedang dipakai report tetap masuk dropdown
        if ($report_steamer_cooking->product_uuid) {
            $productUuids[] = $report_steamer_cooking->product_uuid;
        }

        $products = Product::selectRaw('MIN(uuid) as uuid, product_name')
            ->whereIn('uuid', array_unique($productUuids))
            ->groupBy('product_name')
            ->orderBy('product_name')
            ->get();

        return view('report_steamer_cookings.edit', [
            'report'   => $report_steamer_cooking,
            'products' => $products,
        ]);
    }

    public function update(Request $request, ReportSteamerCooking $report_steamer_cooking)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'product_uuid' => 'required|uuid',
            'product_code_range' => 'nullable|string',
            'gramase' => 'nullable|numeric',
            'notes' => 'nullable|string',
            'curve_url' => 'nullable|url',
            'batches' => 'required|array|min:1',
            'batches.*.uuid' => 'nullable|uuid',
            'batches.*.steamer_number' => 'nullable|string',
            'batches.*.trolley_count' => 'nullable|integer',
            'batches.*.tray_per_trolley' => 'nullable|integer',
            'batches.*.start_time' => 'nullable',
            'batches.*.end_time' => 'nullable',
            'batches.*.details' => 'required|array|min:1',
            'batches.*.details.*.uuid' => 'nullable|uuid',
            'batches.*.details.*.production_code' => 'nullable|string',
            'batches.*.details.*.start_process' => 'nullable',
            'batches.*.details.*.end_process' => 'nullable',
            'batches.*.details.*.setup_time' => 'nullable|integer',
            'batches.*.details.*.room_temp' => 'nullable|numeric',
            'batches.*.details.*.sensory_bentuk' => 'nullable|string',
            'batches.*.details.*.sensory_warna' => 'nullable|string',
            'batches.*.details.*.sensory_aroma' => 'nullable|string',
            'batches.*.details.*.sensory_rasa' => 'nullable|string',
            'batches.*.details.*.sensory_tekstur' => 'nullable|string',
            'batches.*.details.*.core_temps' => 'nullable|array',
            'batches.*.details.*.core_temps.*' => 'nullable|numeric',
        ]);

        DB::beginTransaction();
        try {
            $report_steamer_cooking->update([
                'date' => $validated['date'],
                'product_uuid' => $validated['product_uuid'],
                'product_code_range' => $validated['product_code_range'] ?? null,
                'gramase' => $validated['gramase'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'curve_url' => $validated['curve_url'] ?? null,
            ]);

            // Strategi replace-all: hapus batch lama (cascade ke detail & core temp), buat ulang.
            // Konsisten dgn kebanyakan form kamu yg lain, kecuali kamu mau strategi UUID-matching seperti Startup Label.
            $report_steamer_cooking->batches()->delete();

            foreach ($validated['batches'] as $batchData) {
                $batch = SteamerCookingBatch::create([
                    'uuid' => Str::uuid(),
                    'report_uuid' => $report_steamer_cooking->uuid,
                    'steamer_number' => $batchData['steamer_number'],
                    'trolley_count' => $batchData['trolley_count'] ?? null,
                    'tray_per_trolley' => $batchData['tray_per_trolley'] ?? null,
                    'start_time' => $batchData['start_time'] ?? null,
                    'end_time' => $batchData['end_time'] ?? null,
                ]);

                foreach ($batchData['details'] as $detailData) {
                    $detail = SteamerCookingDetail::create([
                        'uuid' => Str::uuid(),
                        'batch_uuid' => $batch->uuid,
                        'production_code' => $detailData['production_code'] ?? null,
                        'start_process' => $detailData['start_process'] ?? null,
                        'end_process' => $detailData['end_process'] ?? null,
                        'setup_time' => $detailData['setup_time'] ?? null,
                        'room_temp' => $detailData['room_temp'] ?? null,
                        'sensory_bentuk' => $detailData['sensory_bentuk'] ?? null,
                        'sensory_warna' => $detailData['sensory_warna'] ?? null,
                        'sensory_aroma' => $detailData['sensory_aroma'] ?? null,
                        'sensory_rasa' => $detailData['sensory_rasa'] ?? null,
                        'sensory_tekstur' => $detailData['sensory_tekstur'] ?? null,
                    ]);

                    if (!empty($detailData['core_temps'])) {
                        foreach (array_values($detailData['core_temps']) as $i => $tempValue) {
                            if ($tempValue === null || $tempValue === '') {
                                continue;
                            }

                            SteamerCookingCoreTemp::create([
                                'uuid' => Str::uuid(),
                                'detail_uuid' => $detail->uuid,
                                'sequence' => $i + 1,
                                'temp_value' => $tempValue,
                            ]);
                        }
                    }
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal memperbarui laporan: ' . $e->getMessage());
        }

        return redirect()
        ->route($report_steamer_cooking->is_audit ? 'report_steamer_cookings.audit' : 'report_steamer_cookings.index')
        ->with('success', $report_steamer_cooking->is_audit
            ? 'Data audit berhasil diperbarui.'
            : 'Data berhasil diperbarui.');
    }

    public function destroy(ReportSteamerCooking $report_steamer_cooking)
    {
        // TODO: aktifkan setelah QM 14 ter-link ke QM 10
        // if (!$report_steamer_cooking->is_audit) {
        //     $uuids = SteamerCookingDetail::whereHas('batch', fn ($q) => $q->where('report_uuid', $report_steamer_cooking->uuid))->pluck('uuid')->all();
        //     $this->abortIfUsedInXxx($uuids);
        // }

        $report_steamer_cooking->delete(); // cascade ke batches -> details -> core_temps

        return redirect()->route('report_steamer_cookings.index')
            ->with('success', 'Report berhasil dihapus.');
    }

    public function exportPdf($uuid)
    {
        $report = ReportSteamerCooking::with([
            'creator',
            'product',
            'area',
            'batches.details.coreTemps',
        ])->where('uuid', $uuid)->firstOrFail();

        $standard = SteamerStandard::where('product_uuid', $report->product_uuid)
            ->where('area_uuid', $report->area_uuid)
            ->first();

        // QR Diperiksa (created_by)
        $createdInfo = "Diperiksa oleh: " . ($report->creator->name ?? $report->created_by ?? '-') . "\nTanggal: " . $report->created_at->format('Y-m-d H:i');
        $createdQr = 'data:image/png;base64,' . base64_encode(QrCode::format('png')->size(150)->generate($createdInfo));

        // QR Diketahui (known_by)
        $knownInfo = $report->known_by
            ? "Diketahui oleh: {$report->known_by}"
            : "Belum diketahui";
        $knownQr = 'data:image/png;base64,' . base64_encode(QrCode::format('png')->size(150)->generate($knownInfo));

        // QR Disetujui (approved_by)
        $approvedInfo = $report->approved_by
            ? "Disetujui oleh: {$report->approved_by}\nTanggal: " . optional($report->approved_at)->format('Y-m-d H:i')
            : "Belum disetujui";
        $approvedQr = 'data:image/png;base64,' . base64_encode(QrCode::format('png')->size(150)->generate($approvedInfo));

        $formNumber = \App\Models\FormNumber::get($report->area->uuid, 'report_steamer_cookings');

        $pdf = Pdf::loadView('report_steamer_cookings.export_pdf', [
            'report' => $report,
            'standard' => $standard,
            'createdQr' => $createdQr,
            'knownQr' => $knownQr,
            'approvedQr' => $approvedQr,
            'formNumber' => $formNumber,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('report_steamer_cooking_' . $report->uuid . '.pdf');
    }

    public function known($uuid)
    {
        $report = ReportSteamerCooking::where('uuid', $uuid)->firstOrFail();

        if ($report->known_by) {
            return back()->with('error', 'Laporan sudah diketahui.');
        }

        $report->known_by = Auth::user()->name;
        $report->save();

        return back()->with('success', 'Laporan berhasil diketahui.');
    }

    public function approve($uuid)
    {
        $report = ReportSteamerCooking::where('uuid', $uuid)->firstOrFail();

        if ($report->approved_by) {
            return back()->with('error', 'Laporan sudah disetujui.');
        }

        $report->approved_by = Auth::user()->name;
        $report->approved_at = now();
        $report->save();

        return back()->with('success', 'Laporan berhasil disetujui.');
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

        $dateFrom = Carbon::createFromFormat(
            'Y-m',
            $request->month
        )->startOfMonth();

        $dateTo = $dateFrom->copy()->endOfMonth();

        $periodLabel = $dateFrom->translatedFormat('F Y');

    } else {

        $dateFrom = Carbon::parse(
            $request->date_from
        )->startOfDay();

        $dateTo = Carbon::parse(
            $request->date_to
        )->endOfDay();

        $periodLabel =
            $dateFrom->format('d/m/Y') .
            ' – ' .
            $dateTo->format('d/m/Y');
    }


    /*
    |--------------------------------------------------------------------------
    | GET REPORT
    |--------------------------------------------------------------------------
    */

    $reports = ReportSteamerCooking::operasional()
        ->with([
            'creator',
            'product',
            'batches.details.coreTemps',
        ])
        ->where('area_uuid', auth()->user()->area_uuid)
        ->whereBetween('date', [
            $dateFrom->toDateString(),
            $dateTo->toDateString()
        ])
        ->orderBy('date')
        ->orderBy('shift')
        ->get();


    /*
    |--------------------------------------------------------------------------
    | GET STANDARD CT
    |--------------------------------------------------------------------------
    */

    foreach ($reports as $report) {

        $report->standard = SteamerStandard::where(
                'product_uuid',
                $report->product_uuid
            )
            ->where(
                'area_uuid',
                $report->area_uuid
            )
            ->first();
    }


    /*
    |--------------------------------------------------------------------------
    | FILE NAME
    |--------------------------------------------------------------------------
    */

    $filename = 'SteamerCooking_'
        . $dateFrom->format('Ymd')
        . '_'
        . $dateTo->format('Ymd')
        . '.xlsx';


    return Excel::download(
        new SteamerCookingExport(
            $reports,
            $periodLabel
        ),
        $filename
    );
}
}