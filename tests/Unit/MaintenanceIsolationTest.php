<?php

namespace Tests\Unit;

use App\Http\Middleware\CheckForMaintenanceMode;
use Illuminate\Contracts\Foundation\MaintenanceMode;
use Tests\TestCase;

class MaintenanceIsolationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Simulate maintenance without changing the running site's state.
        $this->mock(MaintenanceMode::class, function ($mock) {
            $mock->shouldReceive('active')->andReturn(true);
            $mock->shouldReceive('data')->andReturn(['status' => 503]);
        });

        $this->app['router']->get('/__test/maintenance/isolation/probe', fn () => response('OK'));
    }

    public function testRequestsAreIsolatedFromMaintenanceMode(): void
    {
        $this->get('/__test/maintenance/isolation/probe')->assertOk()->assertSeeText('OK');
        $this->assertTrue($this->app->maintenanceMode()->active());
    }

    public function testMaintenanceMiddlewareCanBeEnabledExplicitly(): void
    {
        $this->withMiddleware(CheckForMaintenanceMode::class);

        $this->getJson('/__test/maintenance/isolation/probe')->assertServiceUnavailable();
        $this->assertTrue($this->app->maintenanceMode()->active());
    }
}
