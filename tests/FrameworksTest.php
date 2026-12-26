<?php

use LaraKube\Frameworks\Framework;
use LaraKube\Frameworks\Frameworks;
use LaraKube\Frameworks\InvalidFramework;
use LaraKube\Frameworks\Starter;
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

it('says where a new Laravel Rust app starts from and names it', function (): void {
    $starter = app(Frameworks::class)->find('laravel-rust')->starter;

    expect($starter->repository)->toBe('laravel/rust');

    $files = $starter->name([
        'Cargo.toml' => "[package]\nname = \"laravel-rust-skeleton\"\nversion = \"0.1.0\"\n\n[dependencies]\nname = \"other\"\n",
        'src/main.rs' => 'fn main() {}',
    ], 'shop');

    expect($files['Cargo.toml'])->toBe("[package]\nname = \"shop\"\nversion = \"0.1.0\"\n\n[dependencies]\nname = \"other\"\n")
        ->and($files['src/main.rs'])->toBe('fn main() {}');
});

it('refuses an app name the Laravel CLI would refuse', function (string $name): void {
    expect(Starter::invalidName($name))->not->toBeNull();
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

it('starts a new Laravel Go app as its release is, since its imports use the module path', function (): void {
    $starter = app(Frameworks::class)->find('laravel-go')->starter;
    $files = ['go.mod' => "module app\n", 'main.go' => "import \"app/bootstrap\"\n"];

    expect($starter->repository)->toBe('laravel/go')
        ->and($starter->nameIn)->toBeNull()
        ->and($starter->name($files, 'shop'))->toBe($files);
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
