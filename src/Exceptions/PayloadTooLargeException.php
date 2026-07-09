<?php

namespace Letopis\Laravel\Exceptions;

class PayloadTooLargeException extends LetopisException
{
    public function __construct(string $message = 'Payload exceeds maximum allowed size.')
    {
        parent::__construct($message, 'too_large', 413);
    }
}
