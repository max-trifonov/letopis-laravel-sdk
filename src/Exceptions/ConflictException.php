<?php

namespace Letopis\Laravel\Exceptions;

class ConflictException extends LetopisException
{
    public function __construct(string $message, string $code = 'conflict')
    {
        parent::__construct($message, $code, 409);
    }
}
