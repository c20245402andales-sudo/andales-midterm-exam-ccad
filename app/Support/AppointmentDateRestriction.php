<?php

namespace App\Support;

use Illuminate\Support\Carbon;

final class AppointmentDateRestriction
{
    public static function maximum(): Carbon
    {
        return now()->addYears(10)->startOfSecond();
    }

    public static function maximumDateTime(): string
    {
        return self::maximum()->format('Y-m-d H:i:s');
    }
}
