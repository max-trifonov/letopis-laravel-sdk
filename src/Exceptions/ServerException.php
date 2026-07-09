<?php

namespace Letopis\Laravel\Exceptions;

class ServerException extends LetopisException
{
    public function __construct(string $message = 'Server unavailable or internal error.', int $status = 503)
    {
        parent::__construct($message, 'server_error', $status);
    }
}
