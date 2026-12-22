<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\DetailMdProduct;
use App\Models\ReportMdProduct;
use App\Models\ReportSmokeHouse;
use App\Scopes\UserAreaScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class IntegrationController extends Controller
{
    private const SHOWERING_PROCESS = 'Showering & Cooling Down';
    private const DEFAULT_PER_PAGE  = 20;
    private const MAX_PER_PAGE      = 100;

    // =====================================================================
    // ENDPOINTS
    // =====================================================================
    public function summary(Request $request)
    {
        return $this->respond($request, ['core_temp', 'metal_detector']);
    }

    /**
     * Core temp DETAIL: dipaginasi per baris (satu baris = satu proses smoke house
     * yang punya step ber-actual_ct), urut tanggal lalu jam mulai proses.
     */
    public function coreTemp(Request $request)
    {
        $validated = $this->validateFilters($request);
        [$from, $to] = $this->resolveRange($validated);
        [$areas] = $this->resolveAreas($validated);

        $page    = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? self::DEFAULT_PER_PAGE);

        $query = $this->coreTempDetailQuery($from, $to, $areas->pluck('uuid')->all());
        $model = $query->getModel();
        $table = $model->getTable();

        $paginator = $query
            ->orderBy('reports.report_date')
            ->orderBy("{$table}.start_process")
            ->orderBy($model->getQualifiedKeyName()) // agar baris tidak pindah antar halaman
            ->paginate(
                $perPage,
                ["{$table}.*", 'reports.report_area_uuid', 'reports.report_date'],
                'page',
                $page
            );

        // Relasi hanya dimuat untuk baris di halaman ini
        $paginator->getCollection()->load([
            'product' => fn ($q) => $q->withoutGlobalScope(UserAreaScope::class),
            'steps',
        ]);

        $rows = collect($paginator->items());

        // [area_uuid => [date => rows[]]]
        $collected = [];
        foreach ($rows as $detail) {
            $row = $this->mapCoreTemp($detail);

            if ($row) {
                $date = Carbon::parse($detail->report_date)->format('Y-m-d');
                $collected[$detail->report_area_uuid][$date][] = $row;
            }
        }

        $data = $areas->map(function ($area) use ($collected) {
            $records = collect($collected[$area->uuid] ?? [])
                ->map(fn ($items, $date) => [
                    'date'      => $date,
                    'core_temp' => $items,
                ])
                ->values();

            return [
                'plant'   => ['uuid' => $area->uuid, 'name' => $area->name],
                'records' => $records,
            ];
        })->values();

        $dates = $rows->map(fn ($r) => Carbon::parse($r->report_date)->format('Y-m-d'));

        return response()->json([
            'success'    => true,
            'filters'    => $this->filtersPayload($validated),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total_rows'   => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
                'has_more'     => $paginator->hasMorePages(),
                'from_date'    => $dates->first(),
                'to_date'      => $dates->last(),
            ],
            'data'       => $data,
        ]);
    }

    /**
     * Metal detector DETAIL: dipaginasi per baris, FAIL lebih dulu di setiap tanggal.
     */
    public function metalDetector(Request $request)
    {
        $validated = $this->validateFilters($request);
        [$from, $to] = $this->resolveRange($validated);
        [$areas] = $this->resolveAreas($validated);

        $page    = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? self::DEFAULT_PER_PAGE);

        $query = $this->detailQuery($from, $to, $areas->pluck('uuid')->all());

        // Ringkasan seluruh periode, tidak terpengaruh fail_only
        $total = (clone $query)->count();
        $fail  = $this->onlyFail(clone $query)->count();

        if ($request->boolean('fail_only')) {
            $this->onlyFail($query);
        }

        $model  = $query->getModel();
        $status = $query->getQuery()->getGrammar()->wrap($model->getTable() . '.status');

        $paginator = $query
            ->orderBy('reports.report_date')
            ->orderByRaw("CASE WHEN {$status} = 1 THEN 1 ELSE 0 END")
            ->orderBy('reports.report_area_uuid')
            ->orderBy($model->getTable() . '.time')
            ->orderBy($model->getQualifiedKeyName()) // agar baris tidak pindah antar halaman
            ->paginate(
                $perPage,
                [$model->getTable() . '.*', 'reports.report_area_uuid', 'reports.report_date'],
                'page',
                $page
            );

        // Relasi hanya dimuat untuk baris di halaman ini
        $paginator->getCollection()->load([
            'product' => fn ($q) => $q->withoutGlobalScope(UserAreaScope::class),
            'positions',
        ]);

        $rows = collect($paginator->items());

        // [area_uuid => [date => rows[]]]
        $collected = [];
        foreach ($rows as $detail) {
            $date = Carbon::parse($detail->report_date)->format('Y-m-d');
            $collected[$detail->report_area_uuid][$date][] = $this->mapMetalDetector($detail);
        }

        $data = $areas->map(function ($area) use ($collected) {
            $records = collect($collected[$area->uuid] ?? [])
                ->map(fn ($items, $date) => [
                    'date'           => $date,
                    'metal_detector' => $items,
                ])
                ->values();

            return [
                'plant'   => ['uuid' => $area->uuid, 'name' => $area->name],
                'records' => $records,
            ];
        })->values();

        $dates = $rows->map(fn ($r) => Carbon::parse($r->report_date)->format('Y-m-d'));

        return response()->json([
            'success'    => true,
            'filters'    => $this->filtersPayload($validated),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total_rows'   => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
                'has_more'     => $paginator->hasMorePages(),
                'from_date'    => $dates->first(),
                'to_date'      => $dates->last(),
            ],
            'summary'    => [
                'total' => $total,
                'pass'  => $total - $fail,
                'fail'  => $fail,
            ],
            'data'       => $data,
        ]);
    }

    /**
     * Metal detector SUMMARY: total/pass/fail per plant.
     */
    public function statistics(Request $request)
    {
        $validated = $this->validateFilters($request);
        [$from, $to] = $this->resolveRange($validated);
        [$areas] = $this->resolveAreas($validated);

        // [area_uuid => ['total' => n, 'pass' => n, 'fail' => n]]
        $counts = $this->countMetalDetector($from, $to, $areas->pluck('uuid')->all());

        $data = $areas->map(function ($area) use ($counts) {
            $c     = $counts[$area->uuid] ?? ['total' => 0, 'pass' => 0, 'fail' => 0];
            $total = $c['total'];

            return [
                'plant' => ['uuid' => $area->uuid, 'name' => $area->name],
                'metal_detector' => [
                    'total'           => $total,
                    'pass'            => $c['pass'],
                    'fail'            => $c['fail'],
                    'pass_percentage' => $total > 0 ? round($c['pass'] / $total * 100, 2) : null,
                    'fail_percentage' => $total > 0 ? round($c['fail'] / $total * 100, 2) : null,
                ],
            ];
        })->values();

        return response()->json([
            'success' => true,
            'filters' => $this->filtersPayload($validated),
            'data'    => $data,
        ]);
    }

    /**
     * Core temp SUMMARY: jumlah pengukuran per plant, dikelompokkan
     * std / over / under / skipped (aturan sama dengan dashboard).
     */
    public function coreTempStatistics(Request $request)
    {
        $validated = $this->validateFilters($request);
        [$from, $to] = $this->resolveRange($validated);
        [$areas] = $this->resolveAreas($validated);

        $reports = ReportSmokeHouse::withoutGlobalScope(UserAreaScope::class)
            ->whereIn('area_uuid', $areas->pluck('uuid')->all())
            ->where(function ($q) {
                $q->where('is_audit', false)->orWhereNull('is_audit');
            })
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->with('details.steps')
            ->get();

        // [area_uuid => ['total' => n, 'std' => n, 'over' => n, 'under' => n, 'skipped' => n]]
        $counts = [];
        foreach ($reports as $report) {
            foreach ($report->details as $detail) {
                $measure = $this->coreTempMeasure($detail);

                if (!$measure) {
                    continue;
                }

                $counts[$report->area_uuid] ??= ['total' => 0, 'std' => 0, 'over' => 0, 'under' => 0, 'skipped' => 0];
                $counts[$report->area_uuid]['total']++;
                $counts[$report->area_uuid][$this->classifyCoreTemp(...$measure)]++;
            }
        }

        $data = $areas->map(fn ($area) => [
            'plant'     => ['uuid' => $area->uuid, 'name' => $area->name],
            'core_temp' => $counts[$area->uuid] ?? ['total' => 0, 'std' => 0, 'over' => 0, 'under' => 0, 'skipped' => 0],
        ])->values();

        return response()->json([
            'success' => true,
            'filters' => $this->filtersPayload($validated),
            'data'    => $data,
        ]);
    }

    // =====================================================================
    // RESPONSE BUILDER (summary & core temp, tanpa pagination)
    // =====================================================================
    private function respond(Request $request, array $sections)
    {
        $validated = $this->validateFilters($request);
        [$from, $to] = $this->resolveRange($validated);
        [$areas, $areaUuids] = $this->resolveAreas($validated);

        // [section => [area_uuid => [date => rows[]]]]
        $collected = [];
        if (in_array('core_temp', $sections, true)) {
            $collected['core_temp'] = $this->collectCoreTemp($from, $to, $areaUuids);
        }
        if (in_array('metal_detector', $sections, true)) {
            $collected['metal_detector'] = $this->collectMetalDetector($from, $to, $areaUuids);
        }

        $data = $areas->map(function ($area) use ($collected) {
            $dates = collect($collected)
                ->flatMap(fn ($perArea) => array_keys($perArea[$area->uuid] ?? []))
                ->unique()
                ->sort()
                ->values();

            $records = $dates->map(function ($date) use ($collected, $area) {
                $record = ['date' => $date];

                foreach ($collected as $section => $perArea) {
                    $record[$section] = $perArea[$area->uuid][$date] ?? [];
                }

                return $record;
            })->values();

            return [
                'plant'   => ['uuid' => $area->uuid, 'name' => $area->name],
                'records' => $records,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'filters' => $this->filtersPayload($validated),
            'data'    => $data,
        ]);
    }

    // =====================================================================
    // METAL DETECTOR QUERIES
    // =====================================================================

    /**
     * Satu query dasar untuk summary dan detail, supaya angkanya selalu sama.
     * Audit, test piece, dan baris tanpa produk tidak dihitung.
     */
    private function detailQuery(Carbon $from, Carbon $to, array $areaUuids): Builder
    {
        $reports = ReportMdProduct::withoutGlobalScope(UserAreaScope::class)
            ->select(['uuid as md_report_uuid', 'area_uuid as report_area_uuid', 'date as report_date'])
            ->whereIn('area_uuid', $areaUuids)
            ->where(function ($q) {
                $q->where('is_audit', false)->orWhereNull('is_audit');
            })
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString());

        $model = new DetailMdProduct();
        $table = $model->getTable();

        return $model->newQuery()
            ->joinSub($reports, 'reports', 'reports.md_report_uuid', '=', "{$table}.report_uuid")
            ->where(function ($q) use ($table) {
                $q->where("{$table}.is_test_piece", false)
                  ->orWhereNull("{$table}.is_test_piece");
            })
            ->whereNotNull("{$table}.product_uuid");
    }

    private function onlyFail(Builder $query): Builder
    {
        $column = $query->getModel()->getTable() . '.status';

        return $query->where(fn ($q) => $q->where($column, '!=', 1)->orWhereNull($column));
    }

    private function countMetalDetector(Carbon $from, Carbon $to, array $areaUuids): array
    {
        $query = $this->detailQuery($from, $to, $areaUuids);
        $table = $query->getModel()->getTable();
        $status = $query->getQuery()->getGrammar()->wrap("{$table}.status");

        $rows = $query
            ->groupBy('reports.report_area_uuid')
            ->selectRaw("reports.report_area_uuid, COUNT(*) as total, SUM(CASE WHEN {$status} = 1 THEN 1 ELSE 0 END) as pass_count")
            ->get();

        $out = [];

        foreach ($rows as $row) {
            $total = (int) $row->total;
            $pass  = (int) $row->pass_count;

            $out[$row->report_area_uuid] = [
                'total' => $total,
                'pass'  => $pass,
                'fail'  => $total - $pass,
            ];
        }

        return $out;
    }

    // =====================================================================
    // COLLECTORS
    // =====================================================================

    /** Dipakai oleh summary() (seluruh periode, tanpa pagination). */
    private function collectMetalDetector(Carbon $from, Carbon $to, ?array $areaUuids): array
    {
        $reports = ReportMdProduct::withoutGlobalScope(UserAreaScope::class)
            ->when($areaUuids, fn ($q) => $q->whereIn('area_uuid', $areaUuids))
            ->where(function ($q) {
                $q->where('is_audit', false)->orWhereNull('is_audit');
            })
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->with([
                'details' => function ($q) {
                    $q->where(fn ($w) => $w->where('is_test_piece', false)->orWhereNull('is_test_piece'))
                      ->whereNotNull('product_uuid')
                      ->orderBy('time');
                },
                'details.product' => fn ($q) => $q->withoutGlobalScope(UserAreaScope::class),
                'details.positions',
            ])
            ->orderBy('date')
            ->get();

        $out = [];

        foreach ($reports as $report) {
            $date = Carbon::parse($report->date)->format('Y-m-d');

            foreach ($report->details as $detail) {
                $out[$report->area_uuid][$date][] = $this->mapMetalDetector($detail);
            }
        }

        return $out;
    }

    private function mapMetalDetector($detail): array
    {
        return [
            'product_uuid'    => $detail->product_uuid,
            'product'         => $detail->product?->product_name,
            'weight_grams'    => $detail->gramase !== null ? (float) $detail->gramase : null,
            'production_code' => $detail->production_code,
            'fe'              => $this->positionsFor($detail, 'fe'),
            'nfe'             => $this->positionsFor($detail, 'nfe'),
            'sus'             => $this->positionsFor($detail, 'sus'),
            'status'          => $detail->status ? 'PASS' : 'FAIL',
        ];
    }

    private function collectCoreTemp(Carbon $from, Carbon $to, ?array $areaUuids): array
    {
        $reports = ReportSmokeHouse::withoutGlobalScope(UserAreaScope::class)
            ->when($areaUuids, fn ($q) => $q->whereIn('area_uuid', $areaUuids))
            ->where(function ($q) {
                $q->where('is_audit', false)->orWhereNull('is_audit');
            })
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->with([
                'details' => fn ($q) => $q->orderBy('start_process'),
                'details.product' => fn ($q) => $q->withoutGlobalScope(UserAreaScope::class),
                'details.steps',
            ])
            ->orderBy('date')
            ->get();

        $out = [];

        foreach ($reports as $report) {
            $date = Carbon::parse($report->date)->format('Y-m-d');

            foreach ($report->details as $detail) {
                $row = $this->mapCoreTemp($detail);

                if ($row) {
                    $out[$report->area_uuid][$date][] = $row;
                }
            }
        }

        return $out;
    }

    private function coreTempDetailQuery(Carbon $from, Carbon $to, array $areaUuids): Builder
    {
        $relation   = (new ReportSmokeHouse())->details();
        $model      = $relation->getRelated();
        $table      = $model->getTable();
        $foreignKey = $relation->getForeignKeyName();
        $localKey   = $relation->getLocalKeyName();

        $reports = ReportSmokeHouse::withoutGlobalScope(UserAreaScope::class)
            ->select(["{$localKey} as sh_report_key", 'area_uuid as report_area_uuid', 'date as report_date'])
            ->whereIn('area_uuid', $areaUuids)
            ->where(function ($q) {
                $q->where('is_audit', false)->orWhereNull('is_audit');
            })
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString());

        return $model->newQuery()
            ->joinSub($reports, 'reports', 'reports.sh_report_key', '=', "{$table}.{$foreignKey}")
            // hanya proses yang punya step terukur (selain Showering & Cooling Down)
            ->whereHas('steps', function ($q) {
                $q->where(fn ($w) => $w->where('process_name', '!=', self::SHOWERING_PROCESS)->orWhereNull('process_name'))
                  ->whereNotNull('actual_ct')
                  ->whereRaw("TRIM(actual_ct) != ''");
            });
    }

    /** [actual, lower, upper] dari step terakhir yang terukur, atau null bila tidak ada. */
    private function coreTempMeasure($detail): ?array
    {
        // step terakhir (selain Showering & Cooling Down) yang actual_ct-nya terisi
        $step = $detail->steps
            ->filter(fn ($s) =>
                $s->process_name !== self::SHOWERING_PROCESS
                && $s->actual_ct !== null
                && trim((string) $s->actual_ct) !== ''
            )
            ->last();

        if (!$step) {
            return null;
        }

        [$lower, $upper] = $this->parseLimit($step->setting_ct);

        return [$this->toFloat($step->actual_ct), $lower, $upper];
    }

    private function mapCoreTemp($detail): ?array
    {
        $measure = $this->coreTempMeasure($detail);

        if (!$measure) {
            return null;
        }

        [$actual, $lower, $upper] = $measure;

        return [
            'product_uuid'    => $detail->product_uuid,
            'product'         => $detail->product?->product_name,
            'production_code' => $detail->production_code,
            'upper_temp'      => $upper,
            'lower_temp'      => $lower,
            'actual_temp'     => $actual,
            'is_within_limit' => $this->withinLimit($actual, $lower, $upper),
        ];
    }

    /** std / over / under / skipped; sama dengan klasifikasi di dashboard. */
    private function classifyCoreTemp(?float $actual, ?float $lower, ?float $upper): string
    {
        if ($actual === null || ($lower === null && $upper === null)) {
            return 'skipped';
        }
        if ($lower !== null && $actual < $lower) {
            return 'under';
        }
        if ($upper !== null && $actual > $upper) {
            return 'over';
        }

        return 'std';
    }

    // =====================================================================
    // FILTER HELPERS
    // =====================================================================
    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'plant_uuid' => 'nullable|exists:areas,uuid',
            'plant_name' => 'nullable|string|max:100',
            'date'       => 'nullable|date_format:Y-m-d',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date'   => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'month'      => 'nullable|date_format:Y-m',
            'page'       => 'nullable|integer|min:1',
            'per_page'   => 'nullable|integer|min:1|max:' . self::MAX_PER_PAGE,
            'fail_only'  => 'nullable|boolean',
        ]);
    }

    /**
     * Semua plant, atau dipersempit lewat plant_uuid dan/atau plant_name.
     *
     * return [Collection $areas, ?array $areaUuids]  (null = tidak dibatasi)
     */
    private function resolveAreas(array $validated): array
    {
        $plantUuid = $validated['plant_uuid'] ?? null;
        $plantName = isset($validated['plant_name']) ? trim($validated['plant_name']) : null;

        /** @var Collection $areas */
        $areas = Area::query()
            ->when($plantUuid, fn ($q) => $q->where('uuid', $plantUuid))
            ->when($plantName, fn ($q) => $q->whereRaw('LOWER(name) = ?', [mb_strtolower($plantName)]))
            ->orderBy('name')
            ->get();

        if ($plantName && $areas->isEmpty()) {
            throw ValidationException::withMessages([
                'plant_name' => 'Plant dengan nama tersebut tidak ditemukan.',
            ]);
        }

        $areaUuids = ($plantUuid || $plantName) ? $areas->pluck('uuid')->all() : null;

        return [$areas, $areaUuids];
    }

    private function filtersPayload(array $validated): array
    {
        return [
            'date'       => $validated['date'] ?? null,
            'start_date' => $validated['start_date'] ?? null,
            'end_date'   => $validated['end_date'] ?? null,
            'month'      => $validated['month'] ?? null,
            'plant_uuid' => $validated['plant_uuid'] ?? null,
            'plant_name' => isset($validated['plant_name']) ? trim($validated['plant_name']) : null,
        ];
    }

    /**
     * Prioritas: date > start_date+end_date > month > bulan berjalan.
     * Maksimal rentang 31 hari.
     */
    private function resolveRange(array $validated): array
    {
        if (!empty($validated['date'])) {
            $from = $to = Carbon::parse($validated['date'])->startOfDay();
        } elseif (!empty($validated['start_date']) && !empty($validated['end_date'])) {
            $from = Carbon::parse($validated['start_date'])->startOfDay();
            $to   = Carbon::parse($validated['end_date'])->startOfDay();
        } else {
            $base = !empty($validated['month'])
                ? Carbon::createFromFormat('Y-m', $validated['month'])
                : now();
            $from = $base->copy()->startOfMonth();
            $to   = $base->copy()->endOfMonth()->startOfDay();
        }

        if ($from->diffInDays($to) > 31) {
            throw ValidationException::withMessages([
                'range' => 'Rentang tanggal maksimal 31 hari.',
            ]);
        }

        return [$from, $to];
    }

    // =====================================================================
    // METAL DETECTOR HELPERS
    // =====================================================================
    private function positionsFor($detail, string $specimenKey): array
    {
        $result = ['front' => null, 'middle' => null, 'back' => null];

        foreach ($detail->positions as $pos) {
            if ($this->normalizeSpecimen($pos->specimen) !== $specimenKey) {
                continue;
            }

            $position = $this->normalizePosition($pos->position);
            if ($position) {
                $result[$position] = (bool) $pos->status;
            }
        }

        return $result;
    }

    private function normalizeSpecimen(?string $value): ?string
    {
        $v = preg_replace('/[^a-z0-9]/', '', strtolower((string) $value));

        return match (true) {
            str_starts_with($v, 'nonfe'), str_starts_with($v, 'nfe') => 'nfe',
            str_starts_with($v, 'fe')                                => 'fe',
            str_starts_with($v, 'sus')                               => 'sus',
            default                                                  => null,
        };
    }

    private function normalizePosition(?string $value): ?string
    {
        return match (strtolower(trim((string) $value))) {
            'd', 'front', 'depan'     => 'front',
            't', 'middle', 'tengah'   => 'middle',
            'b', 'back', 'belakang'   => 'back',
            default                   => null, // 'dl' dan lainnya diabaikan
        };
    }

    // =====================================================================
    // CORE TEMP HELPERS
    // =====================================================================
    private function toFloat($value): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $v = str_replace(',', '.', trim((string) $value));

        return is_numeric($v) ? (float) $v : null;
    }

    /**
     * "81.00-84.00" => [81, 84]; "80 ± 2" => [78, 82]; "72" => [72, null] (minimum)
     * return [lower, upper]
     */
    private function parseLimit($setting): array
    {
        $std = (string) $setting;
        $num = '\d+(?:[.,]\d+)?';

        if (preg_match("/({$num})\s*(?:±|\+\/-|\+-)\s*({$num})/u", $std, $m)) {
            $a = (float) str_replace(',', '.', $m[1]);
            $b = (float) str_replace(',', '.', $m[2]);

            return [$a - $b, $a + $b];
        }

        preg_match_all("/{$num}/", $std, $m);
        $nums = array_map(fn ($n) => (float) str_replace(',', '.', $n), $m[0]);

        return match (count($nums)) {
            0       => [null, null],
            1       => [$nums[0], null],
            default => [min($nums[0], $nums[1]), max($nums[0], $nums[1])],
        };
    }

    private function withinLimit(?float $actual, ?float $lower, ?float $upper): ?bool
    {
        if ($actual === null || ($lower === null && $upper === null)) {
            return null;
        }
        if ($lower !== null && $actual < $lower - 0.0001) {
            return false;
        }
        if ($upper !== null && $actual > $upper + 0.0001) {
            return false;
        }

        return true;
    }
}