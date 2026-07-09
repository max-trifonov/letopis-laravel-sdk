<?php

namespace Letopis\Laravel\Exceptions;

class RateLimitException extends LetopisException
{
    public function __construct(string $message = 'Rate limit or backpressure exceeded.', public readonly int $retryAfter = 0)
    {
        parent::__construct($message, 'rate_limited', 429);
    }
}
