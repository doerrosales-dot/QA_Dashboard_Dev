<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class CardCreatedAt
{
    /**
     * @param  array<string, mixed>  $card
     */
    public static function resolve(array $card): ?Carbon
    {
        $explicit = $card['created_at'] ?? null;

        if (is_string($explicit) && $explicit !== '') {
            return Carbon::parse($explicit)->timezone('Asia/Shanghai');
        }

        $fromId = self::fromTrelloId(is_string($card['id'] ?? null) ? $card['id'] : null);

        if ($fromId !== null) {
            return $fromId;
        }

        $activity = $card['last_activity'] ?? null;

        if (is_string($activity) && $activity !== '') {
            return Carbon::parse($activity)->timezone('Asia/Shanghai');
        }

        return null;
    }

    public static function fromTrelloId(?string $id): ?Carbon
    {
        if ($id === null || preg_match('/^[0-9a-f]{8}/i', $id) !== 1) {
            return null;
        }

        $timestamp = hexdec(substr($id, 0, 8));
        $earliest = Carbon::create(2011, 1, 1, 0, 0, 0, 'UTC')->getTimestamp();
        $latest = now('UTC')->addDay()->getTimestamp();

        if ($timestamp < $earliest || $timestamp > $latest) {
            return null;
        }

        return Carbon::createFromTimestampUTC($timestamp)->timezone('Asia/Shanghai');
    }
}
