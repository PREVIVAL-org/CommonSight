<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Integration;

/** The other system of an integration failed (X-08); the message names the cause, never anything about the visitor. */
final class ActionFailure extends \RuntimeException {}
