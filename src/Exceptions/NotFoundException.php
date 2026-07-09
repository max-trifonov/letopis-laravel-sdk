<?php

namespace Letopis\Laravel\Exceptions;

class NotFoundException extends LetopisException
{
    public function __construct(string $message = 'Resource not found.')
    {
        parent::__construct($message, 'not_found', 404);
    }
}
