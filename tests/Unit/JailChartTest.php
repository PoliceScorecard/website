<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JailChartTest extends TestCase
{
    #[DataProvider('zeroPopulations')]
    public function testZeroJailPopulationRendersWithoutDividingByZero($population): void
    {
        $this->view('components.partial.jail.chart-transferred-to-ice', [
            'scorecard' => ['jail' => [
                'unconvicted_jail_population' => 0,
                'total_jail_population' => $population,
            ]],
        ])->assertSee('People in Jail Without Being Convicted')
            ->assertSee('progress-bar no-data', false);
    }

    public static function zeroPopulations(): array
    {
        return [
            'integer' => [0],
            'float' => [0.0],
            'string' => ['0'],
            'decimal string' => ['0.0'],
        ];
    }

    public function testPositiveJailPopulationRendersTheCalculatedPercentage(): void
    {
        $this->view('components.partial.jail.chart-transferred-to-ice', [
            'scorecard' => ['jail' => [
                'unconvicted_jail_population' => 25,
                'total_jail_population' => 100,
            ]],
        ])->assertSee('25 % of People in Jail')
            ->assertSee('data-percent="25%"', false)
            ->assertDontSee('progress-bar no-data', false);
    }
}
