<?php

use LaraKube\Frameworks\Framework;
use LaraKube\Frameworks\Frameworks;
use LaraKube\Frameworks\InvalidFramework;
use Symfony\Component\Yaml\Yaml;

it('reads every framework in the package', function (): void {
    $frameworks = app(Frameworks::class)->all();

    expect($frameworks)->toHaveKey('laravel-rust')
        ->and($frameworks['laravel-rust'])->toBeInstanceOf(Framework::class);
});

it('reads what Laravel Rust needs', function (): void {
    $rust = app(Frameworks::class)->find('laravel-rust');

    expect($rust->label)->toBe('Laravel Rust')
        ->and($rust->has('runs_queue_workers'))->toBeTrue()
        ->and($rust->has('hidden'))->toBeFalse()
        ->and($rust->laravelCliFlag)->toBe('--rust')
        ->and($rust->console('about'))->toBe('./app about')
        ->and($rust->sourceConsole('about'))->toBe('cargo run --quiet -- about')
        ->and($rust->migrateCommand())->toBe('./app migrate --force')
        ->and($rust->devPorts)->toBe([['name' => 'App', 'port' => 8000], ['name' => 'Vite', 'port' => 5173]])
        ->and($rust->developmentCacheMounts)->toBe(['/usr/local/cargo/registry' => 'registry'])
        ->and($rust->databaseDrivers)->toBe(['postgres', 'mysql', 'sqlite']);
});

it('renders the Dockerfile from the package', function (): void {
    $rust = app(Frameworks::class)->find('laravel-rust');

    $dockerfile = view($rust->dockerfileView())->render();

    expect($dockerfile)->toContain('AS deploy')
        ->and($dockerfile)->toContain('CMD ["./app"]')
        ->and($dockerfile)->not->toContain('{{--');
});

it('finds a Laravel Rust project by its Laravel crate', function (): void {
    $rust = app(Frameworks::class)->find('laravel-rust');
    $project = sys_get_temp_dir().'/frameworks-'.bin2hex(random_bytes(4));
    mkdir($project);

    file_put_contents("{$project}/Cargo.toml", "[dependencies]\nserde = \"1\"\n");
    expect($rust->matches($project))->toBeFalse();

    file_put_contents("{$project}/Cargo.toml", "[dependencies]\nlaravel-rs = \"0.3\"\n");
    expect($rust->matches($project))->toBeTrue();

    unlink("{$project}/Cargo.toml");
    rmdir($project);
});

it('says which field of a definition is wrong', function (array $change, string $message): void {
    $data = Yaml::parseFile(__DIR__.'/../frameworks/laravel-rust/framework.yaml');

    expect(fn () => Framework::fromArray(array_replace_recursive($data, $change), '/x/laravel-rust'))
        ->toThrow(InvalidFramework::class, $message);
})->with([
    'unknown trait' => [['traits' => ['flies']], '[traits] must be one of'],
    'bad category' => [['category' => 'game'], '[category] must be one of'],
    'port as text' => [['deploy' => ['container_port' => '8000']], '[deploy.container_port] must be a whole number'],
    'broken pattern' => [['detect' => ['pattern' => '/(/']], '[detect.pattern] must be a valid regular expression'],
]);

it('refuses a definition in a folder of another name', function (): void {
    $data = Yaml::parseFile(__DIR__.'/../frameworks/laravel-rust/framework.yaml');

    expect(fn () => Framework::fromArray($data, '/x/rust'))->toThrow(InvalidFramework::class, 'folder named laravel-rust');
});

it('refuses an app name the Laravel CLI would refuse', function (string $name): void {
    expect(Framework::invalidAppName($name))->not->toBeNull();
})->with(['1shop', 'my shop', 'shop.app', '']);

it('finds a Laravel Go project by its Laravel module', function (): void {
    $go = app(Frameworks::class)->find('laravel-go');
    $project = sys_get_temp_dir().'/frameworks-'.bin2hex(random_bytes(4));
    mkdir($project);

    file_put_contents("{$project}/go.mod", "module app\n\nrequire github.com/google/uuid v1.6.0\n");
    expect($go->matches($project))->toBeFalse();

    file_put_contents("{$project}/go.mod", "module app\n\ngo 1.27\n\nrequire go.laravel.com v0.5.0\n");
    expect($go->matches($project))->toBeTrue();

    unlink("{$project}/go.mod");
    rmdir($project);
});

it('says how local development compiles the app once', function (string $slug, string $command, array $extensions): void {
    $framework = app(Frameworks::class)->find($slug);

    expect($framework->developmentBuildCommand)->toBe($command)
        ->and($framework->developmentBuildArtifact)->toStartWith('/dev-cache/')
        ->and($framework->developmentBuildWatch)->not->toBeEmpty()
        ->and($framework->developmentBuildExtensions)->toBe($extensions);
})->with([
    'Laravel Rust' => ['laravel-rust', 'cargo build', ['rs', 'sql', 'toml', 'lock']],
    'Laravel Go' => ['laravel-go', 'go build -o /dev-cache/out/app .', ['go', 'mod', 'sum']],
]);

it('reads what Laravel needs', function (): void {
    $laravel = app(Frameworks::class)->find('laravel');

    expect($laravel->label)->toBe('Laravel')
        ->and($laravel->has('laravel_cli'))->toBeTrue()
        ->and($laravel->has('runs_queue_workers'))->toBeFalse()
        ->and($laravel->laravelCliFlag)->toBe('--php')
        ->and($laravel->console('about'))->toBe('php artisan about')
        ->and($laravel->sourceConsole('about'))->toBeNull()
        ->and($laravel->migrateCommand())->toBeNull()
        ->and($laravel->developmentBuilder)->toBeNull()
        ->and($laravel->containerPort)->toBe(80)
        ->and($laravel->postEnvSetupCommand)->toBe('php artisan key:generate --no-interaction')
        ->and($laravel->databaseDrivers)->toBe(['postgres', 'mysql', 'mariadb', 'sqlite'])
        ->and($laravel->phpExtensions)->toBe([]);
});

it('builds a Statamic app as a Laravel app, with the extensions Statamic needs', function (): void {
    $statamic = app(Frameworks::class)->find('statamic');

    expect($statamic->dockerfileView())->toBe(app(Frameworks::class)->find('laravel')->dockerfileView())
        ->and($statamic->phpExtensions)->toBe(['gd', 'exif'])
        ->and($statamic->has('laravel_cli'))->toBeFalse()
        ->and($statamic->scaffoldCommand)->toBe('statamic:new');
});

it('compiles a Go app on the computer that builds it, for the processor of the server', function (): void {
    $dockerfile = view(app(Frameworks::class)->find('laravel-go')->dockerfileView())->render();

    expect($dockerfile)->toContain('FROM --platform=$BUILDPLATFORM docker.io/library/node:')
        ->toContain('FROM --platform=$BUILDPLATFORM docker.io/library/golang:')
        ->toContain('GOOS=$TARGETOS GOARCH=$TARGETARCH go build')
        ->toMatch('#^FROM ghcr\.io/luchavez-technologies/larakube-runtime/go:\S+ AS deploy$#m');
});

it('renders the PHP Dockerfile from what it is given', function (array $with, array $has, array $lacks): void {
    $dockerfile = view(app(Frameworks::class)->find('laravel')->dockerfileView(), [
        'phpVersion' => '8.4', 'serverVariation' => 'frankenphp', 'osSuffix' => '', 'phpExtensions' => [],
        'nodeInstall' => 'apt-get update && apt-get install -y nodejs npm', 'ssr' => false, 'sqlite' => false, 'bedrock' => false,
        ...$with,
    ])->render();

    expect($dockerfile)->toContain('FROM docker.io/serversideup/php:8.4-frankenphp'.($with['osSuffix'] ?? '').' AS base')
        ->and($dockerfile)->toContain('apt-get update && apt-get install')
        ->and($dockerfile)->not->toContain('{{--');

    foreach ($has as $text) {
        expect($dockerfile)->toContain($text);
    }

    foreach ($lacks as $text) {
        expect($dockerfile)->not->toContain($text);
    }
})->with([
    'a plain app' => [[], ['FROM base AS assets', 'npm run build', 'COPY --chown=www-data:www-data package.json package-lock.json ./', 'RUN npm ci'], ['install-php-extensions', 'volume_data/sqlite', 'web/app/uploads']],
    'extensions and an Alpine image' => [['phpExtensions' => ['gd', 'exif'], 'osSuffix' => '-alpine'], ['RUN install-php-extensions gd exif'], []],
    'a SQLite file' => [['sqlite' => true], ['mkdir -p .infrastructure/volume_data/sqlite'], []],
    'WordPress' => [['bedrock' => true], ['web/app/uploads'], ['FROM base AS assets', 'Sub-paths will be handled']],
]);

it('tells a Laravel project from a Statamic one, and from a folder that only has composer.json', function (): void {
    $frameworks = app(Frameworks::class);
    $project = sys_get_temp_dir().'/frameworks-'.bin2hex(random_bytes(4));
    mkdir($project);

    file_put_contents("{$project}/composer.json", '{"require": {"laravel/framework": "^12.0"}}');
    expect($frameworks->find('laravel')->matches($project))->toBeFalse();

    touch("{$project}/artisan");
    expect($frameworks->find('laravel')->matches($project))->toBeTrue()
        ->and($frameworks->find('statamic')->matches($project))->toBeFalse();

    file_put_contents("{$project}/composer.json", '{"require": {"laravel\/framework": "^12.0", "statamic\/cms": "^5.0"}}');
    expect($frameworks->find('laravel')->matches($project))->toBeFalse()
        ->and($frameworks->find('statamic')->matches($project))->toBeTrue();

    unlink("{$project}/composer.json");
    unlink("{$project}/artisan");
    rmdir($project);
});

it('refuses a Dockerfile borrowed from a framework that has none', function (): void {
    $definition = Yaml::parseFile(app(Frameworks::class)->directory().'/statamic/framework.yaml');
    $definition['deploy']['dockerfile'] = 'nowhere';

    expect(fn () => Framework::fromArray($definition, app(Frameworks::class)->directory().'/statamic'))
        ->toThrow(InvalidFramework::class, 'deploy.dockerfile');
});

test('a framework names the builder image its new apps are made in', function (string $slug, string $image): void {
    expect(app(Frameworks::class)->find($slug)?->builderImage())->toBe($image);
})->with([
    ['laravel', 'ghcr.io/luchavez-technologies/larakube-builder/php:8.5'],
    ['statamic', 'ghcr.io/luchavez-technologies/larakube-builder/php:8.5'],
    ['laravel-go', 'ghcr.io/luchavez-technologies/larakube-builder/go:1.27'],
    ['laravel-rust', 'ghcr.io/luchavez-technologies/larakube-builder/rust:1.100'],
]);

it('names no starter repo, since a new app is made by its official installer', function (): void {
    foreach (app(Frameworks::class)->all() as $framework) {
        expect(property_exists($framework, 'starter'))->toBeFalse();

        // A framework kept out of pickers is made on a developer's machine only, so it names no builder.
        if (! $framework->has('hidden')) {
            expect($framework->builder)->not->toBeNull();
        }
    }
});

it('lists the starter kits a framework\'s installer offers', function (): void {
    expect(app(Frameworks::class)->find('laravel')->kits)->toBe(['react' => 'React', 'vue' => 'Vue', 'svelte' => 'Svelte', 'livewire' => 'Livewire'])
        ->and(app(Frameworks::class)->find('laravel-go')->kits)->toBe([])
        ->and(app(Frameworks::class)->find('statamic')->kits)->toBe([]);
});

it('lists what a new app can start with besides the installer\'s choices', function (): void {
    expect(array_keys(app(Frameworks::class)->find('laravel')->features))->toBe(['horizon', 'reverb', 'scout'])
        ->and(app(Frameworks::class)->find('laravel-go')->features)->toBe([])
        ->and(app(Frameworks::class)->find('statamic')->features)->toBe([]);
});

it('defines WordPress as a hidden PHP framework built from Laravel\'s Dockerfile', function (): void {
    $wordpress = app(Frameworks::class)->find('wordpress');

    expect($wordpress->label)->toBe('WordPress (Bedrock)')
        ->and($wordpress->has('hidden'))->toBeTrue()
        ->and($wordpress->has('joins_commons'))->toBeTrue()
        ->and($wordpress->has('deployable'))->toBeTrue()
        ->and($wordpress->has('laravel_app'))->toBeFalse()
        ->and($wordpress->builder)->toBeNull()
        ->and($wordpress->scaffoldCommand)->toBe('wordpress:new')
        ->and($wordpress->dockerfileView())->toBe(app(Frameworks::class)->find('laravel')->dockerfileView())
        ->and($wordpress->databaseDrivers)->toBe(['mysql', 'mariadb'])
        ->and($wordpress->cacheDrivers)->toBe(['redis', 'memcached'])
        ->and($wordpress->healthProbePath)->toBe('/wp/wp-includes/version.php')
        ->and($wordpress->proxyCommand)->toBe('wp')
        ->and($wordpress->devCommand)->toBe('php -S 0.0.0.0:8000 -t web')
        ->and($wordpress->workspaceRuntime)->toBe('php')
        ->and($wordpress->publicEnvPrefixes)->toBe([])
        ->and($wordpress->migrateCommand())->toBeNull();
});

it('finds WordPress by Bedrock in composer.json, or by wp-config.php alone', function (): void {
    $project = sys_get_temp_dir().'/frameworks-wordpress-'.bin2hex(random_bytes(4));
    mkdir($project);
    $frameworks = app(Frameworks::class);

    file_put_contents("{$project}/composer.json", '{"require": {"laravel\/framework": "^12.0"}}');
    expect($frameworks->find('wordpress')->matches($project))->toBeFalse();

    file_put_contents("{$project}/composer.json", '{"require": {"roots\/bedrock": "^1.0"}}');
    expect($frameworks->find('wordpress')->matches($project))->toBeTrue()
        ->and($frameworks->find('laravel')->matches($project))->toBeFalse();

    unlink("{$project}/composer.json");
    expect($frameworks->find('wordpress')->matches($project))->toBeFalse();

    touch("{$project}/wp-config.php");
    expect($frameworks->find('wordpress')->matches($project))->toBeTrue();

    unlink("{$project}/wp-config.php");
    rmdir($project);
});
