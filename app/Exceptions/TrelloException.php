<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

class TrelloException extends RuntimeException implements ShouldntReport
{
    //
}
