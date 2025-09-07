<?php

namespace App\Services\AI\Exceptions;

use Exception;

class AiProviderException extends Exception
{
    public function __construct(
        string $message = "",
        int $code = 0,
        ?\Throwable $previous = null,
        private ?string $provider = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getProvider(): ?string
    {
        return $this->provider;
    }
}