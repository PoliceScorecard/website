<?php

namespace Tests;

use App\Http\Middleware\CheckForMaintenanceMode;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep HTTP tests independent of the running site's maintenance state.
        $this->withoutMiddleware(CheckForMaintenanceMode::class);
    }
}
