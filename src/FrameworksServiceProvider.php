<?php

namespace LaraKube\Frameworks;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FrameworksServiceProvider extends PackageServiceProvider
{
    /** The view namespace each framework's Dockerfile template renders under. */
    public const string VIEWS = 'larakube-frameworks';

    public function configurePackage(Package $package): void
    {
        $package->name('frameworks');
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(Frameworks::class);
    }

    public function packageBooted(): void
    {
        $this->loadViewsFrom($this->app->make(Frameworks::class)->directory(), self::VIEWS);
    }
}
