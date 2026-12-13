<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

class StockOperationException extends RuntimeException implements ShouldntReport {}
