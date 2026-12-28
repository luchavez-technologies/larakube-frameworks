# LaraKube frameworks

The frameworks LaraKube can create, run and deploy. Each folder in `frameworks/` describes one: its `framework.yaml` says what the framework needs (scaffold command, dev image and ports, health path, container port, supported drivers, how to recognise a project), and its `dockerfile.blade.php` builds the production image. The LaraKube CLI and LaraKube Cloud both read these files, so they always agree on what a framework is (LaraKube CLI ADR 0061).

## Installation

```bash
composer require larakube/frameworks
```

## Usage

```php
use LaraKube\Frameworks\Frameworks;

$rust = app(Frameworks::class)->find('laravel-rust');

$rust->label;              // "Laravel Rust"
$rust->has('runs_scheduler');
$rust->migrateCommand();   // "./app migrate --force"
view($rust->dockerfileView())->render();
```

A framework's `scaffold.builder` names the image that holds its official installer (`laravel new`, `statamic new`). `$rust->builderImage()` is that image's full name; the LaraKube CLI starts it on a developer's computer, and LaraKube Cloud runs its new-project job in it. `Framework::invalidAppName('1shop')` says why a name can't name a new app. `$laravel->kits` lists the starter kits its installer offers, as flag name => label. `scaffold.features` lists what a new app can start with on top of the installer's own choices (name => label); the LaraKube CLI installs each one after the app is made.

Every definition is checked when it is read: a missing field or one of the wrong kind throws `InvalidFramework`, naming the framework and the field.

A framework built the same way as another names it in `deploy.dockerfile` and has no template of its own: Statamic and WordPress are built from Laravel's. `php_extensions` lists what a PHP framework needs installed. `detect.unless` is a pattern that rules a project out, so a Statamic app, which also requires Laravel, is not taken for a plain Laravel one.

The PHP Dockerfile takes plain values (PHP version, server, extensions and so on, listed at its top), so it knows nothing about whoever renders it.

A project folder is a framework's when one group of its `detect.markers` exists and, if it names a `detect.manifest`, that file matches `detect.pattern`. A group under `detect.alone` is enough by itself: WordPress is found by Bedrock in `composer.json`, or by `wp-config.php` alone.

A framework with the `hidden` trait is kept out of pickers and names no builder.

## Adding a framework

1. Make `frameworks/<slug>/framework.yaml`; the folder name must match `slug`.
2. Add `dockerfile.blade.php` when the framework deploys.
3. Run `composer test`.
