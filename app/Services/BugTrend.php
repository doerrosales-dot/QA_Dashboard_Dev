<?php

namespace App\Services;

use App\Support\CardCreatedAt;
use Illuminate\Support\Carbon;

class BugTrend
{
    public const PERIODS = ['day', 'week', 'quarter'];

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return array{
     *     period: string,
     *     label: string,
     *     total: int,
     *     fixes: int,
     *     completion_rate: int|null,
     *     peak: int,
     *     points: list<array{key: string, label: string, count: int, fixes: int, completion_rate: int|null}>
     * }
     */
    public function series(array $cards, string $period = 'day'): array
    {
        $period = in_array($period, self::PERIODS, true) ? $period : 'day';
        $buckets = $this->emptyBuckets($period);
        $totalBugs = 0;
        $totalFixes = 0;

        foreach ($cards as $card) {
            $kinds = $card['kinds'] ?? [];
            $isBug = in_array('bug', $kinds, true);
            $isFix = in_array('bugfix', $kinds, true);

            if (! $isBug && ! $isFix) {
                continue;
            }

            $created = CardCreatedAt::resolve($card);

            if ($created === null) {
                continue;
            }

            $key = $this->bucketKey($created, $period);

            if (! array_key_exists($key, $buckets)) {
                continue;
            }

            if ($isBug) {
                $buckets[$key]['count']++;
                $totalBugs++;
            }

            if ($isFix) {
                $buckets[$key]['fixes']++;
                $totalFixes++;
            }
        }

        $points = [];

        foreach ($buckets as $bucket) {
            $bucket['completion_rate'] = $this->completionRate($bucket['count'], $bucket['fixes']);
            $points[] = $bucket;
        }

        $peak = 0;

        foreach ($points as $point) {
            $peak = max($peak, $point['count']);
        }

        return [
            'period' => $period,
            'label' => match ($period) {
                'week' => 'Bugs reported by week',
                'quarter' => 'Bugs reported by quarter',
                default => 'Bugs reported by day',
            },
            'total' => $totalBugs,
            'fixes' => $totalFixes,
            'completion_rate' => $this->completionRate($totalBugs, $totalFixes),
            'peak' => $peak,
            'points' => $points,
        ];
    }

    /**
     * @return array<string, array{key: string, label: string, count: int, fixes: int, completion_rate: null}>
     */
    private function emptyBuckets(string $period): array
    {
        $now = now('Asia/Shanghai');
        $buckets = [];

        if ($period === 'day') {
            $cursor = $now->copy()->startOfDay()->subDays(13);

            for ($i = 0; $i < 14; $i++) {
                $day = $cursor->copy()->addDays($i);
                $key = $day->toDateString();
                $buckets[$key] = $this->emptyPoint($key, $day->format('M j'));
            }

            return $buckets;
        }

        if ($period === 'week') {
            $cursor = $now->copy()->startOfWeek(Carbon::MONDAY)->subWeeks(7);

            for ($i = 0; $i < 8; $i++) {
                $week = $cursor->copy()->addWeeks($i);
                $key = $week->toDateString();
                $buckets[$key] = $this->emptyPoint($key, $week->format('M j'));
            }

            return $buckets;
        }

        $cursor = $now->copy()->startOfQuarter()->subQuarters(3);

        for ($i = 0; $i < 4; $i++) {
            $quarter = $cursor->copy()->addQuarters($i);
            $key = $quarter->format('Y').'-Q'.$quarter->quarter;
            $buckets[$key] = $this->emptyPoint($key, 'Q'.$quarter->quarter.' '.$quarter->format('Y'));
        }

        return $buckets;
    }

    /**
     * @return array{key: string, label: string, count: int, fixes: int, completion_rate: null}
     */
    private function emptyPoint(string $key, string $label): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'count' => 0,
            'fixes' => 0,
            'completion_rate' => null,
        ];
    }

    private function completionRate(int $bugs, int $fixes): ?int
    {
        $denominator = $bugs + $fixes;

        if ($denominator === 0) {
            return null;
        }

        return (int) round(($fixes / $denominator) * 100);
    }

    private function bucketKey(Carbon $created, string $period): string
    {
        $local = $created->copy()->timezone('Asia/Shanghai');

        return match ($period) {
            'week' => $local->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            'quarter' => $local->format('Y').'-Q'.$local->quarter,
            default => $local->toDateString(),
        };
    }
}
