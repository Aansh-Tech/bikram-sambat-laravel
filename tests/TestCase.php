<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests;

use Aansh\BikramSambat\BikramSambatServiceProvider;
use Aansh\BikramSambat\Facades\BikramSambat as BikramSambatFacade;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [BikramSambatServiceProvider::class];
    }

    /**
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return [
            'BikramSambat' => BikramSambatFacade::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.timezone', 'UTC');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }
}
