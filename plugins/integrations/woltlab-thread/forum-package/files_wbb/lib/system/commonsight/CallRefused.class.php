<?php

namespace wbb\system\commonsight;

/** A call the package does not carry out, with the HTTP status of its answer; the message names no user. */
final class CallRefused extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }
}
