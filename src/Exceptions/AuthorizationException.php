<?php

namespace Letopis\Laravel\Exceptions;

class AuthorizationException extends LetopisException
{
    public function __construct(string $message = 'Forbidden — insufficient scope or collection access.', string $code = 'forbidden')
    {
        parent::__construct($message, $code, 403);
    }
}
