<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\ReportFreezPackaging;
use App\Models\DetailFreezPackaging;
use App\Models\DetailMdProduct;
use App\Models\DataFreezing;
use App\Models\DataCartoning;
use App\Models\Area;
use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Exports\FreezPackagingExport;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use App\Traits\HasBulkApproval;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Models\DocumentationFreezPackaging;
use App\Traits\HasBulkPdfExport;
use App\Traits\HasSortableReport;
use App\Http\Controllers\Traits\HasAuditController;

class ReportFreezPackagingController extends Controller
{
    use HasBulkApproval, HasBulkPdfExport, HasSortableReport, HasAuditController;

    protected function auditModel(): string { return ReportFreezPackaging::class; }
    protected function auditRoutePrefix(): string { return 'report_freez_packagings'; }
    protected function auditViewPrefix(): string { return 'report_freez_packagings'; }
    protected function auditRelations(): array
    {
        return [
            'area',
            'details.product',
            'details.freezing.actualTemps',
            'details.kartoning',
            'details.documentations',
            'details.kartoningDocumentations',
        ];
    }
    protected function auditSearchColumns(): array { return ['shift', 'created_by', 'notes']; }
    protected function auditDateColumn(): string { return 'date'; }
    protected function auditTimeColumn(): string { return 'created_at'; }
    protected function auditPlanColumn(): ?string { return null; }

    protected string $bulkModel = ReportFreezPackaging::class;

    protected function getBulkExportModelClass(): string
    {
        return ReportFreezPackaging::class;
    }

    protected function getBulkExportView(): string
    {
        return 'report_freez_packagings.export_pdf';
    }

    protected function getBulkExportEagerLoad(): array
    {
        return ['area',
            'details.product',
            'details.freezing.actualTemps',
            'details.kartoning',
            'details.documentations',
            'details.kartoningDocumentations'];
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
        return 'laporan_freez_packaging';
    }

    public function index(Request $request)
    {
        $search = $request->search;

        $query = ReportFreezPackaging::operasional()->with([
            'area',
            'details.product',
            'details.freezing.actualTemps',
            'details.kartoning',
            'details.documentations',
            'details.kartoningDocumentations',
        ]);

        // Filter Area (khusus admin & superadmin)
        if (
            auth()->user()->hasAnyRole(['admin', 'superadmin']) &&
            $request->filled('area')
        ) {
            $query->where('area_uuid', $request->area);
        }

        $query->when($search, function ($q) use ($search) {

            $q->where(function ($qq) use ($search) {

                /* ================= HEADER ================= */
                $qq->where('date', 'like', "%{$search}%")
                    ->orWhere('shift', 'like', "%{$search}%")
                    ->orWhere('created_by', 'like', "%{$search}%")
                    ->orWhere('known_by', 'like', "%{$search}%")
                    ->orWhere('approved_by', 'like', "%{$search}%");

                /* ================= AREA ================= */
                $qq->orWhereHas('area', function ($qa) use ($search) {
                    $qa->where('name', 'like', "%{$search}%");
                });

                /* ================= DETAIL ================= */
                $qq->orWhereHas('details', function ($qd) use ($search) {

                    $qd->where('start_time', 'like', "%{$search}%")
                        ->orWhere('end_time', 'like', "%{$search}%")
                        ->orWhere('production_code', 'like', "%{$search}%")
                        ->orWhere('best_before', 'like', "%{$search}%")
                        ->orWhere('corrective_action', 'like', "%{$search}%")
                        ->orWhere('verif_after', 'like', "%{$search}%")

                        ->orWhereHas('product', function ($qp) use ($search) {
                            $qp->where('product_name', 'like', "%{$search}%")
                                ->orWhere('production_code', 'like', "%{$search}%");
                        })

                        ->orWhereHas('freezing', function ($qf) use ($search) {
                            $qf->where('start_product_temp', 'like', "%{$search}%")
                                ->orWhere('end_product_temp', 'like', "%{$search}%")
                                ->orWhere('iqf_room_temp', 'like', "%{$search}%")
                                ->orWhere('iqf_suction_temp', 'like', "%{$search}%")
                                ->orWhere('freezing_time_display', 'like', "%{$search}%")
                                ->orWhere('freezing_time_actual', 'like', "%{$search}%")
                                ->orWhere('standard_temp', 'like', "%{$search}%");
                        })

                        ->orWhereHas('kartoning', function ($qk) use ($search) {
                            $qk->where('carton_code', 'like', "%{$search}%")
                                ->orWhere('carton_condition', 'like', "%{$search}%")
                                ->orWhere('carton_weight_standard', 'like', "%{$search}%")
                                ->orWhere('carton_weight_actual', 'like', "%{$search}%")
                                ->orWhere('avg_weight', 'like', "%{$search}%")
                                ->orWhere('content_rtg', 'like', "%{$search}%");
                        });

                });

            });

        });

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

        $reports = $query->paginate(10)
            ->withQueryString();

        // Hitung ketidaksesuaian
        foreach ($reports as $report) {
            $count = 0;

            foreach ($report->details as $detail) {
                if ($detail->verif_after === 'x') {
                    $count++;
                    continue;
                }

                if (optional($detail->kartoning)->carton_condition === 'x') {
                    $count++;
                }
            }

            $report->ketidaksesuaian = $count;
        }

        $areas = auth()->user()->hasAnyRole(['admin', 'superadmin'])
            ? Area::orderBy('name')->get()
            : collect();

        return view('report_freez_packagings.index', compact('reports', 'areas'));
    }

    public function create()
    {
        $areas = Area::all();
        $products = Product::selectRaw('MIN(uuid) as uuid, product_name')
            ->groupBy('product_name')
            ->get();
        return view('report_freez_packagings.create', compact('areas', 'products'));
    }

    public function store(Request $request)
    {

        DB::beginTransaction();

        try {
            $shift = auth()->user()->hasRole('QC Inspector')
            ? session('shift_number') . '-' . session('shift_group')
            : ($request->shift ?? 'NON-SHIFT');

            // Simpan header report
            $report = ReportFreezPackaging::create([
                'uuid' => Str::uuid(),
                'area_uuid' => Auth::user()->area_uuid,
                'date' => $request->date,
                'shift' => $shift,
                'created_by' => Auth::user()->name,
                'notes' => $request->notes,
            ]);

            // Simpan detail, freezing, dan kartoning
            foreach ($request->details as $key => $detail) {
                $src = $this->resolveProdCode($detail['production_code'] ?? null, $detail['product_uuid'] ?? null);

                $detailModel = $report->details()->create([
                    'uuid' => Str::uuid(),
                    'product_uuid' => $detail['product_uuid'],
                    'production_code' => $src['prod_code'],
                    'source_type'     => $src['source_type'],
                    'source_uuid'     => $src['source_uuid'],
                    'best_before' => $detail['best_before'],
                    'start_time' => $detail['start_time'] ?? null,
                    'end_time' => $detail['end_time'] ?? null,
                    'corrective_action' => $detail['corrective_action'] ?? null,
                    'verif_after' => $detail['verif_after'] ?? null,
                    'start_time' => $detail['start_time'] ?? null,
                    'gramase' => $src['gramase'] ?? $this->numericOrNull($detail['gramase'] ?? null),
                    'release_status' => $detail['release_status'] ?? null,
                    'notes' => $detail['notes'] ?? null,
                ]);

                if ($request->file("details.$key.documentation")) {

                    foreach ($request->file("details.$key.documentation") as $image) {

                        if (!$image->isValid()) {
                            continue;
                        }

                        $path = $image->store(
                            'freez-packaging-documentation',
                            'public'
                        );

                        $detailModel->documentations()->create([
                            'uuid' => Str::uuid(),
                            'image' => $path,
                        ]);
                    }
                }

                $freezing = $detailModel->freezing()->create([
                    'uuid' => Str::uuid(),
                    'detail_uuid' => $detailModel->uuid,
                    'start_product_temp' => $detail['freezing']['start_product_temp'] ?? null,
                    'standard_temp' => $detail['freezing']['standard_temp'] ?? null,
                    'iqf_room_temp' => $detail['freezing']['iqf_room_temp'] ?? null,
                    'iqf_suction_temp' => $detail['freezing']['iqf_suction_temp'] ?? null,
                    'freezing_time_display' => $detail['freezing']['freezing_time_display'] ?? null,
                    'freezing_time_actual' => $detail['freezing']['freezing_time_actual'] ?? null,
                    'iqf_machine' => $detail['freezing']['iqf_machine'] ?? null,
                    'machine_type' => $detail['freezing']['machine_type'] ?? null,
                    'notes' => $detail['freezing']['notes'] ?? null,
                ]);

                foreach (($detail['freezing']['actual_temps'] ?? []) as $temp) {

                    if ($temp === null || $temp === '') {
                        continue;
                    }

                    $freezing->actualTemps()->create([
                        'uuid' => Str::uuid(),
                        'actual_temp' => $temp,
                    ]);
                }

                

                $detailModel->kartoning()->create([
                    'uuid' => Str::uuid(),
                    'detail_uuid' => $detailModel->uuid,
                    'carton_code' => $detail['kartoning']['carton_code'] ?? null,
                    'content_bag' => $detail['kartoning']['content_bag'] ?? null,
                    'content_binded' => $detail['kartoning']['content_binded'] ?? null,
                    'carton_weight_standard' => $detail['kartoning']['carton_weight_standard'] ?? null,
                    'carton_weight_actual' => $detail['kartoning']['carton_weight_actual'] ?? null,
                    'weight_1' => $detail['kartoning']['weight_1'] ?? null,
                    'weight_2' => $detail['kartoning']['weight_2'] ?? null,
                    'weight_3' => $detail['kartoning']['weight_3'] ?? null,
                    'weight_4' => $detail['kartoning']['weight_4'] ?? null,
                    'weight_5' => $detail['kartoning']['weight_5'] ?? null,
                    'avg_weight' => $detail['kartoning']['avg_weight'] ?? null,
                    'content_rtg' => $detail['kartoning']['content_rtg'] ?? null,
                    'carton_condition' => $detail['kartoning']['carton_condition'] ?? null,
                    'label_condition' => $detail['kartoning']['label_condition'] ?? null,
                    'notes' => $detail['kartoning']['notes'] ?? null,
                ]);

                if ($request->hasFile("details.$key.kartoning_documentation")) {

                    foreach (
                        $request->file("details.$key.kartoning_documentation")
                        as $image
                    ) {

                        if (!$image->isValid()) {
                            continue;
                        }

                        $path = $image->store(
                            'kartoning-documentation',
                            'public'
                        );

                        $detailModel->kartoningDocumentations()->create([
                            'uuid' => Str::uuid(),
                            'image' => $path,
                        ]);
                    }
                }
            }

            DB::commit();
            return redirect()->route('report_freez_packagings.index')->with('success', 'Data berhasil disimpan');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
        }
    }

    private const PROD_CODE_LOOKBACK_DAYS = 1; // hari ini + kemarin

    public function getProdCodeOptions(Request $request)
    {
        $productName = Product::where('uuid', $request->product_uuid)->value('product_name');
        if (!$productName) return response()->json([]);

        $to   = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();
        $from = $to->copy()->subDays(self::PROD_CODE_LOOKBACK_DAYS);

        $rows = DetailMdProduct::with('report:uuid,date')
            ->whereHas('product', fn ($q) => $q->where('product_name', $productName))
            ->whereNotNull('production_code')->where('production_code', '!=', '')
            ->whereHas('report', fn ($q) => $q->where('is_audit', false)
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()]))
            ->get();

        return response()->json(
            $rows->sortByDesc(fn ($d) => Carbon::parse($d->report->date))
                ->unique(fn ($d) => mb_strtoupper(trim($d->production_code)))
                ->map(fn ($d) => [
                    'value'   => 'md_product:' . $d->uuid,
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
        $prefix = 'md_product:';

        if ($raw === '') return $none;

        if (str_starts_with($raw, $prefix)) {
            $src = DetailMdProduct::with('product')
                ->where('uuid', substr($raw, strlen($prefix)))
                ->whereHas('report', fn ($q) => $q->where('is_audit', false))
                ->first();

            $name = fn ($v) => mb_strtolower(trim((string) $v));
            $rowProduct = Product::where('uuid', $productUuid)->value('product_name');

            return ($src && $name($src->product?->product_name) === $name($rowProduct))
                ? [
                    'prod_code'   => $src->production_code,
                    'gramase'     => $src->gramase,
                    'source_type' => 'md_product',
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
        $report = ReportFreezPackaging::where('uuid', $uuid)->firstOrFail();
        $report->delete();
        return redirect()->route('report_freez_packagings.index')->with('success', 'Data berhasil dihapus');
    }

    public function addDetailForm($uuid)
    {
        $report = ReportFreezPackaging::where('uuid', $uuid)->firstOrFail();
        $products = Product::selectRaw('MIN(uuid) as uuid, product_name')
            ->groupBy('product_name')
            ->get();
        return view('report_freez_packagings.add-detail', compact('report', 'products'));
    }

    public function storeDetail(Request $request, $uuid)
    {
        $report = ReportFreezPackaging::where('uuid', $uuid)->firstOrFail();
        $details = $request->input('details', []);

        foreach ($details as $key => $item) {
            $src = $this->resolveProdCode($item['production_code'] ?? null, $item['product_uuid'] ?? null);

            $detail = new DetailFreezPackaging([
                'report_uuid' => $report->uuid,
                'product_uuid' => $item['product_uuid'],
                'production_code' => $src['prod_code'],
                'source_type'     => $src['source_type'],
                'source_uuid'     => $src['source_uuid'],
                'best_before' => $item['best_before'],
                'start_time' => now()->setTimeFromTimeString($item['start_time']),
                'end_time' => now()->setTimeFromTimeString($item['end_time']),
                'corrective_action' => $item['corrective_action'],
                'verif_after' => $item['verif_after'],
                'gramase' => $src['gramase'] ?? $this->numericOrNull($detail['gramase'] ?? null),
                'release_status' => $item['release_status'] ?? null,
                'notes' => $item['notes'] ?? null,
            ]);
            $detail->save();

            if ($request->hasFile("details.$key.documentation")) {

                foreach ($request->file("details.$key.documentation") as $image) {

                    if (!$image->isValid()) {
                        continue;
                    }

                    $path = $image->store(
                        'freez-packaging-documentation',
                        'public'
                    );

                    $detail->documentations()->create([
                        'uuid'  => Str::uuid(),
                        'image' => $path,
                    ]);
                }
            }

            $freezing = $detail->freezing()->create([
                'iqf_room_temp' => $item['freezing']['iqf_room_temp'] ?? null,
                'standard_temp' => $item['freezing']['standard_temp'] ?? null,
                'iqf_suction_temp' => $item['freezing']['iqf_suction_temp'] ?? null,
                'freezing_time_display' => $item['freezing']['freezing_time_display'] ?? null,
                'freezing_time_actual' => $item['freezing']['freezing_time_actual'] ?? null,
                'iqf_machine' => $item['freezing']['iqf_machine'] ?? null,
                'machine_type' => $item['freezing']['machine_type'] ?? null,
                'notes' => $item['freezing']['notes'] ?? null,
            ]);

            foreach (($item['freezing']['actual_temps'] ?? []) as $temp) {

                if ($temp === null || $temp === '') {
                    continue;
                }

                $freezing->actualTemps()->create([
                    'actual_temp' => $temp,
                ]);
            }

            $detail->kartoning()->create([
                // 'carton_code' => $item['kartoning']['carton_code'],
                'content_bag' => $item['kartoning']['content_bag'],
                'content_binded' => $item['kartoning']['content_binded'],
                'carton_weight_standard' => $item['kartoning']['carton_weight_standard'],
                // 'carton_weight_actual' => $item['kartoning']['carton_weight_actual'],
                'weight_1' => $item['kartoning']['weight_1'] ?? null,
                'weight_2' => $item['kartoning']['weight_2'] ?? null,
                'weight_3' => $item['kartoning']['weight_3'] ?? null,
                'weight_4' => $item['kartoning']['weight_4'] ?? null,
                'weight_5' => $item['kartoning']['weight_5'] ?? null,
                'avg_weight' => $item['kartoning']['avg_weight'] ?? null,
                'content_rtg' => $item['kartoning']['content_rtg'] ?? null,
                'carton_condition' => $item['kartoning']['carton_condition'] ?? null,
                'label_condition' => $item['kartoning']['label_condition'] ?? null,
                'notes' => $item['kartoning']['notes'] ?? null,
            ]);

            // Upload dokumentasi kartoning
            if ($request->hasFile("details.$key.kartoning_documentation")) {

                foreach ($request->file("details.$key.kartoning_documentation") as $image) {

                    if (!$image->isValid()) {
                        continue;
                    }

                    $path = $image->store(
                        'kartoning-documentation',
                        'public'
                    );

                    $detail->kartoningDocumentations()->create([
                        'uuid' => Str::uuid(),
                        'image' => $path,
                    ]);
                }
            }
        }

        return redirect()->route('report_freez_packagings.index')->with('success', 'Detail berhasil ditambahkan.');
    }

    public function approve($id)
    {
        $report = ReportFreezPackaging::findOrFail($id);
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
        $report = ReportFreezPackaging::findOrFail($id);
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
        $report = ReportFreezPackaging::with([
            'area',
            'details.product',
            'details.freezing.actualTemps',
            'details.kartoning',
            'details.documentations',
            'details.kartoningDocumentations'
        ])->where('uuid', $uuid)->firstOrFail();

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

        $formNumber = \App\Models\FormNumber::get($report->area->uuid, 'report_freez_packagings');

        $pdf = Pdf::loadView('report_freez_packagings.export_pdf', [
            'report' => $report,
            'createdQr' => $createdQrBase64,
            'approvedQr' => $approvedQrBase64,
            'knownQr' => $knownQrBase64,
            'formNumber' => $formNumber,
        ])
        ->setPaper('a4', 'portrait');

        return $pdf->stream('laporan-pembekuan-kartoning.pdf');
    }

    public function edit($uuid)
    {
        $report = ReportFreezPackaging::with([
            'details.product',
            'details.freezing.actualTemps',
            'details.kartoning',
            'details.documentations',
            'details.kartoningDocumentations',
        ])->where('uuid', $uuid)->firstOrFail();

        $areas = Area::all();

        $products = Product::selectRaw('MIN(uuid) as uuid, product_name, MAX(shelf_life) as shelf_life, MAX(created_at) as created_at')
            ->groupBy('product_name')
            ->get();

        $mapDocs = fn ($docs) => $docs->map(fn ($doc) => [
            'uuid'  => $doc->uuid,
            'image' => $doc->image,
        ])->values()->toArray();

        $details = $report->details->map(fn ($d) => [
            'uuid'              => $d->uuid,
            // samakan dengan uuid yang ada di dropdown produk
            'product_uuid'      => $products->firstWhere('product_name', $d->product?->product_name)?->uuid ?? $d->product_uuid,
            'gramase'           => $d->gramase ?? $d->product?->nett_weight,
            'production_code'   => $d->production_code,
            'source_type'       => $d->source_type,
            'source_uuid'       => $d->source_uuid,
            'best_before'       => $d->best_before,
            'start_time'        => $d->start_time,
            'end_time'          => $d->end_time,
            'corrective_action' => $d->corrective_action,
            'release_status'    => $d->release_status,
            'notes'             => $d->notes,
            'verif_after'       => $d->verif_after,
            'documentations'           => $mapDocs($d->documentations),
            'kartoning_documentations' => $mapDocs($d->kartoningDocumentations),
            'freezing' => $d->freezing ? [
                'iqf_machine'           => $d->freezing->iqf_machine,
                'machine_type'          => $d->freezing->machine_type,
                'notes'                 => $d->freezing->notes,
                'start_product_temp'    => $d->freezing->start_product_temp,
                'end_product_temp'      => $d->freezing->end_product_temp,
                'actual_temps'          => $d->freezing->actualTemps->pluck('actual_temp')->values()->toArray(),
                'standard_temp'         => $d->freezing->standard_temp,
                'iqf_room_temp'         => $d->freezing->iqf_room_temp,
                'iqf_suction_temp'      => $d->freezing->iqf_suction_temp,
                'freezing_time_display' => $d->freezing->freezing_time_display,
                'freezing_time_actual'  => $d->freezing->freezing_time_actual,
            ] : null,
            'kartoning' => $d->kartoning ? [
                'carton_code'            => $d->kartoning->carton_code,
                'carton_condition'       => $d->kartoning->carton_condition,
                'label_condition'        => $d->kartoning->label_condition,
                'content_bag'            => $d->kartoning->content_bag,
                'content_binded'         => $d->kartoning->content_binded,
                'content_rtg'            => $d->kartoning->content_rtg,
                'carton_weight_standard' => $d->kartoning->carton_weight_standard,
                'carton_weight_actual'   => $d->kartoning->carton_weight_actual,
                'weight_1'               => $d->kartoning->weight_1,
                'weight_2'               => $d->kartoning->weight_2,
                'weight_3'               => $d->kartoning->weight_3,
                'weight_4'               => $d->kartoning->weight_4,
                'weight_5'               => $d->kartoning->weight_5,
                'avg_weight'             => $d->kartoning->avg_weight,
                'notes'                  => $d->kartoning->notes,
            ] : null,
        ])->values();

        return view('report_freez_packagings.edit', compact('report', 'areas', 'products', 'details'));
    }

    public function update(Request $request, $uuid)
    {
        $report = ReportFreezPackaging::with([
            'details.documentations',
            'details.freezing.actualTemps',
            'details.kartoning'
        ])->where('uuid', $uuid)->firstOrFail();

        $oldUuids  = $report->details->pluck('uuid')->all();

        DB::beginTransaction();

        try {

            $report->update([
                'date'  => $request->date,
                'shift' => $request->shift,
                'notes' => $request->notes,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Simpan dokumentasi lama
            |--------------------------------------------------------------------------
            */
            $oldDocumentations = [];
            $oldKartoningDocumentations = [];

            foreach ($report->details as $oldDetail) {

                $oldDocumentations[$oldDetail->uuid] =
                    $oldDetail->documentations->map(function ($doc) {
                        return [
                            'uuid'  => $doc->uuid,
                            'image' => $doc->image,
                        ];
                    })->toArray();

                $oldKartoningDocumentations[$oldDetail->uuid] =
                    $oldDetail->kartoningDocumentations
                        ->map(function ($doc) {
                            return [
                                'uuid'  => $doc->uuid,
                                'image' => $doc->image,
                            ];
                        })->toArray();

                if ($oldDetail->freezing) {
                    $oldDetail->freezing->actualTemps()->delete();
                    $oldDetail->freezing()->delete();
                }

                $oldDetail->kartoning()->delete();
            }

            // hapus setelah backup selesai
            foreach ($report->details as $oldDetail) {
                $oldDetail->documentations()->delete();
                $oldDetail->kartoningDocumentations()->delete();
            }

            $report->details()->delete();

            /*
            |--------------------------------------------------------------------------
            | Simpan detail baru
            |--------------------------------------------------------------------------
            */
            foreach ($request->details ?? [] as $key => $detail) {

            $oldDetailUuid = $detail['uuid'] ?? null;
            $src = $this->resolveProdCode($detail['production_code'] ?? null, $detail['product_uuid'] ?? null);
            if (trim((string) ($detail['production_code'] ?? '')) !== '' && $src['prod_code'] === null) {
                throw ValidationException::withMessages([
                    'details' => 'Kode produksi tidak valid / tidak sesuai dengan produk.',
                ]);
            }

                $detailModel = $report->details()->create([
                    'uuid' => in_array($oldDetailUuid, $oldUuids, true) ? $oldDetailUuid : (string) Str::uuid(),
                    'product_uuid'      => $detail['product_uuid'],
                    'production_code' => $src['prod_code'],
                    'source_type'     => $src['source_type'],
                    'source_uuid'     => $src['source_uuid'],
                    'best_before'       => $detail['best_before'],
                    'start_time'        => $detail['start_time'] ?? null,
                    'end_time'          => $detail['end_time'] ?? null,
                    'corrective_action' => $detail['corrective_action'] ?? null,
                    'verif_after'       => $detail['verif_after'] ?? null,
                    'gramase' => $src['gramase'] ?? $this->numericOrNull($detail['gramase'] ?? null),
                    'release_status'    => $detail['release_status'] ?? null,
                    'notes'             => $detail['notes'] ?? null,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Restore dokumentasi lama
                |--------------------------------------------------------------------------
                */
                if (
                    $oldDetailUuid &&
                    isset($oldDocumentations[$oldDetailUuid])
                ) {

                    $deletedDocs = $detail['delete_documentations'] ?? [];

                    foreach ($oldDocumentations[$oldDetailUuid] as $doc) {

                        if (in_array($doc['uuid'], $deletedDocs)) {

                            if (
                                !empty($doc['image']) &&
                                Storage::disk('public')->exists($doc['image'])
                            ) {
                                Storage::disk('public')->delete($doc['image']);
                            }

                            continue;
                        }

                        $detailModel->documentations()->create([
                            'uuid'  => Str::uuid(),
                            'image' => $doc['image'],
                        ]);
                    }
                }

                if (
                    $oldDetailUuid &&
                    isset($oldKartoningDocumentations[$oldDetailUuid])
                ) {

                    $deletedDocs =
                        $detail['delete_kartoning_documentations'] ?? [];

                    foreach (
                        $oldKartoningDocumentations[$oldDetailUuid]
                        as $doc
                    ) {

                        if (in_array($doc['uuid'], $deletedDocs)) {

                            if (
                                !empty($doc['image']) &&
                                Storage::disk('public')->exists($doc['image'])
                            ) {
                                Storage::disk('public')->delete(
                                    $doc['image']
                                );
                            }

                            continue;
                        }

                        $detailModel
                            ->kartoningDocumentations()
                            ->create([
                                'uuid' => Str::uuid(),
                                'image' => $doc['image'],
                            ]);
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Upload dokumentasi baru
                |--------------------------------------------------------------------------
                */
                if ($request->hasFile("details.$key.documentation")) {

                    foreach ($request->file("details.$key.documentation") as $image) {

                        if (!$image->isValid()) {
                            continue;
                        }

                        $path = $image->store(
                            'freez-packaging-documentation',
                            'public'
                        );

                        $detailModel->documentations()->create([
                            'uuid'  => Str::uuid(),
                            'image' => $path,
                        ]);
                    }
                }

                if ($request->hasFile(
                    "details.$key.kartoning_documentation"
                )) {

                    foreach (
                        $request->file(
                            "details.$key.kartoning_documentation"
                        ) as $image
                    ) {

                        if (!$image->isValid()) {
                            continue;
                        }

                        $path = $image->store(
                            'kartoning-documentation',
                            'public'
                        );

                        $detailModel
                            ->kartoningDocumentations()
                            ->create([
                                'uuid' => Str::uuid(),
                                'image' => $path,
                            ]);
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Freezing
                |--------------------------------------------------------------------------
                */
                $freezing = $detailModel->freezing()->create([
                    'uuid' => Str::uuid(),
                    'detail_uuid' => $detailModel->uuid,
                    'start_product_temp' => $detail['freezing']['start_product_temp'] ?? null,
                    'standard_temp' => $detail['freezing']['standard_temp'] ?? null,
                    'iqf_room_temp' => $detail['freezing']['iqf_room_temp'] ?? null,
                    'iqf_suction_temp' => $detail['freezing']['iqf_suction_temp'] ?? null,
                    'freezing_time_display' => $detail['freezing']['freezing_time_display'] ?? null,
                    'freezing_time_actual' => $detail['freezing']['freezing_time_actual'] ?? null,
                    'iqf_machine' => $detail['freezing']['iqf_machine'] ?? null,
                    'machine_type' => $detail['freezing']['machine_type'] ?? null,
                    'notes' => $detail['freezing']['notes'] ?? null,
                ]);

                foreach (($detail['freezing']['actual_temps'] ?? []) as $temp) {

                    if ($temp === null || $temp === '') {
                        continue;
                    }

                    $freezing->actualTemps()->create([
                        'uuid' => Str::uuid(),
                        'actual_temp' => $temp,
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Kartoning
                |--------------------------------------------------------------------------
                */
                $detailModel->kartoning()->create([
                    'uuid' => Str::uuid(),
                    'detail_uuid' => $detailModel->uuid,
                    'carton_code' => $detail['kartoning']['carton_code'] ?? null,
                    'content_bag' => $detail['kartoning']['content_bag'] ?? null,
                    'content_binded' => $detail['kartoning']['content_binded'] ?? null,
                    'carton_weight_standard' => $detail['kartoning']['carton_weight_standard'] ?? null,
                    'carton_weight_actual' => $detail['kartoning']['carton_weight_actual'] ?? null,
                    'weight_1' => $detail['kartoning']['weight_1'] ?? null,
                    'weight_2' => $detail['kartoning']['weight_2'] ?? null,
                    'weight_3' => $detail['kartoning']['weight_3'] ?? null,
                    'weight_4' => $detail['kartoning']['weight_4'] ?? null,
                    'weight_5' => $detail['kartoning']['weight_5'] ?? null,
                    'avg_weight' => $detail['kartoning']['avg_weight'] ?? null,
                    'content_rtg' => $detail['kartoning']['content_rtg'] ?? null,
                    'carton_condition' => $detail['kartoning']['carton_condition'] ?? null,
                    'label_condition' => $detail['kartoning']['label_condition'] ?? null,
                    'notes' => $detail['kartoning']['notes'] ?? null,
                ]);
            }

            DB::commit();

            return redirect()
        ->route($report->is_audit ? 'report_freez_packagings.audit' : 'report_freez_packagings.index')
        ->with('success', $report->is_audit
            ? 'Data audit berhasil diperbarui.'
            : 'Data berhasil diperbarui.');

        } catch (\Throwable $e) {

            DB::rollBack();

            return back()->with(
                'error',
                'Gagal memperbarui data: ' . $e->getMessage()
            );
        }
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
            $periodLabel = $dateFrom->format('d/m/Y') . ' - ' . $dateTo->format('d/m/Y');
        }

        $reports = ReportFreezPackaging::operasional()
            ->with([
                'details.product',
                'details.freezing.actualTemps',
                'details.kartoning',
            ])
            ->where('area_uuid', auth()->user()->area_uuid)
            ->whereBetween('date', [
                $dateFrom->toDateString(),
                $dateTo->toDateString()
            ])
            ->orderBy('date')
            ->orderBy('shift')
            ->get();

        $filename = 'Freez_Packaging_' .
            $dateFrom->format('Ymd') . '_' .
            $dateTo->format('Ymd') . '.xlsx';

        return Excel::download(
            new FreezPackagingExport($reports, $periodLabel),
            $filename
        );
    }
}