<?php

declare(strict_types=1);

namespace CommonSight\Tests\Support;

use CommonSight\Sdk\Auth\AuthProvider;
use CommonSight\Sdk\Auth\AuthRequest;
use CommonSight\Sdk\Auth\Community;

/** An auth provider for the tests: admits a request that carries the cookie `member`, whatever its value. */
final class TestAuthProvider implements AuthProvider
{
    public function admits(AuthRequest $request): bool
    {
        return isset($request->cookies['member']);
    }

    public function community(AuthRequest $request): Community
    {
        return new Community('Test');
    }
}
