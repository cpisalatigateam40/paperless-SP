<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\ReportTofuVerif;
use App\Models\TofuProductInfo;
use App\Models\TofuWeightVerif;
use App\Models\Area;
use App\Models\TofuDefectVerif;
use Illuminate\Support\Facades\DB;
use App\Models\DetailSmokeHouse;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Exports\TofuVerifExport;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use App\Traits\HasBulkApproval;
use App\Traits\HasBulkPdfExport;
use App\Traits\HasSortableReport;
use App\Http\Controllers\Traits\HasAuditController;
use App\Http\Controllers\Traits\HasExcelImport;

class ReportTofuVerifController extends Controller
{
    use HasBulkApproval, HasBulkPdfExport, HasSortableReport, HasAuditController;

    protected function auditModel(): string { return ReportTofuVerif::class; }
    protected function auditRoutePrefix(): string { return 'report_tofu_verifs'; }
    protected function auditViewPrefix(): string { return 'report_tofu_verifs'; }
    protected function auditRelations(): array
    {
        return ['area', 'productInfos', 'weightVerifs', 'defectVerifs'];
    }
    protected function auditSearchColumns(): array { return ['shift', 'created_by']; }
    protected function auditDateColumn(): string { return 'date'; }
    protected function auditTimeColumn(): string { return 'created_at'; }
    protected function auditPlanColumn(): ?string { return null; }

    protected string $bulkModel = ReportTofuVerif::class;

    protected function getBulkExportModelClass(): string
    {
        return ReportTofuVerif::class;
    }

    protected function getBulkExportView(): string
    {
        return 'report_tofu_verifs.export';
    }

    protected function getBulkExportEagerLoad(): array
    {
        return ['productInfos', 'weightVerifs', 'defectVerifs'];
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
        return 'laporan_tofu_verif';
    }

    use HasExcelImport;

    protected function getImportModelClass(): string
    {
        return ReportTofuVerif::class;
    }

    protected function getTemplateFilename(): string
    {
        return 'template-import-tofu.xlsx';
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
            $query = ReportTofuVerif::operasional()->with([
                'area',
                'productInfos',
                'weightVerifs',
                'defectVerifs'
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

                    // 🔹 PRODUCT INFO (KODE PRODUKSI, ED, SAMPLE)
                    $q->orWhereHas('productInfos', function ($pi) use ($search) {
                        $pi->where('production_code', 'like', "%{$search}%")
                        ->orWhere('expired_date', 'like', "%{$search}%")
                        ->orWhere('sample_amount', 'like', "%{$search}%");
                    });

                    // 🔹 WEIGHT VERIFICATION
                    $q->orWhereHas('weightVerifs', function ($wv) use ($search) {
                        $wv->where('weight_category', 'like', "%{$search}%")
                        ->orWhere('turus', 'like', "%{$search}%")
                        ->orWhere('total', 'like', "%{$search}%")
                        ->orWhere('percentage', 'like', "%{$search}%");
                    });

                    // 🔹 DEFECT VERIFICATION
                    $q->orWhereHas('defectVerifs', function ($dv) use ($search) {
                        $dv->where('defect_type', 'like', "%{$search}%")
                        ->orWhere('turus', 'like', "%{$search}%")
                        ->orWhere('total', 'like', "%{$search}%")
                        ->orWhere('percentage', 'like', "%{$search}%");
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
                'relation' => 'productInfos',
                'column' => 'production_code',
            ],
        ]);

        $reports = $query->paginate(10)->withQueryString();

        if (auth()->user()->hasAnyRole(['admin', 'superadmin'])) {

            $areas = Area::orderBy('name')->get();

        } else {

            $areas = collect();
        }

        return view('report_tofu_verifs.index', compact('reports', 'areas'));
    }

    public function create()
    {
        return view('report_tofu_verifs.create');
    }

    public function store(Request $request)
    {
        $shift = auth()->user()->hasRole('QC Inspector')
        ? session('shift_number') . '-' . session('shift_group')
        : ($request->shift ?? 'NON-SHIFT');

        $report = ReportTofuVerif::create([
            'uuid' => Str::uuid(),
            'area_uuid' => Auth::user()->area_uuid,
            'date' => $request->date,
            'shift' => $shift,
            'created_by' => Auth::user()->name,
        ]);

        foreach ($request->products ?? [] as $product) {
            $src = $this->resolveProdCode($product['production_code'] ?? null);
            // Simpan product info
            $productInfo = TofuProductInfo::create([
                'uuid' => Str::uuid(),
                'report_uuid' => $report->uuid,
                'production_code' => $src['prod_code'],
                'source_type'     => $src['source_type'],
                'source_uuid'     => $src['source_uuid'],
                'expired_date' => $product['expired_date'] ?? null,
                'sample_amount' => $product['sample_amount'] ?? null,
            ]);

            // Simpan verifikasi berat
            foreach ($product['weight_verifs'] ?? [] as $category => $data) {
                TofuWeightVerif::create([
                    'uuid' => Str::uuid(),
                    'report_uuid' => $report->uuid,
                    'product_info_uuid' => $productInfo->uuid,
                    'weight_category' => $category,
                    'turus' => $data['turus'] ?? null,
                    'total' => $data['total'] ?? null,
                    'percentage' => $data['percentage'] ?? null,
                ]);
            }

            // Simpan verifikasi defect
            foreach ($product['defect_verifs'] ?? [] as $type => $data) {
                TofuDefectVerif::create([
                    'uuid' => Str::uuid(),
                    'report_uuid' => $report->uuid,
                    'product_info_uuid' => $productInfo->uuid,
                    'defect_type' => $type,
                    'turus' => $data['turus'] ?? null,
                    'total' => $data['total'] ?? null,
                    'percentage' => $data['percentage'] ?? null,
                ]);
            }
        }

        return redirect()->route('report_tofu_verifs.index')->with('success', 'Report successfully saved.');
    }

    private const PROD_CODE_LOOKBACK_DAYS = 1; // hari ini + kemarin

    public function getProdCodeOptions(Request $request)
    {
        $to   = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();
        $from = $to->copy()->subDays(self::PROD_CODE_LOOKBACK_DAYS);

        $rows = DetailSmokeHouse::with('report:uuid,date')
            ->whereNotNull('production_code')->where('production_code', '!=', '')
            ->whereHas('report', fn ($q) => $q->where('is_audit', false)
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()]))
            ->get();

        return response()->json(
            $rows->sortByDesc(fn ($d) => Carbon::parse($d->report->date))
                ->unique(fn ($d) => mb_strtoupper(trim($d->production_code)))
                ->map(fn ($d) => ['value' => 'smoke_house:' . $d->uuid, 'text' => $d->production_code])
                ->values()
        );
    }

    private function resolveProdCode(?string $raw): array
    {
        $none   = ['prod_code' => null, 'source_type' => null, 'source_uuid' => null];
        $raw    = trim((string) $raw);
        $prefix = 'smoke_house:';

        if ($raw === '') return $none;

        if (str_starts_with($raw, $prefix)) {
            $src = DetailSmokeHouse::where('uuid', substr($raw, strlen($prefix)))
                ->whereHas('report', fn ($q) => $q->where('is_audit', false))
                ->first();

            return $src
                ? ['prod_code' => $src->production_code, 'source_type' => 'smoke_house', 'source_uuid' => $src->uuid]
                : $none;
        }

        return ['prod_code' => $raw, 'source_type' => null, 'source_uuid' => null];
    }

    public function destroy($uuid)
    {
        $report = ReportTofuVerif::where('uuid', $uuid)->firstOrFail();

        $report->productInfos()->delete();
        $report->weightVerifs()->delete();
        $report->defectVerifs()->delete();
        $report->delete();

        return back()->with('success', 'Report deleted.');
    }

    public function edit($uuid)
    {
        $report = ReportTofuVerif::with([
            'productInfos',
            'weightVerifs',
            'defectVerifs'
        ])->where('uuid', $uuid)->firstOrFail();

        return view('report_tofu_verifs.edit', compact('report'));
    }

    public function update(Request $request, $uuid)
    {
        $report = ReportTofuVerif::where('uuid', $uuid)->firstOrFail();

        DB::transaction(function () use ($request, $report) {

            $report->update([
                'date'  => $request->date,
                'shift' => $request->shift,
            ]);

            $oldUuids = TofuProductInfo::where('report_uuid', $report->uuid)->pluck('uuid')->all();

            // Hapus semua verifikasi & produk lama
            TofuWeightVerif::where('report_uuid', $report->uuid)->delete();
            TofuDefectVerif::where('report_uuid', $report->uuid)->delete();
            TofuProductInfo::where('report_uuid', $report->uuid)->delete();

            // Simpan ulang semua produk dan verifikasinya
            foreach ($request->products ?? [] as $product) {
                $src = $this->resolveProdCode($product['production_code'] ?? null);

                $productInfo = TofuProductInfo::create([
                    'uuid' => in_array($product['uuid'] ?? null, $oldUuids, true)
                        ? $product['uuid']
                        : (string) Str::uuid(),
                    'report_uuid'     => $report->uuid,
                    'production_code' => $src['prod_code'],
                    'source_type'     => $src['source_type'],
                    'source_uuid'     => $src['source_uuid'],
                    'expired_date'    => $product['expired_date'] ?? null,
                    'sample_amount'   => $product['sample_amount'] ?? null,
                ]);

                foreach ($product['weight_verifs'] ?? [] as $category => $data) {
                    TofuWeightVerif::create([
                        'uuid' => Str::uuid(),
                        'report_uuid' => $report->uuid,
                        'product_info_uuid' => $productInfo->uuid,
                        'weight_category' => $category,
                        'turus' => $data['turus'] ?? null,
                        'total' => $data['total'] ?? null,
                        'percentage' => $data['percentage'] ?? null,
                    ]);
                }

                foreach ($product['defect_verifs'] ?? [] as $type => $data) {
                    TofuDefectVerif::create([
                        'uuid' => Str::uuid(),
                        'report_uuid' => $report->uuid,
                        'product_info_uuid' => $productInfo->uuid,
                        'defect_type' => $type,
                        'turus' => $data['turus'] ?? null,
                        'total' => $data['total'] ?? null,
                        'percentage' => $data['percentage'] ?? null,
                    ]);
                }
            }
        });

        return redirect()
            ->route($report->is_audit ? 'report_tofu_verifs.audit' : 'report_tofu_verifs.index')
            ->with('success', $report->is_audit
                ? 'Data audit berhasil diperbarui.'
                : 'Data berhasil diperbarui.');
    }

    public function approve($id)
    {
        $report = ReportTofuVerif::findOrFail($id);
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
        $report = ReportTofuVerif::findOrFail($id);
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
        $report = ReportTofuVerif::with(['productInfos', 'weightVerifs', 'defectVerifs'])->where('uuid', $uuid)->firstOrFail();

        // Group weight & defect verifs per produk
        $weightGroups = $report->weightVerifs->chunk(3);  // 3 kategori per produk
        $defectGroups = $report->defectVerifs->chunk(6);  // 6 jenis defect per produk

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

        $formNumber = \App\Models\FormNumber::get($report->area->uuid, 'report_tofu_verifs');

        $pdf = Pdf::loadView('report_tofu_verifs.export', [
            'report' => $report,
            'weightGroups' => $weightGroups,
            'defectGroups' => $defectGroups,
            'createdQr' => $createdQrBase64,
            'approvedQr' => $approvedQrBase64,
            'knownQr' => $knownQrBase64,
            'formNumber' => $formNumber,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('Laporan Verifikasi Tofu - ' . $report->date . '.pdf');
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
    
        $reports = ReportTofuVerif::operasional()
            ->with([
                'productInfos',
                'weightVerifs',
                'defectVerifs',
            ])
            ->where('area_uuid', auth()->user()->area_uuid)
            ->whereBetween('date', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->orderBy('date')
            ->orderBy('shift')
            ->get();
    
        $filename = 'Tofu_Verif_'
            . $dateFrom->format('Ymd') . '_'
            . $dateTo->format('Ymd') . '.xlsx';
    
        return Excel::download(new TofuVerifExport($reports, $periodLabel), $filename);
    }

}