<?php

namespace App\Http\Controllers;

use App\Models\ReportSiomay;
use App\Models\DetailSiomay;
use App\Models\RmSiomay;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Area;
use App\Models\ReportSteamerCooking;
use App\Models\SteamerCookingDetail;
use App\Models\DetailProcessProd;
use App\Models\DetailPackagingVerif;
use App\Models\DetailMdProduct;
use App\Models\DetailFreezPackaging;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Exports\SiomayExport;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use App\Traits\HasBulkApproval;
use App\Traits\HasBulkPdfExport;
use App\Traits\HasSortableReport;
use App\Http\Controllers\Traits\HasAuditController;
use App\Http\Controllers\Traits\HasExcelImport;
use App\Http\Controllers\Concerns\GuardsLinkedSources;
use Illuminate\Validation\ValidationException;

class ReportSiomayController extends Controller
{
    use HasBulkApproval, HasBulkPdfExport, HasSortableReport, HasAuditController, GuardsLinkedSources;

    protected function auditModel(): string { return ReportSiomay::class; }
    protected function auditRoutePrefix(): string { return 'report_siomays'; }
    protected function auditViewPrefix(): string { return 'report_siomays'; }
    protected function auditRelations(): array
    {
        return ['product', 'area', 'details.rawMaterials.rawMaterial'];
    }
    protected function auditSearchColumns(): array { return ['production_code', 'shift', 'created_by']; }
    protected function auditDateColumn(): string { return 'date'; }
    protected function auditTimeColumn(): string { return 'created_at'; }
    protected function auditPlanColumn(): ?string { return null; }

    protected string $bulkModel = ReportSiomay::class;

    protected function getBulkExportModelClass(): string
    {
        return ReportSiomay::class;
    }

    protected function getBulkExportView(): string
    {
        return 'report_siomays.export_pdf';
    }

    protected function getBulkExportEagerLoad(): array
    {
        return ['product',
            'area',
            'details.rawMaterials.rawMaterial',];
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
        return 'laporan_siomay';
    }

    use HasExcelImport;

    protected function getImportModelClass(): string
    {
        return ReportSiomay::class;
    }

    protected function getTemplateFilename(): string
    {
        return 'template-import-kulit-siomay-gyoza.xlsx';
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
        $query = ReportSiomay::operasional()->with([
            'product',
            'area',
            'details.rawMaterials.rawMaterial',
        ]);

        if (
            auth()->user()->hasAnyRole(['admin', 'superadmin']) &&
            $request->filled('area')
        ) {
            $query->where('area_uuid', $request->area);
        }

        // 🔍 SEARCH
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {

                // 🔹 HEADER REPORT
                $q->where('production_code', 'like', "%{$search}%")
                ->orWhere('date', 'like', "%{$search}%")
                ->orWhere('shift', 'like', "%{$search}%")
                ->orWhere('start_time', 'like', "%{$search}%")
                ->orWhere('end_time', 'like', "%{$search}%")
                ->orWhere('created_by', 'like', "%{$search}%")
                ->orWhere('known_by', 'like', "%{$search}%")
                ->orWhere('approved_by', 'like', "%{$search}%");

                // 🔹 PRODUCT
                $q->orWhereHas('product', function ($p) use ($search) {
                    $p->where('product_name', 'like', "%{$search}%")
                    ->orWhere('production_code', 'like', "%{$search}%");
                });

                // 🔹 AREA
                $q->orWhereHas('area', function ($a) use ($search) {
                    $a->where('name', 'like', "%{$search}%");
                });

                // 🔹 DETAIL PROSES SIOMAY
                $q->orWhereHas('details', function ($d) use ($search) {

                    $d->where('time', 'like', "%{$search}%")
                    ->orWhere('process_step', 'like', "%{$search}%")
                    ->orWhere('duration', 'like', "%{$search}%")
                    ->orWhere('pressure', 'like', "%{$search}%")
                    ->orWhere('target_temperature', 'like', "%{$search}%")
                    ->orWhere('actual_temperature', 'like', "%{$search}%")
                    ->orWhere('color', 'like', "%{$search}%")
                    ->orWhere('aroma', 'like', "%{$search}%")
                    ->orWhere('taste', 'like', "%{$search}%")
                    ->orWhere('texture', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");

                    // 🔹 RAW MATERIAL
                    $d->orWhereHas('rawMaterials', function ($rm) use ($search) {

                        $rm->where('amount', 'like', "%{$search}%")
                        ->orWhere('sensory', 'like', "%{$search}%");

                        // 🔹 RAW MATERIAL MASTER
                        $rm->orWhereHas('rawMaterial', function ($rmm) use ($search) {
                            $rmm->where('material_name', 'like', "%{$search}%");
                        });
                    });
                });
            });
        }

        // 🔽 SORTING
        $this->applyReportSort($query, $request, [
            'report_date_column' => 'date',
            'production_code' => [
                'relation' => 'details',
                'column' => 'production_code',
            ],
        ]);

        // 📅 FILTER TANGGAL REPORT
        if ($request->filled('report_date')) {
            $query->whereDate('date', $request->report_date);
        }

        $reports = $query->paginate(10)->withQueryString();

        // 🔥 HITUNG KETIDAKSESUAIAN
        $reports->getCollection()->transform(function ($report) {
            $totalKetidaksesuaian = 0;

            foreach ($report->details as $detail) {

                // 🔹 DETAIL PROSES
                if (
                    $detail->color === 'Tidak OK' ||
                    $detail->aroma === 'Tidak OK' ||
                    $detail->taste === 'Tidak OK' ||
                    $detail->texture === 'Tidak OK'
                ) {
                    $totalKetidaksesuaian++;
                }

                // 🔹 RAW MATERIAL
                if ($detail->rawMaterials) {
                    $totalKetidaksesuaian += $detail->rawMaterials
                        ->filter(fn ($rm) => $rm->sensory === 'Tidak OK')
                        ->count();
                }
            }

            $report->ketidaksesuaian = $totalKetidaksesuaian;
            return $report;
        });

        if (auth()->user()->hasAnyRole(['admin', 'superadmin'])) {

            $areas = Area::orderBy('name')->get();

        } else {

            $areas = collect();
        }

        return view('report_siomays.index', compact('reports', 'areas'));
    }

    public function create()
    {
        $products = Product::selectRaw('MIN(uuid) as uuid, product_name')
            ->groupBy('product_name')
            ->get();
        $rawMaterials = RawMaterial::all();
        return view('report_siomays.create', compact('products', 'rawMaterials'));
    }

    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $shift = auth()->user()->hasRole('QC Inspector')
            ? session('shift_number') . '-' . session('shift_group')
            : ($request->shift ?? 'NON-SHIFT');

            // 1. Simpan HEADER laporan
            $report = ReportSiomay::create([
                'uuid' => Str::uuid(),
                'area_uuid' => Auth::user()->area_uuid,
                'date' => $request->date,
                'shift' => $shift,
                'product_uuid' => $request->product_uuid,
                'production_code' => $request->production_code,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'sensory' => $request->sensory,
                'created_by' => Auth::user()->name,
                'product_uuid' => $request->product_uuid,
                'gramase' => $request->gramase,
            ]);

            // 2. Simpan DETAIL proses + raw materials per detail
            if ($request->has('details')) {
                foreach ($request->details as $detail) {
                    $detailModel = $report->details()->create([
                        'uuid' => Str::uuid(),
                        'time' => $detail['time'] ?? null,
                        'process_step' => $detail['process_step'] ?? null,
                        'duration' => $detail['duration'] ?? null,
                        'pressure' => $detail['pressure'] ?? null,
                        'target_temperature' => $detail['target_temperature'] ?? null,
                        'actual_temperature' => $detail['actual_temperature'] ?? null,
                        'color' => $detail['color'] ?? null,
                        'aroma' => $detail['aroma'] ?? null,
                        'taste' => $detail['taste'] ?? null,
                        'texture' => $detail['texture'] ?? null,
                        'notes' => $detail['notes'] ?? null,
                        'mixing_paddle_on' => isset($detail['mixing_paddle']) && $detail['mixing_paddle'] === 'on',
                        'mixing_paddle_off' => isset($detail['mixing_paddle']) && $detail['mixing_paddle'] === 'off',
                    ]);

                    // simpan raw materials untuk detail ini
                    if (isset($detail['raw_materials'])) {
                        foreach ($detail['raw_materials'] as $rm) {
                            if (!empty($rm['raw_material_uuid'])) {
                                $detailModel->rawMaterials()->create([
                                    'uuid' => Str::uuid(),
                                    'raw_material_uuid' => $rm['raw_material_uuid'],
                                    'amount' => $rm['amount'] ?? null,
                                    'sensory' => $rm['sensory'] ?? null,
                                ]);
                            }
                        }
                    }
                }
            }

            DB::commit();
            return redirect()->route('report_siomays.index')->with('success', 'Laporan berhasil disimpan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function destroy($uuid)
    {
        $report = ReportSiomay::where('uuid', $uuid)->firstOrFail();

        try {
            if (!$report->is_audit) {
                $this->abortIfUsedInSteamer([$report->uuid], 'siomay');
            }
        } catch (ValidationException $e) {
            return back()->with('error', $e->validator->errors()->first('details'));
        }

        $report->delete();

        return redirect()->route('report_siomays.index')->with('success', 'Laporan berhasil dihapus');
    }

    public function known($id)
    {
        $report = ReportSiomay::findOrFail($id);
        $user = Auth::user();

        if ($report->known_by) {
            return redirect()->back()->with('error', 'Laporan sudah diketahui.');
        }

        $report->known_by = $user->name;
        $report->save();

        return redirect()->back()->with('success', 'Laporan berhasil diketahui.');
    }

    public function approve($id)
    {
        $report = ReportSiomay::findOrFail($id);
        $user = Auth::user();

        if ($report->approved_by) {
            return redirect()->back()->with('error', 'Laporan sudah disetujui.');
        }

        $report->approved_by = $user->name;
        $report->approved_at = now();
        $report->save();

        return redirect()->back()->with('success', 'Laporan berhasil disetujui.');
    }

    public function exportPdf($uuid)
    {
        $report = ReportSiomay::with([
            'product',
            'area',
            'details.rawMaterials.rawMaterial',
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

        $formNumber = \App\Models\FormNumber::get($report->area->uuid, 'report_siomays');

        $pdf = Pdf::loadView('report_siomays.export_pdf', [
            'report' => $report,
            'createdQr' => $createdQrBase64,
            'approvedQr' => $approvedQrBase64,
            'knownQr' => $knownQrBase64,
            'formNumber' => $formNumber,
        ])
            ->setPaper('a4', 'landscape');

        return $pdf->stream('report_siomay_' . $report->uuid . '.pdf');
    }

    public function addDetail($reportUuid)
    {
        $report = ReportSiomay::where('uuid', $reportUuid)->firstOrFail();
        $rawMaterials = RawMaterial::all();

        return view('report_siomays.add_detail', compact('report', 'rawMaterials'));
    }

    public function storeDetail(Request $request, $reportUuid)
    {
        $report = ReportSiomay::where('uuid', $reportUuid)->firstOrFail();

        $detailData = $request->input('details')[0];

        $detail = new DetailSiomay();
        $detail->uuid = Str::uuid();
        $detail->report_uuid = $report->uuid;
        $detail->time = $detailData['time'] ?? null;
        $detail->process_step = $detailData['process_step'] ?? null;
        $detail->duration = $detailData['duration'] ?? null;
        $detail->pressure = $detailData['pressure'] ?? null;
        $detail->target_temperature = $detailData['target_temperature'] ?? null;
        $detail->actual_temperature = $detailData['actual_temperature'] ?? null;

        if (isset($detailData['mixing_paddle'])) {
            if ($detailData['mixing_paddle'] === 'on') {
                $detail->mixing_paddle_on = 1;
                $detail->mixing_paddle_off = 0;
            } else {
                $detail->mixing_paddle_on = 0;
                $detail->mixing_paddle_off = 1;
            }
        }

        $detail->color = $detailData['color'] ?? null;
        $detail->aroma = $detailData['aroma'] ?? null;
        $detail->taste = $detailData['taste'] ?? null;
        $detail->texture = $detailData['texture'] ?? null;
        $detail->notes = $detailData['notes'] ?? null;
        $detail->save();

        if (!empty($detailData['raw_materials'])) {
            foreach ($detailData['raw_materials'] as $rm) {
                if (!empty($rm['raw_material_uuid'])) {
                    $detail->rawMaterials()->create([
                        'uuid' => Str::uuid(),
                        'raw_material_uuid' => $rm['raw_material_uuid'],
                        'amount' => $rm['amount'] ?? null,
                        'sensory' => $rm['sensory'] ?? null,
                    ]);
                }
            }
        }

        return redirect()->route('report_siomays.index')
            ->with('success', 'Detail berhasil ditambahkan');
    }

    public function edit($uuid)
    {
        $report = ReportSiomay::with(['details.rawMaterials'])->where('uuid', $uuid)->firstOrFail();
        $products = Product::selectRaw('MIN(uuid) as uuid, product_name, MAX(shelf_life) as shelf_life, MAX(created_at) as created_at')
        ->groupBy('product_name')
        ->get();
        $rawMaterials = RawMaterial::all();

        return view('report_siomays.edit', compact('report', 'products', 'rawMaterials'));
    }

public function update(Request $request, $uuid)
{
    $report = ReportSiomay::where('uuid', $uuid)->firstOrFail();

    // produk tidak boleh diubah kalau sudah dipakai QM 10
    if (!$report->is_audit) {
        $oldName = $report->product?->product_name;
        $newName = Product::where('uuid', $request->product_uuid)->value('product_name');

        if ($oldName !== $newName
            && SteamerCookingDetail::usingSource('siomay', [$report->uuid])->exists()) {
            return back()->withInput()->with('error',
                'Produk tidak bisa diubah karena sudah dipakai di Verifikasi Pemasakan di Steamer (QM 10).');
        }
    }

    DB::beginTransaction();
    try {
        $oldCode = $report->production_code;
        $oldGram = $report->gramase;

        $report->update([
            'date' => $request->date,
            'shift' => $request->shift,
            'product_uuid' => $request->product_uuid,
            'production_code' => $request->production_code,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'sensory' => $request->sensory,
            'gramase' => $request->gramase,
        ]);

        if (!$report->is_audit) {
            $this->propagateToSteamer($report, $oldCode, $oldGram);
        }

        // Hapus detail & raw material lama
        foreach ($report->details as $d) {
            $d->rawMaterials()->delete();
            $d->delete();
        }

        foreach ($request->details ?? [] as $detail) {
            $detailModel = $report->details()->create([
                'uuid' => Str::uuid(),
                'time' => $detail['time'] ?? null,
                'process_step' => $detail['process_step'] ?? null,
                'duration' => $detail['duration'] ?? null,
                'pressure' => $detail['pressure'] ?? null,
                'target_temperature' => $detail['target_temperature'] ?? null,
                'actual_temperature' => $detail['actual_temperature'] ?? null,
                'color' => $detail['color'] ?? null,
                'aroma' => $detail['aroma'] ?? null,
                'taste' => $detail['taste'] ?? null,
                'texture' => $detail['texture'] ?? null,
                'notes' => $detail['notes'] ?? null,
                'mixing_paddle_on' => ($detail['mixing_paddle'] ?? null) === 'on',
                'mixing_paddle_off' => ($detail['mixing_paddle'] ?? null) === 'off',
            ]);

            foreach ($detail['raw_materials'] ?? [] as $rm) {
                if (!empty($rm['raw_material_uuid'])) {
                    $detailModel->rawMaterials()->create([
                        'uuid' => Str::uuid(),
                        'raw_material_uuid' => $rm['raw_material_uuid'],
                        'amount' => $rm['amount'] ?? null,
                        'sensory' => $rm['sensory'] ?? null,
                    ]);
                }
            }
        }

        DB::commit();

        return redirect()
            ->route($report->is_audit ? 'report_siomays.audit' : 'report_siomays.index')
            ->with('success', $report->is_audit
                ? 'Data audit berhasil diperbarui.'
                : 'Data berhasil diperbarui.');
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
    }
}

private function propagateToSteamer(ReportSiomay $report, $oldCode, $oldGram): void
{
    $codeChanged = $report->wasChanged('production_code') && filled($report->production_code);
    $gramChanged = $report->wasChanged('gramase') && filled($report->production_code);

    if (!$codeChanged && !$gramChanged) return;

    // baris detail QM 10 yang ter-link
    if ($codeChanged) {
        SteamerCookingDetail::usingSource('siomay', [$report->uuid])
            ->update(['production_code' => $report->production_code]);
    }

    // header QM 10 (tidak ter-link, dicocokkan lewat kode, produk, tanggal)
    $date = \Carbon\Carbon::parse($report->date);
    $productName = Product::where('uuid', $report->product_uuid)->value('product_name');
    $sameProduct = fn ($q) => $q->where('product_name', $productName);
    $matchCode = $codeChanged ? $oldCode : $report->production_code;

    if (blank($matchCode)) return;

    // kode yang juga ada di QM 03 tidak disentuh (QM 03 diutamakan)
    $usedByProcess = DetailProcessProd::where('production_code', $matchCode)
        ->whereHas('product', $sameProduct)
        ->whereHas('report', fn ($q) => $q->where('is_audit', false)
            ->whereBetween('date', [$date->copy()->subDay()->toDateString(), $date->copy()->addDay()->toDateString()]))
        ->exists();

    if ($usedByProcess) return;

    $steamers = ReportSteamerCooking::where('is_audit', false)
        ->where('product_code_range', $matchCode)
        ->whereBetween('date', [$date->toDateString(), $date->copy()->addDay()->toDateString()])
        ->whereHas('product', $sameProduct)
        ->get();

    foreach ($steamers as $steamer) {
        // gramase yang diisi manual (beda dari sumber lama) tidak ditimpa
        $updateGram = $gramChanged && $steamer->gramase == $oldGram;

        $data = [];
        if ($codeChanged) $data['product_code_range'] = $report->production_code;
        if ($updateGram) $data['gramase'] = $report->gramase;

        if ($data) $steamer->update($data);
        if (!$updateGram) continue;

        $gram = ['gramase' => $report->gramase];
        $detailUuids = SteamerCookingDetail::whereIn('batch_uuid', $steamer->batches()->pluck('uuid'))
            ->pluck('uuid')->all();

        $pack = DetailPackagingVerif::usingSource('steamer', $detailUuids);
        $packUuids = (clone $pack)->pluck('uuid')->all();
        $pack->update($gram);

        $md = DetailMdProduct::usingSource('packaging_verif', $packUuids);
        $mdUuids = (clone $md)->pluck('uuid')->all();
        $md->update($gram);

        DetailFreezPackaging::usingSource('md_product', $mdUuids)->update($gram);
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
            $periodLabel = $dateFrom->format('d/m/Y') . ' – ' . $dateTo->format('d/m/Y');
        }
    
        $reports = ReportSiomay::operasional()
            ->with([
                'product',
                'details.rawMaterials.rawMaterial',
            ])
            ->where('area_uuid', auth()->user()->area_uuid)
            ->whereBetween('date', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->orderBy('date')
            ->orderBy('shift')
            ->get();
    
        $filename = 'Siomay_'
            . $dateFrom->format('Ymd') . '_'
            . $dateTo->format('Ymd') . '.xlsx';
    
        return Excel::download(new SiomayExport($reports, $periodLabel), $filename);
    }
}