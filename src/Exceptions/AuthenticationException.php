<?php

namespace Letopis\Laravel\Exceptions;

class AuthenticationException extends LetopisException
{
    public function __construct(string $message = 'Unauthenticated — check your API key.')
    {
        parent::__construct($message, 'unauthenticated', 401);
    }
}
