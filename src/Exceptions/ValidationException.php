<?php

namespace Letopis\Laravel\Exceptions;

class ValidationException extends LetopisException
{
    public function __construct(string $message, string $code = 'validation_failed', public readonly array $details = [])
    {
        parent::__construct($message, $code, 400);
    }
}
