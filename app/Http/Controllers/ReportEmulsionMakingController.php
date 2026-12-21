<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\ReportEmulsionMaking;
use App\Models\HeaderEmulsionMaking;
use App\Models\DetailEmulsionMaking;
use App\Models\AgingEmulsionMaking;
use App\Models\Area;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Exports\EmulsionMakingTemplateExport;
use App\Imports\EmulsionMakingImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\EmulsionMakingExport;
use Carbon\Carbon;
use App\Traits\HasBulkApproval;
use App\Traits\HasBulkPdfExport;
use App\Traits\HasSortableReport;
use App\Http\Controllers\Traits\HasAuditController;
use App\Http\Controllers\Traits\HasExcelImport;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Concerns\GuardsLinkedSources;
use Illuminate\Validation\ValidationException;
use App\Models\ItemDetailProd;


class ReportEmulsionMakingController extends Controller
{
    use HasBulkApproval, HasBulkPdfExport, HasSortableReport, HasAuditController, HasExcelImport;
    use GuardsLinkedSources; 

    protected function auditModel(): string
    {
        return ReportEmulsionMaking::class;
    }
    protected function auditRoutePrefix(): string
    {
        return 'report_emulsion_makings';
    }
    protected function auditViewPrefix(): string
    {
        return 'report_emulsion_makings';
    }
    protected function auditRelations(): array
    {
        return ['area', 'header.details.rawMaterial', 'header.details.premix', 'header.agings'];
    }
    protected function auditSearchColumns(): array
    {
        return ['shift', 'created_by'];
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
        return null;
    }

    protected string $bulkModel = ReportEmulsionMaking::class;

    protected function getBulkExportModelClass(): string
    {
        return ReportEmulsionMaking::class;
    }

    protected function getBulkExportView(): string
    {
        return 'report_emulsion_makings.pdf';
    }

    protected function getBulkExportEagerLoad(): array
    {
        return ['header.agings', 'header.details.rawMaterial'];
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
        return 'laporan_emulsion_making';
    }

    protected function getImportModelClass(): string
    {
        return ReportEmulsionMaking::class;
    }

    protected function getTemplateFilename(): string
    {
        return 'template-import-emulsi.xlsx';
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
        $query = ReportEmulsionMaking::operasional()->with([
            'area',
            'header.details.rawMaterial',
            'header.details.premix',
            'header.agings',
        ]);

        // FILTER AREA (hanya admin & superadmin)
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

                // 🔹 REPORT (HEADER UTAMA)
                $q->where('date', 'like', "%{$search}%")
                ->orWhere('shift', 'like', "%{$search}%")
                ->orWhere('created_by', 'like', "%{$search}%")
                ->orWhere('known_by', 'like', "%{$search}%")
                ->orWhere('approved_by', 'like', "%{$search}%");

                // 🔹 HEADER EMULSION
                $q->orWhereHas('header', function ($hq) use ($search) {
                    $hq->where('emulsion_type', 'like', "%{$search}%")
                    ->orWhere('production_code', 'like', "%{$search}%");
                });

                // 🔹 DETAIL EMULSION (RAW + PREMIX)
                $q->orWhereHas('header.details', function ($dq) use ($search) {
                $dq->where('weight', 'like', "%{$search}%")
                ->orWhere('temperature', 'like', "%{$search}%")
                ->orWhere('sensory', 'like', "%{$search}%")
                ->orWhere('conformity', 'like', "%{$search}%")

                ->orWhereHas('rawMaterial', function ($rm) use ($search) {
                    $rm->where('material_name', 'like', "%{$search}%");
                })

                ->orWhereHas('premix', function ($pm) use ($search) {
                    $pm->where('name', 'like', "%{$search}%");
                });
            });


                // 🔹 AGING
                $q->orWhereHas('header.agings', function ($aq) use ($search) {
                    $aq->where('emulsion_result', 'like', "%{$search}%")
                    ->orWhere('sensory_color', 'like', "%{$search}%")
                    ->orWhere('sensory_texture', 'like', "%{$search}%")
                    ->orWhere('temp_after', 'like', "%{$search}%");
                });
            });
        }

        // 🔽 SORTING
        $this->applyReportSort($query, $request, [
            'report_date_column' => 'date',
            'production_code' => [
                'relation' => 'header',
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
            $ketidaksesuaian = 0;

            if ($report->header) {

                // DETAIL
                $ketidaksesuaian += $report->header->details
                    ->filter(fn ($d) => $d->conformity === 'x')
                    ->count();

                // AGING
                $ketidaksesuaian += $report->header->agings
                    ->filter(fn ($a) =>
                        $a->sensory_color === 'x'
                        || $a->sensory_texture === 'x'
                        || $a->emulsion_result === 'Tidak OK'
                    )->count();
            }

            $report->ketidaksesuaian = $ketidaksesuaian;
            return $report;
        });

        $rawMaterials = \App\Models\RawMaterial::all();

        if (auth()->user()->hasAnyRole(['admin', 'superadmin'])) {

            $areas = Area::orderBy('name')->get();

        } else {

            $areas = collect();
        }

        return view('report_emulsion_makings.index', compact('reports', 'rawMaterials', 'areas'));
    }

    public function create()
    {
        $rawMaterials = \App\Models\RawMaterial::all();
        $premixes = \App\Models\Premix::orderBy('name')->get();
        $areas = \App\Models\Area::all();
        return view('report_emulsion_makings.create', compact('rawMaterials', 'premixes', 'areas'));
    }

    public function store(Request $request)
    {
        $shift = auth()->user()->hasRole('QC Inspector')
        ? session('shift_number') . '-' . session('shift_group')
        : ($request->shift ?? 'NON-SHIFT');

        // 1. Buat report
        $report = new ReportEmulsionMaking();
        $report->uuid = Str::uuid();
        $report->area_uuid = Auth::user()->area_uuid;
        $report->date = $request->date;
        $report->shift = $shift;
        $report->created_by = Auth::user()->name;
        $report->save();

        // 2. Buat header
        $header = new HeaderEmulsionMaking();
        $header->uuid = Str::uuid();
        $header->report_uuid = $report->uuid;
        $header->emulsion_type = $request->emulsion_type;
        $header->production_code = $request->production_code;
        $header->save();

        // 3. Buat detail bahan baku
        if ($request->has('details')) {
            foreach ($request->details as $detail) {
                if ($detail['material_type'] === 'raw') {
                    // Simpan ke FK lama
                    $detailModel = new DetailEmulsionMaking();
                    $detailModel->uuid = Str::uuid();
                    $detailModel->header_uuid = $header->uuid;
                    $detailModel->raw_material_uuid = $detail['material_uuid']; // FK tetap aman
                    $detailModel->weight = $detail['weight'];
                    $detailModel->temperature = $detail['temperature'];
                    $detailModel->conformity = $detail['conformity'];
                    $detailModel->save();
                } else {
                    // Simpan Premix di kolom baru
                    $detailModel = new DetailEmulsionMaking();
                    $detailModel->uuid = Str::uuid();
                    $detailModel->header_uuid = $header->uuid;
                    $detailModel->material_uuid = $detail['material_uuid'];
                    $detailModel->material_type = 'premix';
                    $detailModel->weight = $detail['weight'];
                    $detailModel->temperature = $detail['temperature'];
                    $detailModel->conformity = $detail['conformity'];
                    $detailModel->save();
                }
            }
        }

        // 4. Buat aging
        if ($request->has('agings')) {
            foreach ($request->agings as $aging) {
                $agingModel = new AgingEmulsionMaking();
                $agingModel->uuid = Str::uuid();
                $agingModel->header_uuid = $header->uuid;
                $agingModel->start_aging = $aging['start_aging'];
                $agingModel->finish_aging = $aging['finish_aging'];
                $agingModel->emulsion_result = $aging['emulsion_result'];
                $agingModel->sensory_color = $aging['sensory_color'];
                $agingModel->sensory_texture = $aging['sensory_texture'];
                $agingModel->temp_after = $aging['temp_after'];
                $agingModel->save();
            }
        }

        return redirect()->route('report_emulsion_makings.index')->with('success', 'Data berhasil disimpan');
    }

    public function destroy($uuid)
    {
        $report = ReportEmulsionMaking::where('uuid', $uuid)->firstOrFail();

        try {
            $headerUuids = HeaderEmulsionMaking::where('report_uuid', $report->uuid)->pluck('uuid')->all();
            $this->abortIfUsedInProduction('emulsion', $headerUuids);
        } catch (ValidationException $e) {
            return back()->with('error', $e->validator->errors()->first('details'));
        }

        $report->delete();

        return redirect()->route('report_emulsion_makings.index')->with('success', 'Data berhasil dihapus');
    }

    public function addDetailForm($uuid)
    {
        $report = ReportEmulsionMaking::where('uuid', $uuid)
            ->with('header', 'header.details', 'header.agings')
            ->firstOrFail();
        $rawMaterials = \App\Models\RawMaterial::all();
        $premixes = \App\Models\Premix::orderBy('name')->get();

        return view('report_emulsion_makings.add_detail', compact('report', 'rawMaterials', 'premixes'));
    }

    public function storeDetail(Request $request, $uuid)
    {
        $report = ReportEmulsionMaking::where('uuid', $uuid)->with('header.agings')->firstOrFail();

        // Update header jika ada input
        if ($report->header) {
            $report->header->emulsion_type = $request->emulsion_type ?? $report->header->emulsion_type;
            $report->header->production_code = $request->production_code ?? $report->header->production_code;
            $report->header->save();
            $header = $report->header;
        } else {
            // Buat header baru kalau belum ada
            $header = new HeaderEmulsionMaking();
            $header->uuid = \Illuminate\Support\Str::uuid();
            $header->report_uuid = $report->uuid;
            $header->emulsion_type = $request->emulsion_type;
            $header->production_code = $request->production_code;
            $header->save();
        }

        // Hitung aging sudah ada berapa → otomatis tentukan aging index berikutnya
        $emulsiIndex = $header->agings->count() ?? 0;

        // Buat detail bahan baku tambahan
        if ($request->has('details')) {
            foreach ($request->details as $detail) {

                $detailModel = new DetailEmulsionMaking();
                $detailModel->uuid = \Illuminate\Support\Str::uuid();
                $detailModel->header_uuid = $header->uuid;
                $detailModel->weight = $detail['weight'];
                $detailModel->temperature = $detail['temperature'];
                $detailModel->conformity = $detail['conformity'];
                $detailModel->aging_index = $emulsiIndex; // tetap simpan aging index

                if (($detail['material_type'] ?? 'raw') === 'raw') {
                    // Simpan FK ke raw_material_uuid → validasi dulu
                    $exists = \App\Models\RawMaterial::where('uuid', $detail['material_uuid'])->exists();

                    if ($exists) {
                        $detailModel->raw_material_uuid = $detail['material_uuid'];
                    } else {
                        // kalau datanya bukan Raw Material, skip agar aman
                        continue;
                    }
                } else {
                    // Premix masuk ke kolom baru
                    $detailModel->material_uuid = $detail['material_uuid'];
                    $detailModel->material_type = 'premix';
                }

                $detailModel->save();
            }
        }

        // Buat aging baru juga (karena aging ke-n belum ada)
        if ($request->has('agings')) {
            foreach ($request->agings as $aging) {
                $agingModel = new AgingEmulsionMaking();
                $agingModel->uuid = \Illuminate\Support\Str::uuid();
                $agingModel->header_uuid = $header->uuid;
                $agingModel->start_aging = $aging['start_aging'];
                $agingModel->finish_aging = $aging['finish_aging'];
                $agingModel->emulsion_result = $aging['emulsion_result'];
                $agingModel->sensory_color = $aging['sensory_color'];
                $agingModel->sensory_texture = $aging['sensory_texture'];
                $agingModel->temp_after = $aging['temp_after'];
                $agingModel->save();
            }
        }

        return redirect()->route('report_emulsion_makings.index')->with('success', 'Detail berhasil ditambahkan');
    }


    public function approve($id)
    {
        $report = ReportEmulsionMaking::findOrFail($id);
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
        $report = ReportEmulsionMaking::findOrFail($id);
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
        $report = \App\Models\ReportEmulsionMaking::where('uuid', $uuid)
            ->with('header.agings', 'header.details.rawMaterial')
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

        $formNumber = \App\Models\FormNumber::get($report->area->uuid, 'report_emulsion_makings');

        $pdf = Pdf::loadView('report_emulsion_makings.pdf', [
            'report' => $report,
            'createdQr' => $createdQrBase64,
            'approvedQr' => $approvedQrBase64,
            'knownQr' => $knownQrBase64,
            'formNumber' => $formNumber,

        ])
            ->setPaper('a4', 'landscape'); // landscape biar muat

        return $pdf->stream('report_emulsion_' . $report->uuid . '.pdf');
    }

    public function edit($uuid)
    {
        $report = ReportEmulsionMaking::where('uuid', $uuid)->firstOrFail();
        $header = HeaderEmulsionMaking::where('report_uuid', $report->uuid)->first();
        $details = DetailEmulsionMaking::where('header_uuid', $header->uuid)->get();
        $agings = AgingEmulsionMaking::where('header_uuid', $header->uuid)->get();
        $rawMaterials = \App\Models\RawMaterial::all();
        $premixes = \App\Models\Premix::all();
        $areas = \App\Models\Area::all();

        return view('report_emulsion_makings.edit', compact(
            'report',
            'header',
            'details',
            'agings',
            'rawMaterials',
            'premixes',
            'areas'
        ));
    }

    // public function update(Request $request, $uuid)
    // {
    //     // Ambil report utama
    //     $report = ReportEmulsionMaking::where('uuid', $uuid)->firstOrFail();
    //     $header = HeaderEmulsionMaking::where('report_uuid', $report->uuid)->first();

    //     // Update report utama
    //     $report->update([
    //         'date' => $request->date,
    //         'shift' => $request->shift,
    //     ]);

    //     // Update header
    //     $header->update([
    //         'emulsion_type' => $request->emulsion_type,
    //         'production_code' => $request->production_code,
    //     ]);

    //     // 🔹 Hapus detail lama, lalu simpan ulang (lebih sederhana & aman)
    //     DetailEmulsionMaking::where('header_uuid', $header->uuid)->delete();
    //     if ($request->has('details')) {
    //         foreach ($request->details as $detail) {
    //         $detailModel = new DetailEmulsionMaking();
    //         $detailModel->uuid = Str::uuid();
    //         $detailModel->header_uuid = $header->uuid;
    //         $detailModel->weight = $detail['weight'];
    //         $detailModel->temperature = $detail['temperature'];
    //         $detailModel->conformity = $detail['conformity'];
    //         $detailModel->aging_index = $detail['aging_index'] ?? 0;

    //         if (($detail['material_type'] ?? 'raw') === 'raw') {
    //             // FK ke raw_material_uuid
    //             $exists = \App\Models\RawMaterial::where('uuid', $detail['material_uuid'])->exists();
    //             if ($exists) {
    //                 $detailModel->raw_material_uuid = $detail['material_uuid'];
    //             }
    //         } else {
    //             // Premix di kolom baru
    //             $detailModel->material_uuid = $detail['material_uuid'];
    //             $detailModel->material_type = 'premix';
    //         }

    //         $detailModel->save();
    //     }
    //     }

    //     // 🔹 Hapus aging lama, lalu simpan ulang
    //     AgingEmulsionMaking::where('header_uuid', $header->uuid)->delete();
    //     if ($request->has('agings')) {
    //         foreach ($request->agings as $aging) {
    //             AgingEmulsionMaking::create([
    //                 'uuid' => Str::uuid(),
    //                 'header_uuid' => $header->uuid,
    //                 'start_aging' => $aging['start_aging'],
    //                 'finish_aging' => $aging['finish_aging'],
    //                 'emulsion_result' => $aging['emulsion_result'],
    //                 'sensory_color' => $aging['sensory_color'],
    //                 'sensory_texture' => $aging['sensory_texture'],
    //                 'temp_after' => $aging['temp_after'],
    //             ]);
    //         }
    //     }

    //     return redirect()
    //     ->route($report->is_audit ? 'report_emulsion_makings.audit' : 'report_emulsion_makings.index')
    //     ->with('success', $report->is_audit
    //         ? 'Data audit berhasil diperbarui.'
    //         : 'Data berhasil diperbarui.');
    // }

    public function update(Request $request, $uuid)
    {
        // Ambil report utama
        $report = ReportEmulsionMaking::where('uuid', $uuid)->firstOrFail();
        $header = HeaderEmulsionMaking::where('report_uuid', $report->uuid)->firstOrFail();

        // BARU: jenis emulsi adalah dasar pencocokan di QM 03, jangan diubah kalau sudah dipakai
        if ($header->emulsion_type !== $request->emulsion_type
            && ItemDetailProd::usingSource('emulsion', [$header->uuid])->exists()) {
            return back()->withInput()->with('error',
                'Jenis emulsi tidak bisa diubah karena sudah dipakai di Verifikasi Mixing/Chopping (QM 03).');
        }

        // Update report utama
        $report->update([
            'date' => $request->date,
            'shift' => $request->shift,
        ]);

        // Update header
        $header->update([
            'emulsion_type' => $request->emulsion_type,
            'production_code' => $request->production_code,
        ]);

        // BARU: kode produksi di QM 03 adalah snapshot, samakan bila diperbaiki di sini
        if ($header->wasChanged('production_code')) {
            ItemDetailProd::usingSource('emulsion', [$header->uuid])
                ->update(['prod_code' => $header->production_code]);
        }

        // 🔹 Hapus detail lama, lalu simpan ulang (lebih sederhana & aman)
        DetailEmulsionMaking::where('header_uuid', $header->uuid)->delete();
        if ($request->has('details')) {
            foreach ($request->details as $detail) {
                $detailModel = new DetailEmulsionMaking();
                $detailModel->uuid = Str::uuid();
                $detailModel->header_uuid = $header->uuid;
                $detailModel->weight = $detail['weight'];
                $detailModel->temperature = $detail['temperature'];
                $detailModel->conformity = $detail['conformity'];
                $detailModel->aging_index = $detail['aging_index'] ?? 0;

                if (($detail['material_type'] ?? 'raw') === 'raw') {
                    // FK ke raw_material_uuid
                    $exists = \App\Models\RawMaterial::where('uuid', $detail['material_uuid'])->exists();
                    if ($exists) {
                        $detailModel->raw_material_uuid = $detail['material_uuid'];
                    }
                } else {
                    // Premix di kolom baru
                    $detailModel->material_uuid = $detail['material_uuid'];
                    $detailModel->material_type = 'premix';
                }

                $detailModel->save();
            }
        }

        // 🔹 Hapus aging lama, lalu simpan ulang
        AgingEmulsionMaking::where('header_uuid', $header->uuid)->delete();
        if ($request->has('agings')) {
            foreach ($request->agings as $aging) {
                AgingEmulsionMaking::create([
                    'uuid' => Str::uuid(),
                    'header_uuid' => $header->uuid,
                    'start_aging' => $aging['start_aging'],
                    'finish_aging' => $aging['finish_aging'],
                    'emulsion_result' => $aging['emulsion_result'],
                    'sensory_color' => $aging['sensory_color'],
                    'sensory_texture' => $aging['sensory_texture'],
                    'temp_after' => $aging['temp_after'],
                ]);
            }
        }

        return redirect()
            ->route($report->is_audit ? 'report_emulsion_makings.audit' : 'report_emulsion_makings.index')
            ->with('success', $report->is_audit
                ? 'Data audit berhasil diperbarui.'
                : 'Data berhasil diperbarui.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        Excel::import(new EmulsionMakingImport, $request->file('file'));

        return redirect()
            ->route('report_emulsion_makings.index')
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
    
        $reports = ReportEmulsionMaking::operasional()
            ->with([
                'header.details.rawMaterial',
                'header.details.premix',
                'header.agings',
            ])
            ->where('area_uuid', auth()->user()->area_uuid)
            ->whereBetween('date', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->orderBy('date')
            ->orderBy('shift')
            ->get();
    
        $filename = 'Emulsion_Making_'
            . $dateFrom->format('Ymd') . '_'
            . $dateTo->format('Ymd') . '.xlsx';
    
        return Excel::download(new EmulsionMakingExport($reports, $periodLabel), $filename);
    }

}