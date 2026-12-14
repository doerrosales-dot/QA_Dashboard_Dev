<?php

namespace Tests\Unit;

use App\Services\BugTrend;
use App\Support\CardCreatedAt;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BugTrendTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    #[Test]
    public function day_series_counts_bugs_into_calendar_days(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 12:00:00', 'Asia/Shanghai'));

        $series = (new BugTrend)->series([
            $this->bug('a', '2026-12-11T03:00:00+08:00'),
            $this->bug('b', '2026-12-11T18:00:00+08:00'),
            $this->bug('c', '2026-12-09T10:00:00+08:00'),
            $this->fix('d', '2026-12-11T12:00:00+08:00'),
        ], 'day');

        $this->assertSame('day', $series['period']);
        $this->assertSame(3, $series['total']);
        $this->assertSame(1, $series['fixes']);
        $this->assertSame(25, $series['completion_rate']);
        $this->assertSame(2, $series['peak']);
        $this->assertCount(14, $series['points']);
        $this->assertSame(2, $this->countFor($series, '2026-12-11'));
        $this->assertSame(1, $this->countFor($series, '2026-12-09'));
        $this->assertSame(0, $this->countFor($series, '2026-12-10'));
        $this->assertSame(1, $this->fixesFor($series, '2026-12-11'));
        $this->assertSame(33, $this->rateFor($series, '2026-12-11'));
        $this->assertNull($this->rateFor($series, '2026-12-10'));
    }

    #[Test]
    public function week_and_quarter_bucket_keys_follow_china_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 12:00:00', 'Asia/Shanghai'));

        $week = (new BugTrend)->series([
            $this->bug('a', '2026-12-10T12:00:00+08:00'),
            $this->bug('b', '2026-11-20T12:00:00+08:00'),
        ], 'week');

        $this->assertSame(1, $this->countFor($week, '2026-12-07'));
        $this->assertSame(1, $this->countFor($week, '2026-11-16'));

        $quarter = (new BugTrend)->series([
            $this->bug('a', '2026-12-10T12:00:00+08:00'),
            $this->bug('b', '2026-08-01T12:00:00+08:00'),
        ], 'quarter');

        $this->assertSame(1, $this->countFor($quarter, '2026-Q4'));
        $this->assertSame(1, $this->countFor($quarter, '2026-Q3'));
    }

    #[Test]
    public function trello_ids_decode_to_creation_times(): void
    {
        $created = CardCreatedAt::fromTrelloId('693a4c80aaaaaaaaaaaaaaaa');

        $this->assertNotNull($created);
        $this->assertSame(hexdec('693a4c80'), $created->copy()->timezone('UTC')->getTimestamp());
    }

    /**
     * @return array<string, mixed>
     */
    private function bug(string $id, string $createdAt): array
    {
        return [
            'id' => $id,
            'kinds' => ['bug'],
            'created_at' => $createdAt,
            'last_activity' => $createdAt,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fix(string $id, string $createdAt): array
    {
        return [
            'id' => $id,
            'kinds' => ['bugfix'],
            'created_at' => $createdAt,
            'last_activity' => $createdAt,
        ];
    }

    /**
     * @param  array{points: list<array{key: string, count: int, fixes: int, completion_rate: int|null}>}  $series
     */
    private function countFor(array $series, string $key): int
    {
        return $this->pointFor($series, $key)['count'];
    }

    /**
     * @param  array{points: list<array{key: string, count: int, fixes: int, completion_rate: int|null}>}  $series
     */
    private function fixesFor(array $series, string $key): int
    {
        return $this->pointFor($series, $key)['fixes'];
    }

    /**
     * @param  array{points: list<array{key: string, count: int, fixes: int, completion_rate: int|null}>}  $series
     */
    private function rateFor(array $series, string $key): ?int
    {
        return $this->pointFor($series, $key)['completion_rate'];
    }

    /**
     * @param  array{points: list<array{key: string, count: int, fixes: int, completion_rate: int|null}>}  $series
     * @return array{key: string, count: int, fixes: int, completion_rate: int|null}
     */
    private function pointFor(array $series, string $key): array
    {
        foreach ($series['points'] as $point) {
            if ($point['key'] === $key) {
                return $point;
            }
        }

        $this->fail('Missing bucket '.$key);
    }
}
