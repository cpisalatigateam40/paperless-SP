<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ReportPackagingVerif;
use App\Models\DetailPackagingVerif;
use App\Models\DetailBoilingTank;
use App\Models\DetailMdProduct;
use App\Models\DetailSmokeHouse;
use App\Models\Area;
use App\Models\ChecklistPackagingDetail;
use App\Models\SteamerCookingDetail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Exports\PackagingVerifExport;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use App\Traits\HasBulkApproval;
use App\Models\Product;
use App\Traits\HasBulkPdfExport;
use Illuminate\Support\Facades\Storage;
use App\Traits\HasSortableReport;
use App\Http\Controllers\Traits\HasAuditController;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Concerns\GuardsLinkedSources;
use Illuminate\Support\Facades\DB;

class ReportPackagingVerifController extends Controller
{
    use HasBulkApproval, HasBulkPdfExport, HasSortableReport, HasAuditController, GuardsLinkedSources;

    protected function auditModel(): string { return ReportPackagingVerif::class; }
    protected function auditRoutePrefix(): string { return 'report_packaging_verifs'; }
    protected function auditViewPrefix(): string { return 'report_packaging_verifs'; }
    protected function auditRelations(): array
    {
        return ['area', 'section', 'details.product', 'details.checklist'];
    }
    protected function auditSearchColumns(): array { return ['shift', 'created_by']; }
    protected function auditDateColumn(): string { return 'date'; }
    protected function auditTimeColumn(): string { return 'created_at'; }
    protected function auditPlanColumn(): ?string { return null; }

    protected string $bulkModel = ReportPackagingVerif::class;

    protected function getBulkExportModelClass(): string
    {
        return ReportPackagingVerif::class;
    }

    protected function getBulkExportView(): string
    {
        return 'report_packaging_verifs.pdf';
    }

    protected function getBulkExportEagerLoad(): array
    {
        return ['details.checklist', 'details.product'];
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
        return 'laporan_packaging_verif';
    }

    public function index(Request $request)
    {
        $query = ReportPackagingVerif::operasional()->with([
            'area',
            'section',
            'details.product',
            'details.checklist'
        ]);

        if (
            auth()->user()->hasAnyRole(['admin', 'superadmin']) &&
            $request->filled('area')
        ) {
            $query->where('area_uuid', $request->area);
        }

        // 🔍 SEARCH GLOBAL
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {

                // 🔹 HEADER REPORT
                $q->where('date', 'like', "%{$search}%")
                ->orWhere('shift', 'like', "%{$search}%")
                ->orWhere('created_by', 'like', "%{$search}%")
                ->orWhere('known_by', 'like', "%{$search}%")
                ->orWhere('approved_by', 'like', "%{$search}%");

                // 🔹 AREA
                $q->orWhereHas('area', function ($a) use ($search) {
                    $a->where('name', 'like', "%{$search}%");
                });

                // 🔹 SECTION
                $q->orWhereHas('section', function ($s) use ($search) {
                    $s->where('section_name', 'like', "%{$search}%");
                });

                // 🔹 DETAIL PACKAGING
                $q->orWhereHas('details', function ($d) use ($search) {

                    $d->where('production_code', 'like', "%{$search}%")
                    ->orWhere('time', 'like', "%{$search}%")
                    ->orWhere('expired_date', 'like', "%{$search}%")
                    ->orWhere('qc_verif', 'like', "%{$search}%")
                    ->orWhere('kr_verif', 'like', "%{$search}%");

                    // 🔹 PRODUCT
                    $d->orWhereHas('product', function ($p) use ($search) {
                        $p->where('product_name', 'like', "%{$search}%")
                        ->orWhere('production_code', 'like', "%{$search}%");
                    });

                    // 🔹 CHECKLIST PACKAGING (PALING DALAM)
                    $d->orWhereHas('checklist', function ($c) use ($search) {
                        $c->where('sampling_result', 'like', "%{$search}%")
                        ->orWhere('verif_md', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhere('unit', 'like', "%{$search}%")
                        ->orWhere('sampling_amount', 'like', "%{$search}%")

                        // sealing condition
                        ->orWhere('sealing_condition_1', 'like', "%{$search}%")
                        ->orWhere('sealing_condition_2', 'like', "%{$search}%")
                        ->orWhere('sealing_condition_3', 'like', "%{$search}%")
                        ->orWhere('sealing_condition_4', 'like', "%{$search}%")
                        ->orWhere('sealing_condition_5', 'like', "%{$search}%")

                        // sealing vacuum
                        ->orWhere('sealing_vacuum_1', 'like', "%{$search}%")
                        ->orWhere('sealing_vacuum_2', 'like', "%{$search}%")
                        ->orWhere('sealing_vacuum_3', 'like', "%{$search}%")
                        ->orWhere('sealing_vacuum_4', 'like', "%{$search}%")
                        ->orWhere('sealing_vacuum_5', 'like', "%{$search}%")

                        // berat & pcs
                        ->orWhere('standard_weight', 'like', "%{$search}%")
                        ->orWhere('avg_weight', 'like', "%{$search}%")
                        ->orWhere('avg_long_pcs', 'like', "%{$search}%")
                        ->orWhere('avg_weight_pcs', 'like', "%{$search}%");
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

        // 🔥 HITUNG KETIDAKSESUAIAN
        foreach ($reports as $report) {
            $totalNonConform = 0;

            foreach ($report->details as $detail) {
                $check = $detail->checklist;
                if (!$check) continue;

                foreach ([
                    'sampling_result',
                    'verif_md',
                    'sealing_condition_1','sealing_condition_2','sealing_condition_3',
                    'sealing_condition_4','sealing_condition_5',
                    'sealing_vacuum_1','sealing_vacuum_2','sealing_vacuum_3',
                    'sealing_vacuum_4','sealing_vacuum_5',
                ] as $field) {
                    if (isset($check->$field) && $check->$field === 'Tidak OK') {
                        $totalNonConform++;
                    }
                }
            }

            $report->ketidaksesuaian = $totalNonConform;
        }

        if (auth()->user()->hasAnyRole(['admin', 'superadmin'])) {

            $areas = Area::orderBy('name')->get();

        } else {

            $areas = collect();
        }

        return view('report_packaging_verifs.index', compact('reports', 'areas'));
    }

    public function create()
    {
        $products = Product::selectRaw('MIN(uuid) as uuid, product_name')
            ->groupBy('product_name')
            ->get();
        $areas = \App\Models\Area::all();
        $sections = \App\Models\Section::all();

        return view('report_packaging_verifs.create', compact('products', 'areas', 'sections'));
    }

    public function store(Request $request)
    {
        $shift = auth()->user()->hasRole('QC Inspector')
        ? session('shift_number') . '-' . session('shift_group')
        : ($request->shift ?? 'NON-SHIFT');

        $resolved = [];
        foreach ($request->details as $index => $detail) {
            $raw = trim((string) ($detail['gramase'] ?? ''));
            $g   = $this->resolveGramase($raw, $detail['product_uuid'] ?? null);

            // diisi tapi tidak valid (produk tidak cocok / bukan angka) -> tolak
            if ($raw !== '' && $g['gramase'] === null) {
                throw ValidationException::withMessages([
                    'details' => 'Gramase tidak valid / tidak sesuai dengan produk.',
                ]);
            }

            $resolved[$index] = $g;
        }

        $report = ReportPackagingVerif::create([
            'uuid' => Str::uuid(),
            'area_uuid' => Auth::user()->area_uuid,
            'section_uuid' => $request->section_uuid,
            'date' => $request->date,
            'shift' => $shift,
            'created_by' => Auth::user()->name,
        ]);

        foreach ($request->details as $index => $detail) {
            $uploadMd = null;
            $uploadQr = null;
            $uploadEd = null;
            $uploadMdMulti = [];

            // Upload MD
            if (isset($detail['upload_md']) && $detail['upload_md'] instanceof \Illuminate\Http\UploadedFile) {
                $file = $detail['upload_md'];
                $filename = time() . '_md_' . $index . '_' . $file->getClientOriginalName();
                $uploadMd = $file->storeAs('upload_packaging', $filename, 'public');
            }

            // Upload QR
            if (isset($detail['upload_qr']) && $detail['upload_qr'] instanceof \Illuminate\Http\UploadedFile) {
                $file = $detail['upload_qr'];
                $filename = time() . '_qr_' . $index . '_' . $file->getClientOriginalName();
                $uploadQr = $file->storeAs('upload_packaging', $filename, 'public');
            }

            // Upload ED
            if (isset($detail['upload_ed']) && $detail['upload_ed'] instanceof \Illuminate\Http\UploadedFile) {
                $file = $detail['upload_ed'];
                $filename = time() . '_ed_' . $index . '_' . $file->getClientOriginalName();
                $uploadEd = $file->storeAs('upload_packaging', $filename, 'public');
            }

            if (!empty($detail['upload_md_multi']) && is_array($detail['upload_md_multi'])) {

                $files = array_filter(
                    $detail['upload_md_multi'],
                    fn ($file) => $file instanceof \Illuminate\Http\UploadedFile
                );

                foreach ($files as $fileIndex => $file) {
                    $filename = time() . "_md_multi_{$index}_{$fileIndex}_" . $file->getClientOriginalName();
                    $path = $file->storeAs('upload_packaging', $filename, 'public');
                    $uploadMdMulti[] = $path;
                }
            }


            $detailModel = DetailPackagingVerif::create([
                'uuid' => Str::uuid(),
                'report_uuid' => $report->uuid,
                'product_uuid' => $detail['product_uuid'],
                'time' => $detail['time'],
                'production_code' => $detail['production_code'],
                // 'expired_date' => $detail['expired_date'],
                'upload_md' => $uploadMd,
                'upload_qr' => $uploadQr,
                'upload_ed' => $uploadEd,
                'upload_md_multi' => !empty($uploadMdMulti) ? json_encode($uploadMdMulti) : null,
                'time' => $detail['time'],
                'gramase'     => $resolved[$index]['gramase'],
                'source_type' => $resolved[$index]['source_type'],
                'source_uuid' => $resolved[$index]['source_uuid'],
            ]);

            $checklistData = [
                'uuid' => Str::uuid(),
                'detail_uuid' => $detailModel->uuid,
                'standard_long_pcs' => $detail['checklist']['standard_long_pcs'],
                'actual_long_pcs_1' => $detail['checklist']['actual_long_pcs_1'],
                'actual_long_pcs_2' => $detail['checklist']['actual_long_pcs_2'],
                'actual_long_pcs_3' => $detail['checklist']['actual_long_pcs_3'],
                'actual_long_pcs_4' => $detail['checklist']['actual_long_pcs_4'],
                'actual_long_pcs_5' => $detail['checklist']['actual_long_pcs_5'],
                'avg_long_pcs' => $detail['checklist']['avg_long_pcs'],

                'standard_weight_pcs' => $detail['checklist']['standard_weight_pcs'],
                'actual_weight_pcs_1' => $detail['checklist']['actual_weight_pcs_1'],
                'actual_weight_pcs_2' => $detail['checklist']['actual_weight_pcs_2'],
                'actual_weight_pcs_3' => $detail['checklist']['actual_weight_pcs_3'],
                'actual_weight_pcs_4' => $detail['checklist']['actual_weight_pcs_4'],
                'actual_weight_pcs_5' => $detail['checklist']['actual_weight_pcs_5'],
                'avg_weight_pcs' => $detail['checklist']['avg_weight_pcs'],



                'standard_weight' => $detail['checklist']['standard_weight'],
                'actual_weight_1' => $detail['checklist']['actual_weight_1'] ?? null,
                'actual_weight_2' => $detail['checklist']['actual_weight_2'] ?? null,
                'actual_weight_3' => $detail['checklist']['actual_weight_3'] ?? null,
                'actual_weight_4' => $detail['checklist']['actual_weight_4'] ?? null,
                'actual_weight_5' => $detail['checklist']['actual_weight_5'] ?? null,
                'avg_weight' => $detail['checklist']['avg_weight'],



                // 'verif_md' => $detail['checklist']['verif_md'],
                'notes' => $detail['checklist']['notes'],
                'sampling_amount' => $detail['checklist']['sampling_amount'],
                'unit' => $detail['checklist']['unit'],
                'sampling_result' => $detail['checklist']['sampling_result'],
            ];

            // ✅ Mapping radio In Cutting → hanya kolom _1 yang diisi, _2.._5 null
            $inCutting = $detail['checklist']['in_cutting'] ?? null;
            for ($i = 1; $i <= 5; $i++) {
                $checklistData['in_cutting_manual_' . $i] = ($i == 1 && $inCutting == 'Manual') ? 'OK' : null;
                $checklistData['in_cutting_machine_' . $i] = ($i == 1 && $inCutting == 'Mesin') ? 'OK' : null;
            }

            // ✅ Mapping radio Packaging → hanya kolom _1 yang diisi, _2.._5 null
            $packaging = $detail['checklist']['packaging'] ?? null;
            for ($i = 1; $i <= 5; $i++) {
                $checklistData['packaging_thermoformer_' . $i] = ($i == 1 && $packaging == 'Thermoformer') ? 'OK' : null;
                $checklistData['packaging_manual_' . $i] = ($i == 1 && $packaging == 'Manual') ? 'OK' : null;
            }

            // ✏ Loop sealing_condition & sealing_vacuum
            foreach (['sealing_condition', 'sealing_vacuum'] as $field) {
                for ($i = 1; $i <= 5; $i++) {
                    $key = $field . '_' . $i;
                    $checklistData[$key] = $detail['checklist'][$key] ?? null;
                }
            }

            // ✏ Loop content_per_pack & actual_weight
            // foreach (['content_per_pack', 'actual_weight'] as $field) {
            //     for ($i = 1; $i <= 5; $i++) {
            //         $key = $field . '_' . $i;
            //         $checklistData[$key] = $detail['checklist'][$key] ?? null;
            //     }
            // }
            $contentPerPack = array_values(array_filter(
                $detail['checklist']['content_per_pack_json'] ?? [],
                fn($v) => $v !== null && $v !== ''
            ));
            $checklistData['content_per_pack_json'] = !empty($contentPerPack)
                ? json_encode($contentPerPack)
                : null;

            ChecklistPackagingDetail::create($checklistData);
        }

        return redirect()->route('report_packaging_verifs.index')->with('success', 'Laporan berhasil disimpan.');
    }

    private const GRAMASE_LOOKBACK_DAYS = 1;

    public function getGramaseOptions(Request $request)
    {
        $productName = Product::where('uuid', $request->product_uuid)->value('product_name');
        if (!$productName) {
            return response()->json([]);
        }

        $to   = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();
        $from = $to->copy()->subDays(self::GRAMASE_LOOKBACK_DAYS);

        // QM 09
        $smoke = DetailSmokeHouse::with('report:uuid,date')
            ->whereHas('product', fn ($q) => $q->where('product_name', $productName))
            ->whereNotNull('gramase')
            ->whereHas('report', fn ($q) => $q->where('is_audit', false)
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()]))
            ->get()
            ->map(fn ($d) => [
                'date'  => Carbon::parse($d->report->date)->toDateString(),
                'key'   => (float) $d->gramase . '|' . mb_strtoupper(trim((string) $d->production_code)),
                'value' => 'smoke_house:' . $d->uuid,
                'text'  => (float) $d->gramase . ' gr — ' . $d->production_code,
            ]);

        return response()->json(
            $smoke->concat($this->boilingOptions($productName, $from, $to))
                ->concat($this->steamerOptions($productName, $from, $to))
                ->sortByDesc('date')
                ->unique('key')
                ->map(fn ($o) => ['value' => $o['value'], 'text' => $o['text']])
                ->values()
        );
    }

    // QM 11: hanya laporan selesai dan bukan audit
    private function boilingOptions(string $productName, Carbon $from, Carbon $to)
    {
        return DetailBoilingTank::with('report:uuid,date,gramasi')
            ->whereNotNull('kode_produksi')->where('kode_produksi', '!=', '')
            ->whereHas('report', fn ($q) => $q->where('is_audit', false)
                ->where('status', 'selesai')
                ->whereNotNull('gramasi')
                ->whereHas('product', fn ($p) => $p->where('product_name', $productName))
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()]))
            ->get()
            ->map(fn ($d) => [
                'date'  => Carbon::parse($d->report->date)->toDateString(),
                'key'   => (float) $d->report->gramasi . '|' . mb_strtoupper(trim((string) $d->kode_produksi)),
                'value' => 'boiling_tank:' . $d->uuid,
                'text'  => (float) $d->report->gramasi . ' gr — ' . $d->kode_produksi,
            ]);
    }

    private function steamerOptions(string $productName, Carbon $from, Carbon $to)
    {
        return SteamerCookingDetail::with('batch.report:uuid,date,gramase')
            ->whereNotNull('production_code')->where('production_code', '!=', '')
            ->whereHas('batch.report', fn ($q) => $q->where('is_audit', false)
                ->whereNotNull('gramase')
                ->whereHas('product', fn ($p) => $p->where('product_name', $productName))
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()]))
            ->get()
            ->map(fn ($d) => [
                'date'  => Carbon::parse($d->batch->report->date)->toDateString(),
                'key'   => (float) $d->batch->report->gramase . '|' . mb_strtoupper(trim((string) $d->production_code)),
                'value' => 'steamer:' . $d->uuid,
                'text'  => (float) $d->batch->report->gramase . ' gr — ' . $d->production_code,
            ]);
    }

    private function resolveGramase(?string $raw, ?string $productUuid): array
    {
        $none = ['gramase' => null, 'source_type' => null, 'source_uuid' => null];
        $raw  = trim((string) $raw);

        if ($raw === '') return $none;

        $name = fn ($v) => mb_strtolower(trim((string) $v));

        // jenis => [model, path relasi ke report, path eager load produk, nama produk, gramase]
        $sources = [
            'smoke_house' => [
                DetailSmokeHouse::class, 'report', 'product',
                fn ($s) => $s->product?->product_name,
                fn ($s) => $s->gramase,
            ],
            'boiling_tank' => [
                DetailBoilingTank::class, 'report', 'report.product',
                fn ($s) => $s->report?->product?->product_name,
                fn ($s) => (float) $s->report->gramasi,
            ],
            'steamer' => [
                SteamerCookingDetail::class, 'batch.report', 'batch.report.product',
                fn ($s) => $s->batch?->report?->product?->product_name,
                fn ($s) => (float) $s->batch->report->gramase,
            ],
        ];

        foreach ($sources as $type => [$model, $reportPath, $with, $productOf, $gramaseOf]) {
            $prefix = $type . ':';

            if (!str_starts_with($raw, $prefix)) continue;

            $src = $model::with($with)
                ->where('uuid', substr($raw, strlen($prefix)))
                ->whereHas($reportPath, fn ($q) => $q->where('is_audit', false))
                ->first();

            $rowProduct = Product::where('uuid', $productUuid)->value('product_name');

            return ($src && $name($productOf($src)) === $name($rowProduct))
                ? ['gramase' => $gramaseOf($src), 'source_type' => $type, 'source_uuid' => $src->uuid]
                : $none;
        }

        // ketik manual: harus angka
        return is_numeric($raw)
            ? ['gramase' => $raw, 'source_type' => null, 'source_uuid' => null]
            : $none;
    }


    // public function destroy($uuid)
    // {
    //     $report = ReportPackagingVerif::where('uuid', $uuid)->firstOrFail();
    //     $report->delete();

    //     return redirect()->route('report_packaging_verifs.index')
    //         ->with('success', 'Report berhasil dihapus.');
    // }
    public function destroy($uuid)
    {
        $report = ReportPackagingVerif::with('details')->where('uuid', $uuid)->firstOrFail();

        // TODO: aktifkan setelah QM 15 terlink
        try {
            if (!$report->is_audit) {
                $this->abortIfUsedInMetalDetector($report->details->pluck('uuid')->all());
            }
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        foreach ($report->details as $detail) {

            // Hapus upload MD
            if ($detail->upload_md && Storage::disk('public')->exists($detail->upload_md)) {
                Storage::disk('public')->delete($detail->upload_md);
            }

            // Hapus upload QR
            if ($detail->upload_qr && Storage::disk('public')->exists($detail->upload_qr)) {
                Storage::disk('public')->delete($detail->upload_qr);
            }

            // Hapus upload ED
            if ($detail->upload_ed && Storage::disk('public')->exists($detail->upload_ed)) {
                Storage::disk('public')->delete($detail->upload_ed);
            }

            // Hapus upload MD Multi
            if ($detail->upload_md_multi) {
                $files = json_decode($detail->upload_md_multi, true);

                if (is_array($files)) {
                    foreach ($files as $file) {
                        if ($file && Storage::disk('public')->exists($file)) {
                            Storage::disk('public')->delete($file);
                        }
                    }
                }
            }
        }

        $report->delete();

        return redirect()->route('report_packaging_verifs.index')
            ->with('success', 'Report berhasil dihapus.');
    }

    public function addDetailForm($uuid)
    {
        $report = ReportPackagingVerif::where('uuid', $uuid)->firstOrFail();
        $products = Product::selectRaw('MIN(uuid) as uuid, product_name')
            ->groupBy('product_name')
            ->get();

        return view('report_packaging_verifs.add_detail', compact('report', 'products'));
    }

    public function storeDetail(Request $request, $uuid)
    {
        $report = ReportPackagingVerif::where('uuid', $uuid)->firstOrFail();

        foreach ($request->details as $index => $detail) {
            $uploadMd = null;
            $uploadQr = null;
            $uploadEd = null;
            $uploadMdMulti = [];

            // Upload MD
            if (isset($detail['upload_md']) && $detail['upload_md'] instanceof \Illuminate\Http\UploadedFile) {
                $file = $detail['upload_md'];
                $filename = time() . '_md_' . $index . '_' . $file->getClientOriginalName();
                $uploadMd = $file->storeAs('upload_packaging', $filename, 'public');
            }

            // Upload QR
            if (isset($detail['upload_qr']) && $detail['upload_qr'] instanceof \Illuminate\Http\UploadedFile) {
                $file = $detail['upload_qr'];
                $filename = time() . '_qr_' . $index . '_' . $file->getClientOriginalName();
                $uploadQr = $file->storeAs('upload_packaging', $filename, 'public');
            }

            // Upload ED
            if (isset($detail['upload_ed']) && $detail['upload_ed'] instanceof \Illuminate\Http\UploadedFile) {
                $file = $detail['upload_ed'];
                $filename = time() . '_ed_' . $index . '_' . $file->getClientOriginalName();
                $uploadEd = $file->storeAs('upload_packaging', $filename, 'public');
            }

            if (!empty($detail['upload_md_multi']) && is_array($detail['upload_md_multi'])) {

                $files = array_filter(
                    $detail['upload_md_multi'],
                    fn ($file) => $file instanceof \Illuminate\Http\UploadedFile
                );

                foreach ($files as $fileIndex => $file) {
                    $filename = time() . "_md_multi_detail_{$index}_{$fileIndex}_" . $file->getClientOriginalName();
                    $path = $file->storeAs('upload_packaging', $filename, 'public');
                    $uploadMdMulti[] = $path;
                }
            }

            $resolved = [];
            foreach ($request->details as $index => $detail) {
                $raw = trim((string) ($detail['gramase'] ?? ''));
                $g   = $this->resolveGramase($raw, $detail['product_uuid'] ?? null);

                // diisi tapi tidak valid (produk tidak cocok / bukan angka) -> tolak
                if ($raw !== '' && $g['gramase'] === null) {
                    throw ValidationException::withMessages([
                        'details' => 'Gramase tidak valid / tidak sesuai dengan produk.',
                    ]);
                }

                $resolved[$index] = $g;
            }

            $detailModel = DetailPackagingVerif::create([
                'uuid' => Str::uuid(),
                'report_uuid' => $report->uuid,
                'product_uuid' => $detail['product_uuid'],
                'time' => $detail['time'],
                'upload_md' => $uploadMd,
                'upload_qr' => $uploadQr,
                'upload_ed' => $uploadEd,
                'upload_md_multi' => $uploadMdMulti ? json_encode(array_values($uploadMdMulti)) : null,
                'time' => $detail['time'],
                'gramase'     => $resolved[$index]['gramase'],
                'source_type' => $resolved[$index]['source_type'],
                'source_uuid' => $resolved[$index]['source_uuid'],
                'production_code' => $detail['production_code'],
            ]);

            $checklistData = [
                'uuid' => Str::uuid(),
                'detail_uuid' => $detailModel->uuid,
                'standard_long_pcs' => $detail['checklist']['standard_long_pcs'],
                'actual_long_pcs_1' => $detail['checklist']['actual_long_pcs_1'],
                'actual_long_pcs_2' => $detail['checklist']['actual_long_pcs_2'],
                'actual_long_pcs_3' => $detail['checklist']['actual_long_pcs_3'],
                'actual_long_pcs_4' => $detail['checklist']['actual_long_pcs_4'],
                'actual_long_pcs_5' => $detail['checklist']['actual_long_pcs_5'],
                'avg_long_pcs' => $detail['checklist']['avg_long_pcs'],

                'standard_weight_pcs' => $detail['checklist']['standard_weight_pcs'],
                'actual_weight_pcs_1' => $detail['checklist']['actual_weight_pcs_1'],
                'actual_weight_pcs_2' => $detail['checklist']['actual_weight_pcs_2'],
                'actual_weight_pcs_3' => $detail['checklist']['actual_weight_pcs_3'],
                'actual_weight_pcs_4' => $detail['checklist']['actual_weight_pcs_4'],
                'actual_weight_pcs_5' => $detail['checklist']['actual_weight_pcs_5'],
                'avg_weight_pcs' => $detail['checklist']['avg_weight_pcs'],

                'standard_weight' => $detail['checklist']['standard_weight'],
                'actual_weight_1' => $detail['checklist']['actual_weight_1'] ?? null,
                'actual_weight_2' => $detail['checklist']['actual_weight_2'] ?? null,
                'actual_weight_3' => $detail['checklist']['actual_weight_3'] ?? null,
                'actual_weight_4' => $detail['checklist']['actual_weight_4'] ?? null,
                'actual_weight_5' => $detail['checklist']['actual_weight_5'] ?? null,
                'avg_weight' => $detail['checklist']['avg_weight'],
                // 'verif_md' => $detail['checklist']['verif_md'],
                'notes' => $detail['checklist']['notes'],
                'sampling_amount' => $detail['checklist']['sampling_amount'],
                'unit' => $detail['checklist']['unit'],
                'sampling_result' => $detail['checklist']['sampling_result'],
            ];

            // ✏ Mapping radio In Cutting: hanya in_cutting_manual_1 atau in_cutting_machine_1 yg "OK", sisanya null
            $inCutting = $detail['checklist']['in_cutting'] ?? null;
            for ($i = 1; $i <= 5; $i++) {
                $checklistData['in_cutting_manual_' . $i] = ($i == 1 && $inCutting == 'Manual') ? 'OK' : null;
                $checklistData['in_cutting_machine_' . $i] = ($i == 1 && $inCutting == 'Mesin') ? 'OK' : null;
            }

            // ✏ Mapping radio Packaging: hanya packaging_thermoformer_1 atau packaging_manual_1 yg "OK", sisanya null
            $packaging = $detail['checklist']['packaging'] ?? null;
            for ($i = 1; $i <= 5; $i++) {
                $checklistData['packaging_thermoformer_' . $i] = ($i == 1 && $packaging == 'Thermoformer') ? 'OK' : null;
                $checklistData['packaging_manual_' . $i] = ($i == 1 && $packaging == 'Manual') ? 'OK' : null;
            }

            // ✏ Loop sealing_condition & sealing_vacuum
            foreach (['sealing_condition', 'sealing_vacuum'] as $field) {
                for ($i = 1; $i <= 5; $i++) {
                    $key = $field . '_' . $i;
                    $checklistData[$key] = $detail['checklist'][$key] ?? null;
                }
            }

            // ✏ Loop content_per_pack & actual_weight
            foreach (['content_per_pack', 'actual_weight'] as $field) {
                for ($i = 1; $i <= 5; $i++) {
                    $key = $field . '_' . $i;
                    $checklistData[$key] = $detail['checklist'][$key] ?? null;
                }
            }

            ChecklistPackagingDetail::create($checklistData);
        }

        return redirect()->route('report_packaging_verifs.index')->with('success', 'Detail berhasil ditambahkan.');
    }

    public function approve($id)
    {
        $report = ReportPackagingVerif::findOrFail($id);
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
        $report = ReportPackagingVerif::findOrFail($id);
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
        $report = ReportPackagingVerif::with('details.checklist', 'details.product')->where('uuid', $uuid)->firstOrFail();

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

        $formNumber = \App\Models\FormNumber::get($report->area->uuid, 'report_packaging_verifs');

        $pdf = Pdf::loadView('report_packaging_verifs.pdf', [
            'report' => $report,
            'createdQr' => $createdQrBase64,
            'approvedQr' => $approvedQrBase64,
            'knownQr' => $knownQrBase64,
            'formNumber' => $formNumber,
        ])
            ->setPaper([0, 0, 1200, 595]);

        return $pdf->stream('report-packaging-' . $report->date . '.pdf');
    }

    public function edit($uuid)
    {
        $report = ReportPackagingVerif::with(['details.checklist','details.product'])
                    ->where('uuid', $uuid)
                    ->firstOrFail();

        $products = Product::selectRaw('MIN(uuid) as uuid, product_name, MAX(shelf_life) as shelf_life, MAX(created_at) as created_at')
        ->groupBy('product_name')
        ->get();
        $areas = \App\Models\Area::all();
        $sections = \App\Models\Section::all();

        $details = $report->details; // <-- penting

        return view('report_packaging_verifs.edit', compact('report','details','products','areas','sections'));
    }

    // public function update(Request $request, $uuid)
    // {
    //     $report = ReportPackagingVerif::where('uuid', $uuid)->firstOrFail();

    //     $report->update([
    //         'section_uuid' => $request->section_uuid,
    //         'date' => $request->date,
    //         'shift' => $request->shift,
    //         'updated_by' => Auth::user()->name,
    //     ]);

    //     // Hapus detail lama
    //     DetailPackagingVerif::where('report_uuid', $report->uuid)->delete();

    //     // Simpan ulang semua detail baru
    //     foreach ($request->details as $index => $detail) {
    //         $uploadMd = null;
    //         $uploadQr = null;
    //         $uploadEd = null;
    //         $uploadMdMulti = [];

    //         // Upload file jika ada file baru
    //         if (isset($detail['upload_md']) && $detail['upload_md'] instanceof \Illuminate\Http\UploadedFile) {
    //             $file = $detail['upload_md'];
    //             $filename = time() . '_md_' . $index . '_' . $file->getClientOriginalName();
    //             $uploadMd = $file->storeAs('upload_packaging', $filename, 'public');
    //         } elseif (!empty($detail['old_upload_md'])) {
    //             $uploadMd = $detail['old_upload_md'];
    //         }

    //         if (isset($detail['upload_qr']) && $detail['upload_qr'] instanceof \Illuminate\Http\UploadedFile) {
    //             $file = $detail['upload_qr'];
    //             $filename = time() . '_qr_' . $index . '_' . $file->getClientOriginalName();
    //             $uploadQr = $file->storeAs('upload_packaging', $filename, 'public');
    //         } elseif (!empty($detail['old_upload_qr'])) {
    //             $uploadQr = $detail['old_upload_qr'];
    //         }

    //         if (isset($detail['upload_ed']) && $detail['upload_ed'] instanceof \Illuminate\Http\UploadedFile) {
    //             $file = $detail['upload_ed'];
    //             $filename = time() . '_ed_' . $index . '_' . $file->getClientOriginalName();
    //             $uploadEd = $file->storeAs('upload_packaging', $filename, 'public');
    //         } elseif (!empty($detail['old_upload_ed'])) {
    //             $uploadEd = $detail['old_upload_ed'];
    //         }

    //         if (!empty($detail['upload_md_multi'])) {
    //             foreach ($detail['upload_md_multi'] as $fileMulti) {
    //                 if ($fileMulti instanceof \Illuminate\Http\UploadedFile) {
    //                     $filename = time() . '_md_multi_' . $index . '_' . $fileMulti->getClientOriginalName();
    //                     $uploadMdMulti[] = $fileMulti->storeAs('upload_packaging', $filename, 'public');
    //                 }
    //             }
    //         }

    //         // Pertahankan file lama yang tidak diganti
    //         if (!empty($detail['old_upload_md_multi']) && is_array($detail['old_upload_md_multi'])) {
    //             foreach ($detail['old_upload_md_multi'] as $oldPath) {
    //                 if (!empty($oldPath)) {
    //                     $uploadMdMulti[] = $oldPath;
    //                 }
    //             }
    //         }

    //         $detailModel = DetailPackagingVerif::create([
    //             'uuid' => Str::uuid(),
    //             'report_uuid' => $report->uuid,
    //             'product_uuid' => $detail['product_uuid'],
    //             'time' => $detail['time'],
    //             'upload_md' => $uploadMd,
    //             'upload_qr' => $uploadQr,
    //             'upload_ed' => $uploadEd,
    //             'upload_md_multi' => !empty($uploadMdMulti) ? json_encode($uploadMdMulti) : null,
    //             'time' => $detail['time'],
    //             'gramase' => $detail['gramase'] ?? null,
    //             'production_code' => $detail['production_code'],

    //         ]);

    //         // checklist seperti store()
    //         $checklistData = $detail['checklist'];
    //         $checklistData['uuid'] = Str::uuid();
    //         $checklistData['detail_uuid'] = $detailModel->uuid;

    //         // Mapping khusus radio
    //         $inCutting = $checklistData['in_cutting'] ?? null;
    //         for ($i = 1; $i <= 5; $i++) {
    //             $checklistData['in_cutting_manual_' . $i] = ($i == 1 && $inCutting == 'Manual') ? 'OK' : null;
    //             $checklistData['in_cutting_machine_' . $i] = ($i == 1 && $inCutting == 'Mesin') ? 'OK' : null;
    //         }

    //         $packaging = $checklistData['packaging'] ?? null;
    //         for ($i = 1; $i <= 5; $i++) {
    //             $checklistData['packaging_thermoformer_' . $i] = ($i == 1 && $packaging == 'Thermoformer') ? 'OK' : null;
    //             $checklistData['packaging_manual_' . $i] = ($i == 1 && $packaging == 'Manual') ? 'OK' : null;
    //         }

    //         // Tambahkan ini — handle content_per_pack_json
    //         $contentPerPack = array_values(array_filter(
    //             $checklistData['content_per_pack_json'] ?? [],
    //             fn($v) => $v !== null && $v !== ''
    //         ));
    //         $checklistData['content_per_pack_json'] = !empty($contentPerPack)
    //             ? json_encode($contentPerPack)
    //             : null;

    //         ChecklistPackagingDetail::create($checklistData);
    //     }

    //     return redirect()
    //     ->route($report->is_audit ? 'report_packaging_verifs.audit' : 'report_packaging_verifs.index')
    //     ->with('success', $report->is_audit
    //         ? 'Data audit berhasil diperbarui.'
    //         : 'Data berhasil diperbarui.');
    // }

    public function update(Request $request, $uuid)
    {
        $report = ReportPackagingVerif::with('details')->where('uuid', $uuid)->firstOrFail();

        $details = $request->input('details', []);
        if (empty($details)) {
            throw ValidationException::withMessages([
                'details' => 'Minimal harus ada satu detail.',
            ]);
        }

        $oldUuids  = $report->details->pluck('uuid')->all();
        $keptUuids = collect($details)->pluck('uuid')->filter()->intersect($oldUuids)->values()->all();

        // TODO: aktifkan setelah QM 15 terlink
        if (!$report->is_audit) {
            $this->abortIfUsedInMetalDetector(array_values(array_diff($oldUuids, $keptUuids)));

            $oldDetails = $report->details->keyBy('uuid');
            $names = Product::whereIn('uuid', collect($details)->pluck('product_uuid'))
                ->pluck('product_name', 'uuid');
            $norm = fn ($v) => mb_strtolower(trim((string) $v));

            $changed = collect($details)
                ->filter(fn ($d) => $oldDetails->has($d['uuid'] ?? '')
                    && $norm($oldDetails[$d['uuid']]->product?->product_name) !== $norm($names[$d['product_uuid']] ?? null))
                ->pluck('uuid')->all();

            if ($changed && DetailMdProduct::usingSource('packaging_verif', $changed)->exists()) {
                throw ValidationException::withMessages([
                    'details' => 'Produk tidak bisa diubah karena baris ini sudah dipakai di QM 15.',
                ]);
            }
        }

        // Resolve gramase dulu, sebelum menyentuh data apa pun
        $resolved = [];
        foreach ($details as $index => $detail) {
            $raw = trim((string) ($detail['gramase'] ?? ''));
            $g   = $this->resolveGramase($raw, $detail['product_uuid'] ?? null);

            // diisi tapi tidak valid (produk tidak cocok / bukan angka) -> tolak
            if ($raw !== '' && $g['gramase'] === null) {
                throw ValidationException::withMessages([
                    'details' => 'Gramase tidak valid / tidak sesuai dengan produk.',
                ]);
            }

            $resolved[$index] = $g;
        }

        DB::transaction(function () use ($request, $report, $details, $oldUuids, $resolved) {

            $report->update([
                'section_uuid' => $request->section_uuid,
                'date'         => $request->date,
                'shift'        => $request->shift,
                'updated_by'   => Auth::user()->name,
            ]);

            // Checklist dihapus eksplisit karena uuid detail akan dipakai ulang
            ChecklistPackagingDetail::whereIn('detail_uuid', $oldUuids)->delete();
            DetailPackagingVerif::where('report_uuid', $report->uuid)->delete();

            // Simpan ulang semua detail
            foreach ($details as $index => $detail) {
                $uploadMd = null;
                $uploadQr = null;
                $uploadEd = null;
                $uploadMdMulti = [];

                // Upload file jika ada file baru
                if (isset($detail['upload_md']) && $detail['upload_md'] instanceof \Illuminate\Http\UploadedFile) {
                    $file = $detail['upload_md'];
                    $filename = time() . '_md_' . $index . '_' . $file->getClientOriginalName();
                    $uploadMd = $file->storeAs('upload_packaging', $filename, 'public');
                } elseif (!empty($detail['old_upload_md'])) {
                    $uploadMd = $detail['old_upload_md'];
                }

                if (isset($detail['upload_qr']) && $detail['upload_qr'] instanceof \Illuminate\Http\UploadedFile) {
                    $file = $detail['upload_qr'];
                    $filename = time() . '_qr_' . $index . '_' . $file->getClientOriginalName();
                    $uploadQr = $file->storeAs('upload_packaging', $filename, 'public');
                } elseif (!empty($detail['old_upload_qr'])) {
                    $uploadQr = $detail['old_upload_qr'];
                }

                if (isset($detail['upload_ed']) && $detail['upload_ed'] instanceof \Illuminate\Http\UploadedFile) {
                    $file = $detail['upload_ed'];
                    $filename = time() . '_ed_' . $index . '_' . $file->getClientOriginalName();
                    $uploadEd = $file->storeAs('upload_packaging', $filename, 'public');
                } elseif (!empty($detail['old_upload_ed'])) {
                    $uploadEd = $detail['old_upload_ed'];
                }

                if (!empty($detail['upload_md_multi'])) {
                    foreach ($detail['upload_md_multi'] as $fileMulti) {
                        if ($fileMulti instanceof \Illuminate\Http\UploadedFile) {
                            $filename = time() . '_md_multi_' . $index . '_' . $fileMulti->getClientOriginalName();
                            $uploadMdMulti[] = $fileMulti->storeAs('upload_packaging', $filename, 'public');
                        }
                    }
                }

                // Pertahankan file lama yang tidak diganti
                if (!empty($detail['old_upload_md_multi']) && is_array($detail['old_upload_md_multi'])) {
                    foreach ($detail['old_upload_md_multi'] as $oldPath) {
                        if (!empty($oldPath)) {
                            $uploadMdMulti[] = $oldPath;
                        }
                    }
                }

                $detailModel = DetailPackagingVerif::create([
                    // uuid lama dipertahankan supaya link dari form berikutnya tidak putus
                    'uuid' => in_array($detail['uuid'] ?? null, $oldUuids, true)
                        ? $detail['uuid']
                        : (string) Str::uuid(),
                    'report_uuid'     => $report->uuid,
                    'product_uuid'    => $detail['product_uuid'],
                    'time'            => $detail['time'],
                    'production_code' => $detail['production_code'],
                    'gramase'         => $resolved[$index]['gramase'],
                    'source_type'     => $resolved[$index]['source_type'],
                    'source_uuid'     => $resolved[$index]['source_uuid'],
                    'upload_md'       => $uploadMd,
                    'upload_qr'       => $uploadQr,
                    'upload_ed'       => $uploadEd,
                    'upload_md_multi' => !empty($uploadMdMulti) ? json_encode($uploadMdMulti) : null,
                ]);

                if (!$report->is_audit && in_array($detailModel->uuid, $oldUuids, true)) {
                    $data = array_filter([
                        'production_code' => $detailModel->production_code,
                        'gramase'         => $detailModel->gramase,
                    ], fn ($v) => $v !== null && $v !== '');

                    if ($data) {
                        DetailMdProduct::usingSource('packaging_verif', [$detailModel->uuid])->update($data);
                    }
                }

                // checklist seperti store()
                $checklistData = $detail['checklist'];
                $checklistData['uuid'] = Str::uuid();
                $checklistData['detail_uuid'] = $detailModel->uuid;

                // Mapping khusus radio
                $inCutting = $checklistData['in_cutting'] ?? null;
                for ($i = 1; $i <= 5; $i++) {
                    $checklistData['in_cutting_manual_' . $i]  = ($i == 1 && $inCutting == 'Manual') ? 'OK' : null;
                    $checklistData['in_cutting_machine_' . $i] = ($i == 1 && $inCutting == 'Mesin') ? 'OK' : null;
                }

                $packaging = $checklistData['packaging'] ?? null;
                for ($i = 1; $i <= 5; $i++) {
                    $checklistData['packaging_thermoformer_' . $i] = ($i == 1 && $packaging == 'Thermoformer') ? 'OK' : null;
                    $checklistData['packaging_manual_' . $i]       = ($i == 1 && $packaging == 'Manual') ? 'OK' : null;
                }

                // handle content_per_pack_json
                $contentPerPack = array_values(array_filter(
                    $checklistData['content_per_pack_json'] ?? [],
                    fn ($v) => $v !== null && $v !== ''
                ));
                $checklistData['content_per_pack_json'] = !empty($contentPerPack)
                    ? json_encode($contentPerPack)
                    : null;

                ChecklistPackagingDetail::create($checklistData);
            }
        });

        return redirect()
            ->route($report->is_audit ? 'report_packaging_verifs.audit' : 'report_packaging_verifs.index')
            ->with('success', $report->is_audit
                ? 'Data audit berhasil diperbarui.'
                : 'Data berhasil diperbarui.');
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
    
        $reports = ReportPackagingVerif::operasional()
            ->with([
                'details.product',
                'details.checklist',
            ])
            ->where('area_uuid', auth()->user()->area_uuid)
            ->whereBetween('date', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->orderBy('date')
            ->orderBy('shift')
            ->get();
    
        $filename = 'Packaging_Verif_'
            . $dateFrom->format('Ymd') . '_'
            . $dateTo->format('Ymd') . '.xlsx';
    
        return Excel::download(new PackagingVerifExport($reports, $periodLabel), $filename);
    }

}