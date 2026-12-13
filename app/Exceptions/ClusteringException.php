<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

class ClusteringException extends RuntimeException implements ShouldntReport {}
