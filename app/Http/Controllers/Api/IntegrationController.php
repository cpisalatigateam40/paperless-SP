<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\ReportMdProduct;
use App\Models\ReportSmokeHouse;
use App\Scopes\UserAreaScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class IntegrationController extends Controller
{
    private const SHOWERING_PROCESS = 'Showering & Cooling Down';

    // =====================================================================
    // METAL DETECTOR
    // =====================================================================
    public function metalDetector(Request $request)
    {
        $validated = $this->validateFilters($request);
        [$from, $to] = $this->resolveRange($validated);

        $plantUuid = $validated['plant_uuid'] ?? null;
        $area = $plantUuid ? Area::where('uuid', $plantUuid)->first() : null;

        $reports = ReportMdProduct::withoutGlobalScope(UserAreaScope::class)
            ->when($plantUuid, fn ($q) => $q->where('area_uuid', $plantUuid))
            ->where(function ($q) {
                $q->where('is_audit', false)->orWhereNull('is_audit');
            })
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->with([
                'area',
                'details' => function ($q) {
                    $q->where('is_test_piece', false)
                      ->whereNotNull('product_uuid')
                      ->orderBy('time');
                },
                'details.product' => fn ($q) => $q->withoutGlobalScope(UserAreaScope::class),
                'details.positions',
            ])
            ->orderBy('date')
            ->get();

        $data = $reports
            ->groupBy(fn ($r) => Carbon::parse($r->date)->format('Y-m-d'))
            ->map(function ($dayReports, $date) {
                $rows = [];

                foreach ($dayReports as $report) {
                    foreach ($report->details as $detail) {
                        $rows[] = [
                            'product_uuid'    => $detail->product_uuid,
                            'product'         => $detail->product?->product_name,
                            'weight_grams'    => $detail->gramase !== null ? (float) $detail->gramase : null,
                            'production_code' => $detail->production_code,
                            'fe'              => $this->positionsFor($detail, 'fe'),
                            'nfe'             => $this->positionsFor($detail, 'nfe'),
                            'sus'             => $this->positionsFor($detail, 'sus'),
                            'status'          => $detail->status ? '1' : '0',
                        ];
                    }
                }

                return [
                    'date'           => $date,
                    'metal_detector' => $rows,
                ];
            })
            ->values();

        return $this->respond($validated, $area, $data);
    }

    // =====================================================================
    // CORE TEMP (Smoke House)
    // =====================================================================
    public function coreTemp(Request $request)
    {
        $validated = $this->validateFilters($request);
        [$from, $to] = $this->resolveRange($validated);

        $plantUuid = $validated['plant_uuid'] ?? null;
        $area = $plantUuid ? Area::where('uuid', $plantUuid)->first() : null;

        $reports = ReportSmokeHouse::withoutGlobalScope(UserAreaScope::class)
            ->when($plantUuid, fn ($q) => $q->where('area_uuid', $plantUuid))
            ->where(function ($q) {
                $q->where('is_audit', false)->orWhereNull('is_audit');
            })
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->with([
                'area',
                'details' => fn ($q) => $q->orderBy('start_process'),
                'details.product' => fn ($q) => $q->withoutGlobalScope(UserAreaScope::class),
                'details.steps',
            ])
            ->orderBy('date')
            ->get();

        $data = $reports
            ->groupBy(fn ($r) => Carbon::parse($r->date)->format('Y-m-d'))
            ->map(function ($dayReports, $date) {
                $rows = [];

                foreach ($dayReports as $report) {
                    foreach ($report->details as $detail) {
                        // step cooking terakhir yang actual_ct-nya terisi
                        // (step Showering & Cooling Down tidak ikut)
                        $step = $detail->steps
                            ->filter(fn ($s) =>
                                $s->process_name !== self::SHOWERING_PROCESS
                                && $s->actual_ct !== null
                                && trim((string) $s->actual_ct) !== ''
                            )
                            ->last();

                        if (!$step) {
                            continue;
                        }

                        $actual = $this->toFloat($step->actual_ct);
                        [$lower, $upper] = $this->parseLimit($step->setting_ct);

                        $rows[] = [
                            'product_uuid'    => $detail->product_uuid,
                            'product'         => $detail->product?->product_name,
                            'production_code' => $detail->production_code,
                            'upper_temp'      => $upper,
                            'lower_temp'      => $lower,
                            'actual_temp'     => $actual,
                            'is_within_limit' => $this->withinLimit($actual, $lower, $upper),
                        ];
                    }
                }

                return [
                    'date'      => $date,
                    'core_temp' => $rows,
                ];
            })
            ->values();

        return $this->respond($validated, $area, $data);
    }

    // =====================================================================
    // SHARED HELPERS
    // =====================================================================
    private function respond(array $validated, ?Area $area, $data)
    {
        return response()->json([
            'success' => true,
            'filters' => [
                'date'       => $validated['date'] ?? null,
                'start_date' => $validated['start_date'] ?? null,
                'end_date'   => $validated['end_date'] ?? null,
                'month'      => $validated['month'] ?? null,
                'plant_uuid' => $validated['plant_uuid'] ?? null,
            ],
            'plant' => $area ? [
                'uuid' => $area->uuid,
                'name' => $area->name,
            ] : null,
            'data' => $data,
        ]);
    }

    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'plant_uuid' => 'nullable|exists:areas,uuid',
            'date'       => 'nullable|date_format:Y-m-d',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date'   => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'month'      => 'nullable|date_format:Y-m',
        ]);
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

    // ---------------- metal detector helpers ----------------

    /**
     * Ubah positions (specimen + position + status) jadi {front, middle, back}.
     */
    private function positionsFor($detail, string $specimenKey): array
    {
        $result = ['front' => null, 'middle' => null, 'back' => null];

        foreach ($detail->positions as $pos) {
            if ($this->normalizeSpecimen($pos->specimen) !== $specimenKey) {
                continue;
            }

            $position = $this->normalizePosition($pos->position);
            if ($position) {
                $result[$position] = $pos->status ? 1 : 0;
            }
        }

        return $result;
    }

    private function normalizeSpecimen(?string $value): ?string
    {
        $v = preg_replace('/[^a-z0-9]/', '', strtolower((string) $value));

        return match (true) {
            // non_fe_2mm -> nonfe2mm (cek duluan, karena juga mengandung "fe")
            str_starts_with($v, 'nonfe'), str_starts_with($v, 'nfe') => 'nfe',
            // fe_1_5mm -> fe15mm
            str_starts_with($v, 'fe')                                => 'fe',
            // sus_2_5mm -> sus25mm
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

    // ---------------- core temp helpers ----------------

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