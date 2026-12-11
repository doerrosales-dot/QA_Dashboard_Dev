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
     *     peak: int,
     *     points: list<array{key: string, label: string, count: int}>
     * }
     */
    public function series(array $cards, string $period = 'day'): array
    {
        $period = in_array($period, self::PERIODS, true) ? $period : 'day';
        $buckets = $this->emptyBuckets($period);
        $total = 0;

        foreach ($cards as $card) {
            if (! in_array('bug', $card['kinds'] ?? [], true)) {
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

            $buckets[$key]['count']++;
            $total++;
        }

        $points = array_values($buckets);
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
            'total' => $total,
            'peak' => $peak,
            'points' => $points,
        ];
    }

    /**
     * @return array<string, array{key: string, label: string, count: int}>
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
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $day->format('M j'),
                    'count' => 0,
                ];
            }

            return $buckets;
        }

        if ($period === 'week') {
            $cursor = $now->copy()->startOfWeek(Carbon::MONDAY)->subWeeks(7);

            for ($i = 0; $i < 8; $i++) {
                $week = $cursor->copy()->addWeeks($i);
                $key = $week->toDateString();
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $week->format('M j'),
                    'count' => 0,
                ];
            }

            return $buckets;
        }

        $cursor = $now->copy()->startOfQuarter()->subQuarters(3);

        for ($i = 0; $i < 4; $i++) {
            $quarter = $cursor->copy()->addQuarters($i);
            $key = $quarter->format('Y').'-Q'.$quarter->quarter;
            $buckets[$key] = [
                'key' => $key,
                'label' => 'Q'.$quarter->quarter.' '.$quarter->format('Y'),
                'count' => 0,
            ];
        }

        return $buckets;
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
