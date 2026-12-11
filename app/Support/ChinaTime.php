<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class ChinaTime
{
    public static function format(CarbonInterface|string|null $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)
            ->timezone('Asia/Shanghai')
            ->format('M j, Y, g:i A').' China time';
    }
}
