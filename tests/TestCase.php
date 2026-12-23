<?php

namespace LaraKube\Frameworks\Tests;

use LaraKube\Frameworks\FrameworksServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [
            FrameworksServiceProvider::class,
        ];
    }
}
