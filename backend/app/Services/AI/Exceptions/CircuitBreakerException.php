<?php

namespace App\Services\AI\Exceptions;

use Exception;

class CircuitBreakerException extends Exception
{
    protected $message = 'Circuit breaker is open';
}