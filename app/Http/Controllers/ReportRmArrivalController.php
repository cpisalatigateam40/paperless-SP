<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use App\Models\ReportRmArrival;
use App\Models\DetailRmArrival;
use App\Models\ItemDetailProd;
use App\Models\Area;
use App\Models\Section;
use App\Models\RawMaterial;
use App\Models\Premix;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Exports\RmArrivalTemplateExport;
use App\Imports\RmArrivalImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\RmArrivalExport;
use Carbon\Carbon;
use App\Traits\HasBulkApproval;
use App\Traits\HasBulkPdfExport;
use App\Traits\HasSortableReport;
use App\Http\Controllers\Traits\HasAuditController;
use App\Http\Controllers\Traits\HasExcelImport;
use Illuminate\Support\Facades\DB;

class ReportRmArrivalController extends Controller
{

    use HasBulkApproval, HasBulkPdfExport, HasSortableReport, HasAuditController, HasExcelImport;

    protected function auditModel(): string
    {
        return ReportRmArrival::class;
    }
    protected function auditRoutePrefix(): string
    {
        return 'report_rm_arrivals';
    }
    protected function auditViewPrefix(): string
    {
        return 'report_rm_arrivals';
    }
    protected function auditSearchColumns(): array
    {
        return ['notes', 'shift'];
    }

    protected function auditRelations(): array
    {
        return ['area', 'section'];
    }

    protected function auditDateColumn(): string
    {
        return 'date';
    }

    protected function auditTimeColumn(): string
    {
        return 'created_at';
    }

    protected function auditPlanColumn(): ?string
    {
        return null; // filter area sudah ditangani UserAreaScope
    }
    
    protected string $bulkModel = ReportRmArrival::class;

    protected function getBulkExportModelClass(): string
    {
        return ReportRmArrival::class;
    }

    protected function getBulkExportView(): string
    {
        return 'report_rm_arrivals.pdf';
    }

    protected function getBulkExportEagerLoad(): array
    {
        return ['area', 'details.rawMaterial', 'details.premix', 'section'];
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
        return 'laporan_rm_arrival';
    }

    protected function getImportModelClass(): string
    {
        return ReportRmArrival::class;
    }

    protected function getTemplateFilename(): string
    {
        return 'template-import-rm-arrival.xlsx';
    }

    // Dipanggil SEKALI per upload, jadi report_uuid sama untuk semua baris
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
        $query = ReportRmArrival::operasional()
            ->with('area', 'details.rawMaterial', 'section');

        // 🔥 FILTER SECTION
        if ($request->filled('section')) {
            $query->whereHas('section', function ($q) use ($request) {
                $q->where('section_name', $request->section);
            });
        }

        // FILTER AREA (hanya admin & superadmin)
        if (
            auth()->user()->hasAnyRole(['admin', 'superadmin']) &&
            $request->filled('area')
        ) {
            $query->where('area_uuid', $request->area);
        }

        // 🔍 SEARCH GLOBAL (HEADER + DETAIL + RELASI)
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {

                // =====================
                // HEADER REPORT
                // =====================
                $q->where('date', 'like', "%{$search}%")
                ->orWhere('shift', 'like', "%{$search}%")
                ->orWhere('created_by', 'like', "%{$search}%")
                ->orWhere('known_by', 'like', "%{$search}%")
                ->orWhere('approved_by', 'like', "%{$search}%");

                // =====================
                // AREA
                // =====================
                $q->orWhereHas('area', function ($qa) use ($search) {
                    $qa->where('name', 'like', "%{$search}%");
                });

                // =====================
                // SECTION
                // =====================
                $q->orWhereHas('section', function ($qs) use ($search) {
                    $qs->where('section_name', 'like', "%{$search}%");
                });

                // =====================
                // DETAIL RM ARRIVAL
                // =====================
                $q->orWhereHas('details', function ($qd) use ($search) {

                    $qd->where('supplier', 'like', "%{$search}%")
                    ->orWhere('time', 'like', "%{$search}%")
                    ->orWhere('production_code', 'like', "%{$search}%")
                    ->orWhere('temperature', 'like', "%{$search}%")
                    ->orWhere('rm_condition', 'like', "%{$search}%")
                    ->orWhere('packaging_condition', 'like', "%{$search}%")
                    ->orWhere('sensory_appearance', 'like', "%{$search}%")
                    ->orWhere('sensory_aroma', 'like', "%{$search}%")
                    ->orWhere('sensory_color', 'like', "%{$search}%")
                    ->orWhere('contamination', 'like', "%{$search}%")
                    ->orWhere('problem', 'like', "%{$search}%")
                    ->orWhere('corrective_action', 'like', "%{$search}%");
                });

                // =====================
                // RAW MATERIAL
                // =====================
                $q->orWhereHas('details.rawMaterial', function ($qr) use ($search) {
                    $qr->where('material_name', 'like', "%{$search}%");
                });

                // =====================
                // PREMIX
                // =====================
                $q->orWhereHas('details.premix', function ($qp) use ($search) {
                    $qp->where('name', 'like', "%{$search}%");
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

        // hitung ketidaksesuaian
        $reports->getCollection()->transform(function ($report) {
            $report->ketidaksesuaian = $report->details->filter(function ($d) {
                return (
                    in_array('x', [
                        $d->packaging_condition,
                        $d->sensory_appearance,
                        $d->sensory_aroma,
                        $d->sensory_color,
                    ]) || $d->contamination === '✓'
                );
            })->count();

            return $report;
        });

        if (auth()->user()->hasAnyRole(['admin', 'superadmin'])) {

            $sections = \App\Models\Section::when($request->filled('area'), function ($q) use ($request) {
                    $q->where('area_uuid', $request->area);
                })
                ->whereIn('section_name', ['Seasoning', 'Chillroom'])
                ->orderBy('section_name')
                ->get();

            $areas = Area::orderBy('name')->get();

        } else {

            $sections = \App\Models\Section::where('area_uuid', auth()->user()->area_uuid)
                ->whereIn('section_name', ['Seasoning', 'Chillroom'])
                ->orderBy('section_name')
                ->get();

            $areas = collect();
        }

        return view('report_rm_arrivals.index', compact('reports', 'sections','areas'));
    }

    public function create()
    {
        return view('report_rm_arrivals.create', [
            'areas' => Area::all(),
            'rawMaterials' => RawMaterial::all(),
            'premixes' => Premix::orderBy('name')->get(),
            'sections' => Section::whereIn('section_name', ['Seasoning', 'Chillroom'])->get(),
        ]);
    }

    public function store(Request $request)
    {
        $shift = auth()->user()->hasRole('QC Inspector')
        ? session('shift_number') . '-' . session('shift_group')
        : ($request->shift ?? 'NON-SHIFT');

        $report = ReportRmArrival::create([
            'uuid' => Str::uuid(),
            'area_uuid' => Auth::user()->area_uuid,
            'section_uuid' => $request->section_uuid,
            'date' => $request->date,
            // 'shift' => session('shift_number') . '-' . session('shift_group'),
            'shift' => $shift,
            'created_by' => Auth::user()->name,
            'notes' => $request->notes,
        ]);

        foreach ($request->input('details', []) as $detail) {

            $data = [
                'uuid' => Str::uuid(),
                'report_uuid' => $report->uuid,

                // kolom umum
                'material_uuid' => $detail['material_uuid'] ?? null,
                'material_type' => $detail['material_type'] ?? 'raw',

                'supplier' => isset($detail['supplier'])
                    ? implode(',', $detail['supplier'])
                    : null,

                'rm_condition' => $detail['rm_condition'],
                'production_code' => $detail['production_code'] ?? null,
                'time' => $detail['time'],
                'temperature' => $detail['temperature'],
                'packaging_condition' => $detail['packaging_condition'],
                'sensory_appearance' => $detail['sensory_appearance'],
                'sensory_aroma' => $detail['sensory_aroma'],
                'sensory_color' => $detail['sensory_color'],
                'contamination' => $detail['contamination'],
                'problem' => $detail['problem'] ?? null,
                'corrective_action' => $detail['corrective_action'] ?? null,
                'status' => $detail['status'] ?? null,
            ];

            if (($detail['material_type'] ?? 'raw') === 'raw') {
                $data['raw_material_uuid'] = $detail['material_uuid'];
            }

            DetailRmArrival::create($data);
        }


        return redirect()->route('report_rm_arrivals.index')
            ->with('success', 'Laporan kedatangan bahan baku berhasil disimpan.');
    }

    public function destroy($uuid)
    {
        $report = ReportRmArrival::where('uuid', $uuid)->firstOrFail();

        DB::transaction(function () use ($report) {
            $uuids = DetailRmArrival::where('report_uuid', $report->uuid)->pluck('uuid')->all();
            $this->abortIfUsedInProduction($uuids);

            DetailRmArrival::where('report_uuid', $report->uuid)->delete();
            $report->delete();
        });

        return redirect()->route('report_rm_arrivals.index')
            ->with('success', 'Laporan berhasil dihapus.');
    }

    public function addDetail($uuid)
    {
        $report = ReportRmArrival::with('details')->where('uuid', $uuid)->firstOrFail();
        $rawMaterials = RawMaterial::all();
        $premixes = Premix::orderBy('name')->get();

        return view('report_rm_arrivals.add_detail', compact('report', 'rawMaterials', 'premixes'));
    }

    public function storeDetail(Request $request, $uuid)
    {
        $report = ReportRmArrival::where('uuid', $uuid)->firstOrFail();

        $request->validate([
            'details.*.material_uuid' => 'required|uuid',
            'details.*.material_type' => 'required|in:raw,premix',
            'details.*.production_code' => 'required|string',
            'details.*.time' => 'nullable',
            'details.*.temperature' => 'nullable|numeric',
            'details.*.packaging_condition' => 'nullable|string',
            // 'details.*.sensorial_condition' => 'nullable|string',
            'details.*.sensory_appearance' => 'nullable|string',
            'details.*.sensory_aroma' => 'nullable|string',
            'details.*.sensory_color' => 'nullable|string',
            'details.*.contamination' => 'nullable|string',
            'details.*.problem' => 'nullable|string',
            'details.*.corrective_action' => 'nullable|string',
            'details.*.status' => 'nullable|string',
        ]);

        foreach ($request->input('details', []) as $detail) {

            $data = [
                'uuid' => Str::uuid(),
                'report_uuid' => $report->uuid,

                // kolom umum
                'material_uuid' => $detail['material_uuid'] ?? null,
                'material_type' => $detail['material_type'] ?? 'raw',

                'supplier' => isset($detail['supplier'])
                    ? implode(',', $detail['supplier'])
                    : null,

                'rm_condition' => $detail['rm_condition'],
                'production_code' => $detail['production_code'] ?? null,
                'time' => $detail['time'],
                'temperature' => $detail['temperature'],
                'packaging_condition' => $detail['packaging_condition'],
                'sensory_appearance' => $detail['sensory_appearance'],
                'sensory_aroma' => $detail['sensory_aroma'],
                'sensory_color' => $detail['sensory_color'],
                'contamination' => $detail['contamination'],
                'problem' => $detail['problem'] ?? null,
                'corrective_action' => $detail['corrective_action'] ?? null,
                'status' => $detail['status'] ?? null,
            ];

            if (($detail['material_type'] ?? 'raw') === 'raw') {
                $data['raw_material_uuid'] = $detail['material_uuid'];
            }

            DetailRmArrival::create($data);
        }

        return redirect()->route('report_rm_arrivals.index')
            ->with('success', 'Pemeriksaan tambahan berhasil ditambahkan.');
    }

    public function known($id)
    {
        $report = ReportRmArrival::findOrFail($id);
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
        $report = ReportRmArrival::findOrFail($id);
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
        $report = ReportRmArrival::with([
            'area',
            'details.rawMaterial', 'details.premix', 'section'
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

        $formNumber = \App\Models\FormNumber::get($report->area->uuid, 'report_rm_arrivals');

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('report_rm_arrivals.pdf', [
            'report' => $report,
            'createdQr' => $createdQrBase64,
            'approvedQr' => $approvedQrBase64,
            'knownQr' => $knownQrBase64,
            'formNumber' => $formNumber,
        ])->setPaper('A4', 'landscape');

        return $pdf->stream('laporan_rm_arrival_' . $report->date . '.pdf');
    }

    public function edit($uuid)
    {
        $report = ReportRmArrival::where('uuid', $uuid)->with('details')->firstOrFail();

        return view('report_rm_arrivals.edit', [
            'report' => $report,
            'areas' => Area::all(),
            'rawMaterials' => RawMaterial::all(),
            'premixes' => Premix::orderBy('name')->get(),
            'sections' => Section::whereIn('section_name', ['Seasoning', 'Chillroom'])->get(),
        ]);
    }


    public function update(Request $request, $uuid)
    {
        $report = ReportRmArrival::where('uuid', $uuid)->firstOrFail();

        DB::transaction(function () use ($request, $report) {
            $report->update([
                'section_uuid' => $request->section_uuid,
                'date'         => $request->date,
                'shift'        => $request->shift,
                'notes'        => $request->notes,
            ]);

            // hanya baris milik report ini yang boleh di-update
            $existing = DetailRmArrival::where('report_uuid', $report->uuid)->get()->keyBy('uuid');
            $kept = [];

            foreach ($request->input('details', []) as $detail) {
                $isRaw = ($detail['material_type'] ?? 'raw') === 'raw';

                $data = [
                    'material_uuid'       => $detail['material_uuid'],
                    'material_type'       => $detail['material_type'] ?? 'raw',
                    'raw_material_uuid'   => $isRaw ? $detail['material_uuid'] : null,
                    'supplier'            => isset($detail['supplier']) ? implode(',', $detail['supplier']) : null,
                    'rm_condition'        => $detail['rm_condition'],
                    'production_code'     => $detail['production_code'] ?? null,
                    'time'                => $detail['time'],
                    'temperature'         => $detail['temperature'],
                    'packaging_condition' => $detail['packaging_condition'],
                    'sensory_appearance'  => $detail['sensory_appearance'],
                    'sensory_aroma'       => $detail['sensory_aroma'],
                    'sensory_color'       => $detail['sensory_color'],
                    'contamination'       => $detail['contamination'],
                    'problem'             => $detail['problem'] ?? null,
                    'corrective_action'   => $detail['corrective_action'] ?? null,
                    'status'              => $detail['status'] ?? null,
                ];

                $row = !empty($detail['uuid']) ? $existing->get($detail['uuid']) : null;

                if ($row) {
                    $row->update($data);
                } else {
                    $row = DetailRmArrival::create($data + [
                        'uuid'        => (string) Str::uuid(),
                        'report_uuid' => $report->uuid,
                    ]);
                }

                $kept[] = $row->uuid;
            }

            // baris yang dibuang user dari form
            if ($request->boolean('details_submitted')) {
                $removed = $existing->keys()->diff($kept)->values();

                if ($removed->isNotEmpty()) {
                    $this->abortIfUsedInProduction($removed->all());
                    DetailRmArrival::whereIn('uuid', $removed)->delete();
                }
            }
        });

        return redirect()
            ->route($report->is_audit ? 'report_rm_arrivals.audit' : 'report_rm_arrivals.index')
            ->with('success', $report->is_audit ? 'Data audit berhasil diperbarui.' : 'Data berhasil diperbarui.');
    }

    private function abortIfUsedInProduction(array $detailUuids): void
    {
        $used = ItemDetailProd::where('source_type', 'rm_arrival')
            ->whereIn('source_uuid', $detailUuids)
            ->whereHas('detail.report', fn ($q) => $q->where('is_audit', false))
            ->count();

        if ($used > 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'details' => 'Ada baris bahan yang sudah dipakai di Verifikasi Mixing/Chopping (QM 03) dan tidak bisa dihapus.',
            ]);
        }
    }

    public function productionCodes(Request $request)
    {
        return DetailRmArrival::query()
            ->whereNotNull('production_code')
            ->where('production_code', 'like', '%' . $request->q . '%')
            ->select('production_code')
            ->distinct()
            ->limit(10)
            ->pluck('production_code');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file'         => 'required|mimes:xlsx,xls',
            'section_uuid' => 'required|uuid',
        ]);

        Excel::import(new RmArrivalImport($request->section_uuid), $request->file('file'));

        return redirect()
            ->route('report_rm_arrivals.index')
            ->with('success', 'Data Excel berhasil diimport.');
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
    
        $reports = ReportRmArrival::operasional()
            ->with(['details.rawMaterial', 'details.premix', 'section'])
            ->where('area_uuid', auth()->user()->area_uuid)
            ->whereBetween('date', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->orderBy('date')
            ->orderBy('shift')
            ->get();
    
        $filename = 'RM_Arrival_'
            . $dateFrom->format('Ymd') . '_'
            . $dateTo->format('Ymd') . '.xlsx';
    
        return Excel::download(new RmArrivalExport($reports, $periodLabel), $filename);
    }

    // public function bulkKnown(Request $request)
    // {
    //     $request->validate([
    //         'filter_type' => 'required|in:month,range',
    //         'month'       => 'required_if:filter_type,month|nullable|date_format:Y-m',
    //         'date_from'   => 'required_if:filter_type,range|nullable|date',
    //         'date_to'     => 'required_if:filter_type,range|nullable|date|after_or_equal:date_from',
    //     ]);

    //     $user  = Auth::user();
    //     $query = ReportRmArrival::whereNull('known_by');

    //     if ($request->filter_type === 'month') {
    //         $query->whereYear('date', substr($request->month, 0, 4))
    //             ->whereMonth('date', substr($request->month, 5, 2));
    //     } else {
    //         $query->whereBetween('date', [$request->date_from, $request->date_to]);
    //     }

    //     $count = $query->count();

    //     if ($count === 0) {
    //         return redirect()->back()->with('error', 'Tidak ada laporan yang belum diketahui pada periode tersebut.');
    //     }

    //     $query->update(['known_by' => $user->name]);

    //     return redirect()->back()->with('success', "Berhasil mengetahui {$count} laporan.");
    // }

    // public function bulkApprove(Request $request)
    // {
    //     $request->validate([
    //         'filter_type' => 'required|in:month,range',
    //         'month'       => 'required_if:filter_type,month|nullable|date_format:Y-m',
    //         'date_from'   => 'required_if:filter_type,range|nullable|date',
    //         'date_to'     => 'required_if:filter_type,range|nullable|date|after_or_equal:date_from',
    //     ]);

    //     $user  = Auth::user();
    //     $query = ReportRmArrival::whereNull('approved_by');

    //     if ($request->filter_type === 'month') {
    //         $query->whereYear('date', substr($request->month, 0, 4))
    //             ->whereMonth('date', substr($request->month, 5, 2));
    //     } else {
    //         $query->whereBetween('date', [$request->date_from, $request->date_to]);
    //     }

    //     $count = $query->count();

    //     if ($count === 0) {
    //         return redirect()->back()->with('error', 'Tidak ada laporan yang belum disetujui pada periode tersebut.');
    //     }

    //     $query->update([
    //         'approved_by' => $user->name,
    //         'approved_at' => now(),
    //     ]);

    //     return redirect()->back()->with('success', "Berhasil menyetujui {$count} laporan.");
    // }

    // public function bulkKnownCount(Request $request)
    // {
    //     $query = ReportRmArrival::whereNull('known_by');

    //     if ($request->filter_type === 'month' && $request->month) {
    //         $query->whereYear('date', substr($request->month, 0, 4))
    //             ->whereMonth('date', substr($request->month, 5, 2));
    //     } elseif ($request->filter_type === 'range' && $request->date_from && $request->date_to) {
    //         $query->whereBetween('date', [$request->date_from, $request->date_to]);
    //     } else {
    //         return response()->json(['count' => 0]);
    //     }

    //     return response()->json(['count' => $query->count()]);
    // }

    // public function bulkApproveCount(Request $request)
    // {
    //     $query = ReportRmArrival::whereNull('approved_by');

    //     if ($request->filter_type === 'month' && $request->month) {
    //         $query->whereYear('date', substr($request->month, 0, 4))
    //             ->whereMonth('date', substr($request->month, 5, 2));
    //     } elseif ($request->filter_type === 'range' && $request->date_from && $request->date_to) {
    //         $query->whereBetween('date', [$request->date_from, $request->date_to]);
    //     } else {
    //         return response()->json(['count' => 0]);
    //     }

    //     return response()->json(['count' => $query->count()]);
    // }

}