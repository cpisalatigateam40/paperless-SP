<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\ReportProcessProd;
use App\Models\DetailProcessProd;
use App\Models\DetailRmArrival;
use App\Models\DetailThawing;
use App\Models\DetailBoilingTank;
use App\Models\HeaderEmulsionMaking;
use App\Models\ReportEmulsionMaking;
use App\Models\ItemDetailProd;
use App\Models\SteamerCookingDetail;
use App\Models\Product;
use App\Models\Formula;
use App\Models\Formulation;
use App\Models\Area;
use App\Models\Section;
use App\Models\ProcessSensoric;
use App\Models\ProcessEmulsifying;
use App\Models\ProcessTumbling;
use App\Models\ProcessAging;
use App\Models\DetailFreezPackaging;
use App\Models\DetailMdProduct;
use App\Models\DetailPackagingVerif;
use App\Models\DetailSmokeHouse;
use App\Models\ReportSteamerCooking;
use App\Models\ReportBoilingTank;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Auth;
use App\Exports\ProcessProdExport;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use App\Traits\HasBulkApproval;
use App\Traits\HasBulkPdfExport;
use App\Traits\HasSortableReport;
use App\Http\Controllers\Traits\HasAuditController;
use App\Http\Controllers\Concerns\GuardsLinkedSources;
use App\Models\DetailWeightStuffer;
use Illuminate\Validation\ValidationException;

class ReportProcessProdController extends Controller
{
    use HasBulkApproval, HasBulkPdfExport, HasSortableReport, HasAuditController, GuardsLinkedSources;

    protected function auditModel(): string { return ReportProcessProd::class; }
    protected function auditRoutePrefix(): string { return 'report_process_productions'; }
    protected function auditViewPrefix(): string { return 'report_process_productions'; }
    protected function auditRelations(): array
    {
        return [
            'area', 'section',
            'detail.product', 'detail.reworkProduct', 'detail.formula',
            'detail.items.formulation.rawMaterial', 'detail.items.formulation.premix',
            'detail.emulsifying', 'detail.sensoric', 'detail.tumbling', 'detail.aging',
        ];
    }
    protected function auditSearchColumns(): array { return ['shift', 'created_by', 'notes']; }
    protected function auditDateColumn(): string { return 'date'; }
    protected function auditTimeColumn(): string { return 'created_at'; }
    protected function auditPlanColumn(): ?string { return null; }

    protected string $bulkModel = ReportProcessProd::class;

    protected function getBulkExportModelClass(): string
    {
        return ReportProcessProd::class;
    }

    protected function getBulkExportView(): string
    {
        return 'report_process_productions.pdf';
    }

    protected function getBulkExportEagerLoad(): array
    {
        return ['detail.product',
            'detail.formula',
            'detail.items.formulation.rawMaterial',
            'detail.items.formulation.premix',
            'detail.emulsifying',
            'detail.sensoric',
            'detail.tumbling',
            'detail.aging'];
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
        return 'laporan_process_production';
    }

    public function index(Request $request)
    {
        $query = ReportProcessProd::operasional()->with([
            'area',
            'section',
            'detail.product',
            'detail.reworkProduct',
            'detail.formula',
            'detail.items.formulation.rawMaterial',
            'detail.items.formulation.premix',
            'detail.emulsifying',
            'detail.sensoric',
            'detail.tumbling',
            'detail.aging'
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

                // 🔹 HEADER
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

                // 🔹 DETAIL PROCESS
                $q->orWhereHas('detail', function ($d) use ($search) {

                    $d->where('production_code', 'like', "%{$search}%")
                    ->orWhere('mixing_time', 'like', "%{$search}%")
                    ->orWhere('rework_kg', 'like', "%{$search}%")
                    ->orWhere('rework_percent', 'like', "%{$search}%")
                    ->orWhere('total_material', 'like', "%{$search}%")
                    ->orWhere('sensory_homogenity', 'like', "%{$search}%")
                    ->orWhere('sensory_stiffness', 'like', "%{$search}%")
                    ->orWhere('sensory_aroma', 'like', "%{$search}%")
                    ->orWhere('gramase', 'like', "%{$search}%");

                    // 🔹 PRODUCT
                    $d->orWhereHas('product', function ($p) use ($search) {
                        $p->where('product_name', 'like', "%{$search}%")
                        ->orWhere('production_code', 'like', "%{$search}%");
                    });

                    // 🔹 REWORK PRODUCT
                    $d->orWhereHas('reworkProduct', function ($p) use ($search) {
                        $p->where('product_name', 'like', "%{$search}%")
                        ->orWhere('production_code', 'like', "%{$search}%");
                    });

                    // 🔹 FORMULA
                    $d->orWhereHas('formula', function ($f) use ($search) {
                        $f->where('formula_name', 'like', "%{$search}%");
                    });

                    // 🔹 ITEM DETAIL
                    $d->orWhereHas('items', function ($i) use ($search) {
                        $i->where('actual_weight', 'like', "%{$search}%")
                        ->orWhere('sensory', 'like', "%{$search}%")
                        ->orWhere('prod_code', 'like', "%{$search}%")
                        ->orWhere('temperature', 'like', "%{$search}%");

                        // Raw Material
                        $i->orWhereHas('formulation.rawMaterial', function ($rm) use ($search) {
                            $rm->where('material_name', 'like', "%{$search}%");
                        });

                        // Premix
                        $i->orWhereHas('formulation.premix', function ($pm) use ($search) {
                            $pm->where('name', 'like', "%{$search}%");
                        });
                    });

                    // 🔹 PROCESS SENSORIC
                    $d->orWhereHas('sensoric', function ($s) use ($search) {
                        $s->where('homogeneous', 'like', "%{$search}%")
                        ->orWhere('stiffness', 'like', "%{$search}%")
                        ->orWhere('aroma', 'like', "%{$search}%")
                        ->orWhere('foreign_object', 'like', "%{$search}%");
                    });

                    // 🔹 EMULSIFYING
                    $d->orWhereHas('emulsifying', function ($e) use ($search) {
                        $e->where('average_mixture_temp', 'like', "%{$search}%")
                        ->orWhere('actual_mixture_temp_1', 'like', "%{$search}%")
                        ->orWhere('actual_mixture_temp_2', 'like', "%{$search}%")
                        ->orWhere('actual_mixture_temp_3', 'like', "%{$search}%");
                    });

                    // 🔹 TUMBLING
                    $d->orWhereHas('tumbling', function ($t) use ($search) {
                        $t->where('tumbling_process', 'like', "%{$search}%");
                    });

                    // 🔹 AGING
                    $d->orWhereHas('aging', function ($a) use ($search) {
                        $a->where('aging_process', 'like', "%{$search}%")
                        ->orWhere('stuffing_result', 'like', "%{$search}%");
                    });
                });
            });
        }

        // 🔽 SORTING
        $this->applyReportSort($query, $request, [
            'report_date_column' => 'date',
            'production_code' => [
                'relation' => 'detail',
                'column' => 'production_code',
            ],
        ]);

        // 📅 FILTER TANGGAL REPORT
        if ($request->filled('report_date')) {
            $query->whereDate('date', $request->report_date);
        }

        $reports = $query->paginate(10)->withQueryString();

        // 🔥 HITUNG KETIDAKSESUAIAN
        $reports->transform(function ($report) {
            $total = 0;

            foreach ($report->detail as $detail) {

                if (
                    $detail->sensory_homogenity === 'x' ||
                    $detail->sensory_stiffness === 'x' ||
                    $detail->sensory_aroma === 'x'
                ) {
                    $total++;
                }

                if ($detail->sensoric) {
                    if (
                        $detail->sensoric->homogeneous === 'Tidak OK' ||
                        $detail->sensoric->stiffness === 'Tidak OK' ||
                        $detail->sensoric->aroma === 'Tidak OK' ||
                        $detail->sensoric->foreign_object === 'Terdeteksi'
                    ) {
                        $total++;
                    }
                }

                if ($detail->items) {
                    $total += $detail->items
                        ->where('sensory', 'Tidak OK')
                        ->count();
                }
            }

            $report->ketidaksesuaian = $total;
            return $report;
        });

        if (auth()->user()->hasAnyRole(['admin', 'superadmin'])) {

            $areas = Area::orderBy('name')->get();

        } else {

            $areas = collect();
        }

        return view('report_process_productions.index', compact('reports', 'areas'));
    }

    public function create()
    {
        $areas = Area::all();
        $sections = Section::all();
        $products = Product::selectRaw('MIN(uuid) as uuid, product_name')
            ->groupBy('product_name')
            ->get();
        $formulas = Formula::category(Formula::CATEGORY_PRODUK)->get();
        $formulations = Formulation::all();

        return view('report_process_productions.create', compact('areas', 'sections', 'products', 'formulas', 'formulations'));
    }

    public function store(Request $request)
    {
        $shift = auth()->user()->hasRole('QC Inspector')
        ? session('shift_number') . '-' . session('shift_group')
        : ($request->shift ?? 'NON-SHIFT');

        // Buat Report Utama
        $report = ReportProcessProd::create([
            'uuid' => Str::uuid(),
            'area_uuid' => Auth::user()->area_uuid,
            'section_uuid' => $request->section_uuid,
            'date' => $request->date,
            'shift' => $shift,
            'created_by' => Auth::user()->name,
            'notes' => $request->report_notes,
        ]);

        // Simpan Detail Process
        $detail = DetailProcessProd::create([
            'uuid' => Str::uuid(),
            'report_uuid' => $report->uuid,
            'product_uuid' => $request->product_uuid,
            'rework_product_uuid' => $request->rework_product_uuid,
            'formula_uuid' => $request->formula_uuid,
            'production_code' => $request->production_code,
            'mixing_time' => $request->mixing_time,
            'rework_kg' => $request->rework_kg,
            'rework_percent' => $request->rework_percent,
            'total_material' => $request->total_material,
            'sensory_homogenity' => $request->sensory_homogenity,
            'sensory_stiffness' => $request->sensory_stiffness,
            'sensory_aroma' => $request->sensory_aroma,
            'gramase' => $request->gramase,
            'notes' => $request->detail_notes,
            'machine_name' => $request->machine_name,
            'hasil_penggilingan' => $request->hasil_penggilingan,
            'hasil_pencampuran' => $request->hasil_pencampuran,
        ]);

        $formulations = Formulation::with(['rawMaterial', 'premix'])
        ->whereIn('uuid', $request->formulation_uuids ?? [])
        ->get()
        ->keyBy('uuid');

        // Simpan Item Formulasi
        foreach ($request->formulation_uuids ?? [] as $uuid) {
            $formulation = $formulations->get($uuid);
            $src = $this->resolveProdCode($request->prod_code[$uuid] ?? null);

            ItemDetailProd::create([
                'uuid' => Str::uuid(),
                'detail_uuid' => $detail->uuid,
                'formulation_uuid' => $uuid,
                'material_name' => $formulation?->raw_material_uuid
                    ? $formulation->rawMaterial?->material_name
                    : $formulation?->premix?->name,
                'material_type' => $formulation?->raw_material_uuid ? 'raw_material' : 'premix',
                'actual_weight' => $request->actual_weight[$uuid] ?? null,
                'sensory' => $request->sensory[$uuid] ?? null,
                'prod_code' => $src['prod_code'],
                'source_type' => $src['source_type'],
                'source_uuid' => $src['source_uuid'],
                'temperature' => $request->temperature[$uuid] ?? null,
                'keterangan' => $request->keterangan[$uuid] ?? null,
            ]);
        }

        // Simpan Sensorik
        ProcessSensoric::create([
            'uuid' => Str::uuid(),
            'detail_uuid' => $detail->uuid,
            'homogeneous' => $request->homogeneous,
            'stiffness' => $request->stiffness,
            'aroma' => $request->aroma,
            'foreign_object' => $request->foreign_object,
        ]);

        // Simpan Emulsifying
        ProcessEmulsifying::create([
            'uuid' => Str::uuid(),
            'detail_uuid' => $detail->uuid,
            'standard_mixture_temp' => $request->standard_mixture_temp,
            'actual_mixture_temp_1' => $request->actual_mixture_temp_1,
            'actual_mixture_temp_2' => $request->actual_mixture_temp_2,
            'actual_mixture_temp_3' => $request->actual_mixture_temp_3,
            'average_mixture_temp' => $request->average_mixture_temp,
        ]);

        // Simpan Tumbling
        ProcessTumbling::create([
            'uuid' => Str::uuid(),
            'detail_uuid' => $detail->uuid,
            'tumbling_process' => $request->tumbling_process,
            'process_duration' => $request->process_duration,
            'final_temperature' => $request->final_temperature,
        ]);

        // Simpan Aging
        ProcessAging::create([
            'uuid' => Str::uuid(),
            'detail_uuid' => $detail->uuid,
            'aging_process' => $request->aging_process,
            'stuffing_result' => $request->stuffing_result,
        ]);

        return redirect()->route('report_process_productions.index')->with('success', 'Data berhasil disimpan.');
    }

    private const PROD_CODE_LOOKBACK_DAYS = 1;

    // prioritas bila kode yang sama ada di beberapa form: angka lebih besar menang
    private const SOURCE_PRIORITY = ['rm_arrival' => 1, 'thawing' => 2, 'emulsion' => 3];

    private const SOURCE_MODELS = [
        'rm_arrival' => DetailRmArrival::class,
        'thawing'    => DetailThawing::class,
        'emulsion'   => HeaderEmulsionMaking::class,
    ];

    public function getProdCodeOptions(Request $request)
    {
        $uuids = array_values(array_filter((array) $request->input('material_uuids', [])));
        $names = (array) $request->input('names', []);   // [uuid bahan => nama bahan]
        $to    = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();
        $from  = $to->copy()->subDays(self::PROD_CODE_LOOKBACK_DAYS);

        $inRange = fn ($q) => $q->where('is_audit', false)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()]);

        $arrivals = DetailRmArrival::with('report:uuid,date')
            ->where(fn ($q) => $q->whereIn('material_uuid', $uuids)
                                ->orWhereIn('raw_material_uuid', $uuids))
            ->whereNotNull('production_code')->where('production_code', '!=', '')
            ->whereHas('report', $inRange)
            ->get()
            ->map(fn ($d) => $this->prodCodeOption(
                $d, 'rm_arrival',
                in_array($d->material_uuid, $uuids) ? $d->material_uuid : $d->raw_material_uuid
            ));

        $thawings = DetailThawing::with('report:uuid,date')
            ->whereIn('raw_material_uuid', $uuids)
            ->whereNotNull('production_code')->where('production_code', '!=', '')
            ->whereHas('report', $inRange)
            ->get()
            ->map(fn ($d) => $this->prodCodeOption($d, 'thawing', $d->raw_material_uuid));

        // QM 04: dicocokkan lewat nama bahan (mengandung jenis emulsi), bukan uuid
        $typesByMaterial = collect($names)
            ->map(fn ($name) => is_string($name) ? $this->matchEmulsionTypes($name) : [])
            ->filter(fn ($types) => $types !== []);

        $emulsions = collect();
        if ($typesByMaterial->isNotEmpty()) {
            $headers = HeaderEmulsionMaking::with('report:uuid,date')
                ->whereIn('emulsion_type', $typesByMaterial->flatten()->unique()->all())
                ->whereNotNull('production_code')->where('production_code', '!=', '')
                ->whereHas('report', $inRange)
                ->get();

            $emulsions = $headers->flatMap(fn ($h) => $typesByMaterial
                ->filter(fn ($types) => in_array($h->emulsion_type, $types, true))
                ->keys()
                ->map(fn ($materialUuid) => $this->prodCodeOption($h, 'emulsion', $materialUuid)));
        }

        return response()->json(
            $arrivals->concat($thawings)->concat($emulsions)
                ->groupBy('material')
                ->map(fn ($g) => $g
                    ->sortByDesc('priority')
                    ->unique('key')
                    ->sortByDesc('date')
                    ->map(fn ($o) => ['value' => $o['type'] . ':' . $o['uuid'], 'text' => $o['code']])
                    ->values())
        );
    }

    private function matchEmulsionTypes(string $name): array
    {
        $n = $this->normalizeName($name);
        if ($n === '') return [];

        return array_values(array_filter(
            ReportEmulsionMaking::EMULSION_TYPES,
            fn ($type) => str_contains($n, $this->normalizeName($type))
        ));
    }

    private function normalizeName(string $s): string
    {
        return preg_replace('/[^a-z0-9]+/', '', mb_strtolower($s));
    }

    private function prodCodeOption($detail, string $type, string $material): array
    {
        return [
            'material' => $material,
            'type'     => $type,
            'uuid'     => $detail->uuid,
            'code'     => $detail->production_code,
            'key'      => mb_strtoupper(trim($detail->production_code)),
            'priority' => self::SOURCE_PRIORITY[$type],
            'date'     => Carbon::parse($detail->report->date)->toDateString(),
        ];
    }

    private function resolveProdCode(?string $raw): array
    {
        $none = ['prod_code' => null, 'source_type' => null, 'source_uuid' => null];
        $raw  = trim((string) $raw);
        if ($raw === '') return $none;

        foreach (self::SOURCE_MODELS as $type => $model) {
            if (str_starts_with($raw, $type . ':')) {
                $src = $model::where('uuid', substr($raw, strlen($type) + 1))
                    ->whereHas('report', fn ($q) => $q->where('is_audit', false))
                    ->first();

                return $src
                    ? ['prod_code' => $src->production_code, 'source_type' => $type, 'source_uuid' => $src->uuid]
                    : $none;
            }
        }

        return ['prod_code' => $raw, 'source_type' => null, 'source_uuid' => null]; // ketik manual
    }


    public function destroy($uuid)
    {
        $report = ReportProcessProd::where('uuid', $uuid)->firstOrFail();

        try {
            $uuids = $report->detail()->pluck('uuid')->all();
            $this->abortIfUsedInStuffing($uuids);
            $this->abortIfUsedInBoilingTank($uuids);
            $this->abortIfUsedInSteamer($uuids);
        } catch (ValidationException $e) {
            return back()->with('error', $e->validator->errors()->first('details'));
        }

        $report->delete();

        return redirect()->route('report_process_productions.index')->with('success', 'Data berhasil dihapus.');
    }

    public function getFormulas($productUuid)
    {
        $formulas = Formula::category(Formula::CATEGORY_PRODUK)
        ->where('product_uuid', $productUuid)
        ->get();
        return response()->json(['formulas' => $formulas]);
    }

    public function getFormulations($formulaUuid)
    {
        $formulations = Formulation::with(['rawMaterial', 'premix'])
            ->where('formula_uuid', $formulaUuid)
            ->get();

        $rawMaterials = $formulations->whereNotNull('raw_material_uuid')->values();
        $premixes = $formulations->whereNotNull('premix_uuid')->values();

        return response()->json([
            'raw_materials' => $rawMaterials,
            'premixes' => $premixes,
        ]);
    }

    public function addDetail($reportUuid)
    {
        $report = ReportProcessProd::where('uuid', $reportUuid)->firstOrFail();
        $products = Product::all();
        $formulas = Formula::all();
        $formulations = Formulation::all();

        return view('report_process_productions.add_detail', compact('report', 'products', 'formulas', 'formulations'));
    }

    public function storeDetail(Request $request, $reportUuid)
    {
        $report = ReportProcessProd::where('uuid', $reportUuid)->firstOrFail();

        $detail = DetailProcessProd::create([
            'uuid' => Str::uuid(),
            'report_uuid' => $report->uuid,
            'product_uuid' => $request->product_uuid,
            'rework_product_uuid' => $request->rework_product_uuid,
            'formula_uuid' => $request->formula_uuid,
            'production_code' => $request->production_code,
            'mixing_time' => $request->mixing_time,
            'rework_kg' => $request->rework_kg,
            'rework_percent' => $request->rework_percent,
            'total_material' => $request->total_material,
            'sensory_homogenity' => $request->sensory_homogenity,
            'sensory_stiffness' => $request->sensory_stiffness,
            'sensory_aroma' => $request->sensory_aroma,
            'gramase' => $request->gramase,
        ]);

        foreach ($request->formulation_uuids ?? [] as $uuid) {
            ItemDetailProd::create([
                'uuid' => Str::uuid(),
                'detail_uuid' => $detail->uuid,
                'formulation_uuid' => $uuid,
                'actual_weight' => $request->actual_weight[$uuid] ?? null,
                'sensory' => $request->sensory[$uuid] ?? null,
                'prod_code' => $request->prod_code[$uuid] ?? null,
                'temperature' => $request->temperature[$uuid] ?? null,
                
            ]);
        }

        ProcessSensoric::create([
            'uuid' => Str::uuid(),
            'detail_uuid' => $detail->uuid,
            'homogeneous' => $request->homogeneous,
            'stiffness' => $request->stiffness,
            'aroma' => $request->aroma,
            'foreign_object' => $request->foreign_object,
        ]);

        ProcessEmulsifying::create([
            'uuid' => Str::uuid(),
            'detail_uuid' => $detail->uuid,
            'standard_mixture_temp' => $request->standard_mixture_temp,
            'actual_mixture_temp_1' => $request->actual_mixture_temp_1,
            'actual_mixture_temp_2' => $request->actual_mixture_temp_2,
            'actual_mixture_temp_3' => $request->actual_mixture_temp_3,
            'average_mixture_temp' => $request->average_mixture_temp,
        ]);

        ProcessTumbling::create([
            'uuid' => Str::uuid(),
            'detail_uuid' => $detail->uuid,
            'tumbling_process' => $request->tumbling_process,
            'process_duration' => $request->process_duration,
            'final_temperature' => $request->final_temperature,
        ]);

        ProcessAging::create([
            'uuid' => Str::uuid(),
            'detail_uuid' => $detail->uuid,
            'aging_process' => $request->aging_process,
            'stuffing_result' => $request->stuffing_result,
        ]);

        return redirect()->route('report_process_productions.index')->with('success', 'Detail berhasil ditambahkan.');
    }

    public function approve($id)
    {
        $report = ReportProcessProd::findOrFail($id);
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
        $report = ReportProcessProd::findOrFail($id);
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
        $report = ReportProcessProd::with([
            'detail.product',
            'detail.formula',
            'detail.items.formulation.rawMaterial',
            'detail.items.formulation.premix',
            'detail.emulsifying',
            'detail.sensoric',
            'detail.tumbling',
            'detail.aging'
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

        $formNumber = \App\Models\FormNumber::get($report->area->uuid, 'report_process_productions');

        $pdf = Pdf::loadView('report_process_productions.pdf', [
            'report' => $report,
            'createdQr' => $createdQrBase64,
            'approvedQr' => $approvedQrBase64,
            'knownQr' => $knownQrBase64,
            'formNumber' => $formNumber,
        ])->setPaper('A4', 'portrait');

        return $pdf->stream('Laporan_Proses_Produksi_' . $report->date . '.pdf');
    }

    public function edit($uuid)
    {
        $report = ReportProcessProd::with([
            'detail',
            'detail.product',
            'detail.formula',
            'detail.items.formulation',
            'detail.sensoric',
            'detail.emulsifying',
            'detail.tumbling',
            'detail.aging'
        ])->where('uuid', $uuid)->firstOrFail();

        $detail = $report->detail->first();

        $sections = Section::all();
        $products = Product::selectRaw('MIN(uuid) as uuid, product_name')
            ->groupBy('product_name')
            ->get();

        // Ambil formulas hanya untuk product yang dipilih
        $formulas = Formula::category(Formula::CATEGORY_PRODUK)
        ->where('product_uuid', $detail->product_uuid)
        ->get();

        return view('report_process_productions.edit', compact('report', 'detail', 'sections', 'products', 'formulas'));
    }



    public function update(Request $request, $uuid)
    {
        $report = ReportProcessProd::where('uuid', $uuid)->firstOrFail();
        $detail = $report->detail->first();

        // BARU: produk dasar link ke QM 06, jangan diubah kalau sudah dipakai
        if ($detail) {
            $oldName = $detail->product?->product_name;
            $newName = Product::where('uuid', $request->product_uuid)->value('product_name');

            if ($oldName !== $newName) {
                if (DetailWeightStuffer::usingSource('process_prod', [$detail->uuid])->exists()) {
                    return back()->withInput()->with('error',
                        'Produk tidak bisa diubah karena sudah dipakai di Verifikasi Proses Stuffing (QM 06).');
                }

                if (DetailBoilingTank::usingSource('process_prod', [$detail->uuid])->exists()) {
                    return back()->withInput()->with('error',
                        'Produk tidak bisa diubah karena sudah dipakai di Verifikasi Pemasakan Boiling Tank (QM 11).');
                }

                if (SteamerCookingDetail::usingSource('process_prod', [$detail->uuid])->exists()) {
                    return back()->withInput()->with('error',
                        'Produk tidak bisa diubah karena sudah dipakai di Verifikasi Pemasakan di Steamer (QM 10).');
                }
            }
        }

        // Update Report Utama
        $report->update([
            'section_uuid' => $request->section_uuid,
            'date' => $request->date,
            'shift' => $request->shift,
            'notes' => $request->report_notes,
        ]);

        $detail = $report->detail->first();
        if ($detail) {
            $oldCode = $detail->production_code;
            $detail->update([
                'product_uuid' => $request->product_uuid,
                'formula_uuid' => $request->formula_uuid,
                'production_code' => $request->production_code,
                'mixing_time' => $request->mixing_time,
                'rework_kg' => $request->rework_kg,
                'rework_percent' => $request->rework_percent,
                'total_material' => $request->total_material,
                'sensory_homogenity' => $request->sensory_homogenity,
                'sensory_stiffness' => $request->sensory_stiffness,
                'sensory_aroma' => $request->sensory_aroma,
                'notes' => $request->detail_notes,
                'machine_name' => $request->machine_name,
                'gramase' => $request->gramase,
                'hasil_penggilingan' => $request->hasil_penggilingan,
                'hasil_pencampuran' => $request->hasil_pencampuran,
            ]);

            if ($detail->wasChanged('production_code')) {
                if (!$report->is_audit && filled($oldCode)) {
                    $date = \Carbon\Carbon::parse($report->date);
                    $productName = Product::where('uuid', $detail->product_uuid)->value('product_name');

                    ReportBoilingTank::where('is_audit', false)
                        ->where('product_code', $oldCode)
                        ->whereBetween('date', [$date->toDateString(), $date->copy()->addDay()->toDateString()])
                        ->whereHas('product', fn ($q) => $q->where('product_name', $productName))
                        ->update(['product_code' => $detail->production_code]);

                    ReportSteamerCooking::where('is_audit', false)
                        ->where('product_code_range', $oldCode)
                        ->whereBetween('date', [$date->toDateString(), $date->copy()->addDay()->toDateString()])
                        ->whereHas('product', fn ($q) => $q->where('product_name', $productName))
                        ->update(['product_code_range' => $detail->production_code]);
                }
                DetailWeightStuffer::usingSource('process_prod', [$detail->uuid])
                    ->update(['production_code' => $detail->production_code]);

                DetailBoilingTank::usingSource('process_prod', [$detail->uuid])
                    ->update(['kode_produksi' => $detail->production_code]);

                SteamerCookingDetail::usingSource('process_prod', [$detail->uuid])
                    ->update(['production_code' => $detail->production_code]);
            }

            if ($detail->wasChanged('gramase')) {
                $data = ['gramase' => $detail->gramase];

                $stuff = DetailWeightStuffer::usingSource('process_prod', [$detail->uuid]);
                $stuffUuids = (clone $stuff)->pluck('uuid')->all();
                $stuff->update($data);

                $smoke = DetailSmokeHouse::usingSource('stuffer', $stuffUuids);
                $smokeUuids = (clone $smoke)->pluck('uuid')->all();
                $smoke->update($data);

                $pack = DetailPackagingVerif::usingSource('smoke_house', $smokeUuids);
                $packUuids = (clone $pack)->pluck('uuid')->all();
                $pack->update($data);

                $md = DetailMdProduct::usingSource('packaging_verif', $packUuids);
                $mdUuids = (clone $md)->pluck('uuid')->all();
                $md->update($data);

                DetailFreezPackaging::usingSource('md_product', $mdUuids)->update($data);
            }

            $submittedUuids = $request->formulation_uuids ?? [];

            $formulations = Formulation::with(['rawMaterial', 'premix'])
                ->whereIn('uuid', $submittedUuids)
                ->get()
                ->keyBy('uuid');

            // Hapus item lama yang formulation_uuid-nya sudah tidak ada di request
            // (terjadi saat produk/formula diganti sehingga daftar bahan berubah).
            // Guard dengan request->has() supaya tidak menghapus semua item
            // kalau field formulation_uuids ternyata tidak terkirim sama sekali.
            if ($request->has('formulation_uuids')) {
                $detail->items()
                    ->whereNotIn('formulation_uuid', $submittedUuids)
                    ->delete();
            }

            foreach ($submittedUuids as $uuidFm) {
                $formulation = $formulations->get($uuidFm);
                $materialName = $formulation?->raw_material_uuid
                    ? $formulation->rawMaterial?->material_name
                    : $formulation?->premix?->name;
                $materialType = $formulation?->raw_material_uuid ? 'raw_material' : 'premix';

                $src = array_key_exists($uuidFm, $request->input('prod_code', []))
                    ? $this->resolveProdCode($request->prod_code[$uuidFm])
                    : null;

               $item = $detail->items->where('formulation_uuid', $uuidFm)->first();
                if ($item) {
                    $item->update([
                        'actual_weight' => $request->actual_weight[$uuidFm] ?? null,
                        'sensory' => $request->sensory[$uuidFm] ?? null,
                        'prod_code'   => $src ? $src['prod_code']   : $item->prod_code,
                        'source_type' => $src ? $src['source_type'] : $item->source_type,
                        'source_uuid' => $src ? $src['source_uuid'] : $item->source_uuid,
                        'temperature' => $request->temperature[$uuidFm] ?? null,
                        'material_name' => $materialName,
                        'material_type' => $materialType,
                        'keterangan' => $request->keterangan[$uuidFm] ?? null,
                    ]);
                } else {
                    ItemDetailProd::create([
                        'uuid' => Str::uuid(),
                        'detail_uuid' => $detail->uuid,
                        'formulation_uuid' => $uuidFm,
                        'actual_weight' => $request->actual_weight[$uuidFm] ?? null,
                        'sensory' => $request->sensory[$uuidFm] ?? null,
                        'prod_code'   => $src['prod_code']   ?? null,
                        'source_type' => $src['source_type'] ?? null,
                        'source_uuid' => $src['source_uuid'] ?? null,
                        'temperature' => $request->temperature[$uuidFm] ?? null,
                        'material_name' => $materialName,
                        'material_type' => $materialType,
                        'keterangan' => $request->keterangan[$uuidFm] ?? null,
                    ]);
                }
            }

            // Update Sensorik
            if ($detail->sensoric) {
                $detail->sensoric->update([
                    'homogeneous' => $request->homogeneous,
                    'stiffness' => $request->stiffness,
                    'aroma' => $request->aroma,
                    'foreign_object' => $request->foreign_object,
                ]);
            }

            // Update Emulsifying
            if ($detail->emulsifying) {
                $detail->emulsifying->update([
                    'standard_mixture_temp' => $request->standard_mixture_temp,
                    'actual_mixture_temp_1' => $request->actual_mixture_temp_1,
                    'actual_mixture_temp_2' => $request->actual_mixture_temp_2,
                    'actual_mixture_temp_3' => $request->actual_mixture_temp_3,
                    'average_mixture_temp' => $request->average_mixture_temp,
                ]);
            }

            // Update Tumbling
            if ($detail->tumbling) {
                $detail->tumbling->update([
                    'tumbling_process' => $request->tumbling_process,
                    'process_duration' => $request->process_duration,
                    'final_temperature' => $request->final_temperature,
                ]);
            }

            // Update Aging
            if ($detail->aging) {
                $detail->aging->update([
                    'aging_process' => $request->aging_process,
                    'stuffing_result' => $request->stuffing_result,
                ]);
            }
        }

        return redirect()
        ->route($report->is_audit ? 'report_process_productions.audit' : 'report_process_productions.index')
        ->with('success', $report->is_audit
            ? 'Data audit berhasil diperbarui.'
            : 'Data berhasil diperbarui.');
    }

    public function getFormulasByName(Request $request)
    {
        $productName = $request->get('product_name');

        $formulas = \App\Models\Formula::category(\App\Models\Formula::CATEGORY_PRODUK)
        ->whereHas('product', function ($q) use ($productName) {
            $q->where('product_name', $productName);
        })
        ->select('uuid', 'formula_name')
        ->get();

        return response()->json($formulas);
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
    
        $reports = ReportProcessProd::operasional()
        ->with([
                'section',
                'detail.product',
                'detail.formula',
                'detail.items.formulation.rawMaterial',
                'detail.items.formulation.premix',
                'detail.emulsifying',
                'detail.sensoric',
                'detail.tumbling',
                'detail.aging',
            ])
            ->where('area_uuid', auth()->user()->area_uuid)
            ->whereBetween('date', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->orderBy('date')
            ->orderBy('shift')
            ->get();
    
        $filename = 'Process_Production_'
            . $dateFrom->format('Ymd') . '_'
            . $dateTo->format('Ymd') . '.xlsx';
    
        return Excel::download(new ProcessProdExport($reports, $periodLabel), $filename);
    }

    public function getProdCodeSuggestions()
    {
        $codes = \App\Models\ItemDetailProd::whereNotNull('prod_code')
            ->where('prod_code', '!=', '')
            ->whereHas('detail.report', function ($q) {
                $q->where('area_uuid', auth()->user()->area_uuid);
            })
            ->distinct()
            ->orderBy('prod_code')
            ->limit(200)
            ->pluck('prod_code');

        return response()->json($codes);
    }


}