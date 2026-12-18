<?php

namespace App\Services;

use App\Enums\MemoStatus;
use App\Models\ActivityLog;
use App\Models\Memo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function getSummaryData(int $selectedYear): array
    {
        $statusCounts = Memo::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $approvedCount = (int) ($statusCounts[MemoStatus::APPROVED->value] ?? 0);
        $uploadedCount = (int) ($statusCounts[MemoStatus::UPLOADED->value] ?? 0);
        $needsReviewCount = (int) ($statusCounts[MemoStatus::NEEDS_REVIEW->value] ?? 0);
        $processingCount = (int) ($statusCounts[MemoStatus::PROCESSING->value] ?? 0);
        $failedCount = (int) ($statusCounts[MemoStatus::FAILED->value] ?? 0);

        $totalMemos = $approvedCount + $uploadedCount + $needsReviewCount + $processingCount + $failedCount;

        $recentActivities = ActivityLog::query()
            ->with(['user:id,name', 'memo:id,memo_number,subject'])
            ->latest('created_at')
            ->limit(8)
            ->get();

        return [
            'kpis' => [
                'approved' => $approvedCount,
                'uploaded' => $uploadedCount,
                'needs_review' => $needsReviewCount,
                'failed' => $failedCount,
                'total' => $totalMemos,
            ],
            'selectedYear' => $selectedYear,
            'availableYears' => $this->getAvailableYears($selectedYear),
            'monthlyStats' => $this->getMonthlyArchiveStats($selectedYear),
            'recentActivities' => $recentActivities,
        ];
    }

    /**
     * @return Collection<int, int>
     */
    private function getAvailableYears(int $selectedYear): Collection
    {
        $yearExpr = $this->yearExpression();

        $years = Memo::query()
            ->selectRaw("DISTINCT {$yearExpr} as year_val")
            ->orderByDesc('year_val')
            ->pluck('year_val')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->values();

        if (! $years->contains($selectedYear)) {
            $years->prepend($selectedYear);
            $years = $years->sortDesc()->values();
        }

        return $years;
    }

    /**
     * @return array<int, array{month: int, label: string, approved: int, total: int}>
     */
    private function getMonthlyArchiveStats(int $year): array
    {
        $yearExpr = $this->yearExpression();
        $monthExpr = $this->monthExpression();

        $rows = Memo::query()
            ->selectRaw("{$monthExpr} as month_num")
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as approved_count', [MemoStatus::APPROVED->value])
            ->whereRaw("{$yearExpr} = ?", [$year])
            ->groupBy('month_num')
            ->get()
            ->keyBy(fn ($row) => (int) $row->month_num);

        $monthLabels = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $stats = [];
        foreach ($monthLabels as $num => $label) {
            $row = $rows->get($num);
            $stats[] = [
                'month' => $num,
                'label' => $label,
                'approved' => (int) ($row->approved_count ?? 0),
                'total' => (int) ($row->total_count ?? 0),
            ];
        }

        return $stats;
    }

    private function yearExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', COALESCE(memo_date, created_at)) AS INTEGER)"
            : 'YEAR(COALESCE(memo_date, created_at))';
    }

    private function monthExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', COALESCE(memo_date, created_at)) AS INTEGER)"
            : 'MONTH(COALESCE(memo_date, created_at))';
    }
}