<?php

namespace Letopis\Laravel\Exceptions;

use RuntimeException;

class LetopisException extends RuntimeException
{
    public function __construct(
        string $message = '',
        public readonly string $errorCode = '',
        int $httpStatus = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus, $previous);
    }

    public function getHttpStatus(): int
    {
        return $this->getCode();
    }
}
