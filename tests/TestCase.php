<?php

namespace Tests;

use App\Http\Middleware\EnsureSetupComplete;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Whether the setup-wizard guard runs for this test class.
     *
     * The guard redirects every request to /setup until the farm has been set up,
     * so it is disabled by default and only enabled by tests that exercise it.
     */
    protected bool $enforcesSetupGuard = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->enforcesSetupGuard) {
            $this->withoutMiddleware(EnsureSetupComplete::class);
        }
    }
}
