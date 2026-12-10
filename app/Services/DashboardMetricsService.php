<?php

namespace App\Services;

use App\Models\StreamingIncome;
use App\Platform;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    /**
     * @return array{
     *     summary: array{
     *         today: array{amount: int, count: int, label: string},
     *         week: array{amount: int, count: int, label: string},
     *         month: array{amount: int, count: int, label: string},
     *         overall: array{amount: int, gross_amount: int, fee_amount: int, count: int, earliest: ?string, latest: ?string}
     *     },
     *     platforms: array<string, array{label: string, amount: int, gross_amount: int, fee_amount: int, count: int, share: float}>,
     *     recent_days: list<array{date: string, label: string, amount: int, count: int, ratio: float}>,
     *     has_data: bool
     * }
     */
    public function getSummary(?CarbonInterface $referenceNow = null): array
    {
        $now = ($referenceNow ?? now())->copy()->timezone(config('app.timezone'));

        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        $weekStart = $now->copy()->startOfWeek(CarbonInterface::MONDAY);
        $weekEnd = $now->copy()->endOfWeek(CarbonInterface::SUNDAY);

        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $todayStats = $this->aggregateRange($todayStart, $todayEnd);
        $weekStats = $this->aggregateRange($weekStart, $weekEnd);
        $monthStats = $this->aggregateRange($monthStart, $monthEnd);

        $overallRow = StreamingIncome::query()
            ->selectRaw('COALESCE(SUM(amount), 0) as total_amount')
            ->selectRaw('COALESCE(SUM(gross_amount), 0) as total_gross')
            ->selectRaw('COALESCE(SUM(fee_amount), 0) as total_fee')
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('MIN(transaction_date) as earliest_date')
            ->selectRaw('MAX(transaction_date) as latest_date')
            ->first();

        $overallAmount = (int) ($overallRow?->total_amount ?? 0);
        $overallCount = (int) ($overallRow?->total_count ?? 0);

        $platformRows = StreamingIncome::query()
            ->select('platform')
            ->selectRaw('COALESCE(SUM(amount), 0) as total_amount')
            ->selectRaw('COALESCE(SUM(gross_amount), 0) as total_gross')
            ->selectRaw('COALESCE(SUM(fee_amount), 0) as total_fee')
            ->selectRaw('COUNT(*) as total_count')
            ->groupBy('platform')
            ->get()
            ->keyBy(static fn (StreamingIncome $row): string => $row->platform instanceof Platform ? $row->platform->value : (string) $row->platform);

        $platforms = [];
        foreach (Platform::cases() as $platform) {
            $row = $platformRows->get($platform->value);
            $amount = (int) ($row?->total_amount ?? 0);
            $platforms[$platform->value] = [
                'label' => $platform->label(),
                'amount' => $amount,
                'gross_amount' => (int) ($row?->total_gross ?? 0),
                'fee_amount' => (int) ($row?->total_fee ?? 0),
                'count' => (int) ($row?->total_count ?? 0),
                'share' => $overallAmount > 0 ? round(($amount / $overallAmount) * 100, 1) : 0.0,
            ];
        }

        $recentDayRows = DB::table('streaming_incomes')
            ->selectRaw('DATE(transaction_date) as day_date')
            ->selectRaw('COALESCE(SUM(amount), 0) as total_amount')
            ->selectRaw('COUNT(*) as tx_count')
            ->groupBy(DB::raw('DATE(transaction_date)'))
            ->orderByDesc('day_date')
            ->limit(7)
            ->get()
            ->reverse()
            ->values();

        $maxDailyAmount = (int) ($recentDayRows->max('total_amount') ?? 0);
        $recentDays = [];
        foreach ($recentDayRows as $dayRow) {
            $dayCarbon = Carbon::parse((string) $dayRow->day_date, config('app.timezone'))->locale('id');
            $dayAmount = (int) $dayRow->total_amount;
            $recentDays[] = [
                'date' => (string) $dayRow->day_date,
                'label' => $dayCarbon->translatedFormat('d M'),
                'amount' => $dayAmount,
                'count' => (int) $dayRow->tx_count,
                'ratio' => $maxDailyAmount > 0 ? round(($dayAmount / $maxDailyAmount) * 100, 1) : 0.0,
            ];
        }

        return [
            'summary' => [
                'today' => [
                    'amount' => $todayStats['amount'],
                    'count' => $todayStats['count'],
                    'label' => $now->copy()->locale('id')->translatedFormat('d M Y'),
                ],
                'week' => [
                    'amount' => $weekStats['amount'],
                    'count' => $weekStats['count'],
                    'label' => $weekStart->copy()->locale('id')->translatedFormat('d M').' - '.$weekEnd->copy()->locale('id')->translatedFormat('d M'),
                ],
                'month' => [
                    'amount' => $monthStats['amount'],
                    'count' => $monthStats['count'],
                    'label' => $now->copy()->locale('id')->translatedFormat('F Y'),
                ],
                'overall' => [
                    'amount' => $overallAmount,
                    'gross_amount' => (int) ($overallRow?->total_gross ?? 0),
                    'fee_amount' => (int) ($overallRow?->total_fee ?? 0),
                    'count' => $overallCount,
                    'earliest' => $overallRow?->earliest_date !== null
                        ? Carbon::parse((string) $overallRow->earliest_date, config('app.timezone'))->locale('id')->translatedFormat('d M Y')
                        : null,
                    'latest' => $overallRow?->latest_date !== null
                        ? Carbon::parse((string) $overallRow->latest_date, config('app.timezone'))->locale('id')->translatedFormat('d M Y H:i')
                        : null,
                ],
            ],
            'platforms' => $platforms,
            'recent_days' => $recentDays,
            'has_data' => $overallCount > 0,
        ];
    }

    /**
     * @return array{amount: int, count: int}
     */
    private function aggregateRange(CarbonInterface $start, CarbonInterface $end): array
    {
        $row = StreamingIncome::query()
            ->whereBetween('transaction_date', [
                $start->format('Y-m-d H:i:s'),
                $end->format('Y-m-d H:i:s'),
            ])
            ->selectRaw('COALESCE(SUM(amount), 0) as total_amount')
            ->selectRaw('COUNT(*) as total_count')
            ->first();

        return [
            'amount' => (int) ($row?->total_amount ?? 0),
            'count' => (int) ($row?->total_count ?? 0),
        ];
    }
}
