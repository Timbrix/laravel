<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Tests;

use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Timbrix\Laravel\Facades\Timbrix;
use Timbrix\Laravel\TimbrixServiceProvider;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param Application $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [TimbrixServiceProvider::class];
    }

    /**
     * @param Application $app
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return ['Timbrix' => Timbrix::class];
    }
}
