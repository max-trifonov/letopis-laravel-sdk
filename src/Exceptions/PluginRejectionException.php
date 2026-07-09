<?php

namespace Letopis\Laravel\Exceptions;

class PluginRejectionException extends LetopisException
{
    public function __construct(string $message = 'Event rejected by a fail-closed plugin (e.g. hash-chain).')
    {
        parent::__construct($message, 'plugin_rejected', 422);
    }
}
