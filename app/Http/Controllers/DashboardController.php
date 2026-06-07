<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Models\Lead;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** @var array<string,string> */
    private const RANGE_LABELS = [
        '7d' => 'Last 7 days',
        '30d' => 'Last 30 days',
        '90d' => 'Last 90 days',
        'ytd' => 'Year to date',
        'custom' => 'Custom range',
    ];

    public function __invoke(Request $request): Response
    {
        return Inertia::render('Dashboard', $this->payload($request));
    }

    public function data(Request $request): JsonResponse
    {
        $payload = $this->payload($request);
        unset($payload['rangeOptions'], $payload['recent']);

        return response()->json($payload);
    }

    /**
     * @return array<string,mixed>
     */
    private function payload(Request $request): array
    {
        $range = $this->normalizeRange($request->string('range')->toString());
        [$from, $to] = $this->resolveWindow($range, $request);
        [$prevFrom, $prevTo] = $this->previousWindow($from, $to);

        $countsByStatus = Lead::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $statusBreakdown = collect(LeadStatus::cases())
            ->map(fn (LeadStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
                'count' => (int) ($countsByStatus[$s->value] ?? 0),
            ])
            ->values()
            ->all();

        $windowTotal = array_sum(array_column($statusBreakdown, 'count'));
        $converted = (int) ($countsByStatus[LeadStatus::Converted->value] ?? 0);
        $rejected = (int) ($countsByStatus[LeadStatus::Rejected->value] ?? 0);
        $openPipeline = $windowTotal - $converted - $rejected;
        $conversionRate = $windowTotal > 0 ? round(($converted / $windowTotal) * 100, 1) : 0.0;

        $prevTotal = Lead::query()->whereBetween('created_at', [$prevFrom, $prevTo])->count();
        $prevConverted = Lead::query()
            ->whereBetween('created_at', [$prevFrom, $prevTo])
            ->where('status', LeadStatus::Converted->value)
            ->count();
        $prevConversionRate = $prevTotal > 0 ? round(($prevConverted / $prevTotal) * 100, 1) : 0.0;
        $prevOpen = Lead::query()
            ->whereBetween('created_at', [$prevFrom, $prevTo])
            ->whereNotIn('status', [LeadStatus::Converted->value, LeadStatus::Rejected->value])
            ->count();

        $typeBreakdown = Lead::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('lead_type, count(*) as total')
            ->groupBy('lead_type')
            ->pluck('total', 'lead_type')
            ->all();

        $typeStats = collect(LeadType::cases())
            ->map(fn (LeadType $t) => [
                'value' => $t->value,
                'label' => $t->label(),
                'count' => (int) ($typeBreakdown[$t->value] ?? 0),
            ])
            ->values()
            ->all();

        $regionStats = collect(
            Lead::query()
                ->whereBetween('created_at', [$from, $to])
                ->whereNotNull('region')
                ->where('region', '!=', '')
                ->selectRaw('region, count(*) as total')
                ->groupBy('region')
                ->orderByDesc('total')
                ->limit(6)
                ->get()
                ->toArray()
        )
            ->map(fn (array $row) => [
                'region' => (string) ($row['region'] ?? ''),
                'count' => (int) ($row['total'] ?? 0),
            ])
            ->all();

        $hourlyRaw = Lead::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('EXTRACT(HOUR FROM created_at) as hour, count(*) as total')
            ->groupBy('hour')
            ->pluck('total', 'hour')
            ->all();

        $hourly = [];
        for ($h = 0; $h < 24; $h++) {
            $hourly[] = ['hour' => $h, 'count' => (int) ($hourlyRaw[$h] ?? 0)];
        }

        $recent = Lead::query()
            ->with('assignedTo:id,name')
            ->latest()
            ->take(6)
            ->get()
            ->map(fn (Lead $lead) => [
                'id' => $lead->id,
                'ulid' => $lead->ulid,
                'name' => $lead->name,
                'phone' => $lead->phone,
                'lead_type' => $lead->lead_type->value,
                'lead_type_label' => $lead->lead_type->label(),
                'status' => $lead->status->value,
                'status_label' => $lead->status->label(),
                'created_at' => $lead->created_at?->toIso8601String(),
                'assigned_to' => $lead->assignedTo
                    ? ['id' => $lead->assignedTo->id, 'name' => $lead->assignedTo->name]
                    : null,
            ])
            ->all();

        $current = $this->dailySeries($from, $to);
        $previous = $this->dailySeries($prevFrom, $prevTo);

        return [
            'range' => [
                'value' => $range,
                'label' => self::RANGE_LABELS[$range] ?? self::RANGE_LABELS['30d'],
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'rangeOptions' => collect(self::RANGE_LABELS)
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
            'metrics' => [
                'total' => $windowTotal,
                'total_delta_pct' => $this->deltaPct($windowTotal, $prevTotal),
                'open_pipeline' => $openPipeline,
                'open_pipeline_delta_pct' => $this->deltaPct($openPipeline, $prevOpen),
                'converted' => $converted,
                'converted_delta_pct' => $this->deltaPct($converted, $prevConverted),
                'conversion_rate' => $conversionRate,
                'conversion_rate_delta' => round($conversionRate - $prevConversionRate, 1),
                'previous_total' => $prevTotal,
            ],
            'statusBreakdown' => $statusBreakdown,
            'typeStats' => $typeStats,
            'regionStats' => $regionStats,
            'hourly' => $hourly,
            'dailySeries' => $current,
            'previousSeries' => $previous,
            'recent' => $recent,
        ];
    }

    private function normalizeRange(string $raw): string
    {
        return array_key_exists($raw, self::RANGE_LABELS) ? $raw : '30d';
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable} */
    private function resolveWindow(string $range, Request $request): array
    {
        $now = CarbonImmutable::now()->endOfDay();

        if ($range === 'custom') {
            $from = $this->parseDate($request->string('from')->toString()) ?? $now->subDays(29)->startOfDay();
            $to = $this->parseDate($request->string('to')->toString()) ?? $now;

            return $from->lessThanOrEqualTo($to)
                ? [$from->startOfDay(), $to->endOfDay()]
                : [$to->startOfDay(), $from->endOfDay()];
        }

        return match ($range) {
            '7d' => [$now->subDays(6)->startOfDay(), $now],
            '90d' => [$now->subDays(89)->startOfDay(), $now],
            'ytd' => [$now->startOfYear(), $now],
            default => [$now->subDays(29)->startOfDay(), $now],
        };
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable} */
    private function previousWindow(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $diff = $from->diffInSeconds($to) + 1;
        $prevTo = $from->subSecond();
        $prevFrom = $prevTo->subSeconds($diff - 1);

        return [$prevFrom, $prevTo];
    }

    private function parseDate(string $raw): ?CarbonImmutable
    {
        if ($raw === '') {
            return null;
        }
        try {
            return CarbonImmutable::parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return list<array{date:string,label:string,count:int}>
     */
    private function dailySeries(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $raw = Lead::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('DATE(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day')
            ->all();

        $series = [];
        $cursor = $from->startOfDay();
        $end = $to->startOfDay();

        while ($cursor->lessThanOrEqualTo($end)) {
            $key = $cursor->toDateString();
            $series[] = [
                'date' => $key,
                'label' => $cursor->format('M j'),
                'count' => (int) ($raw[$key] ?? 0),
            ];
            $cursor = $cursor->addDay();
        }

        return $series;
    }

    private function deltaPct(int $current, int $previous): float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
