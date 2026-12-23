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

A framework with a `starter` says where a new app begins: the newest stable release of a GitHub repository, as `laravel new` makes it. `$rust->starter->name($files, 'shop')` writes the app's name into the starter's files.

Every definition is checked when it is read: a missing field or one of the wrong kind throws `InvalidFramework`, naming the framework and the field.

## Adding a framework

1. Make `frameworks/<slug>/framework.yaml`; the folder name must match `slug`.
2. Add `dockerfile.blade.php` when the framework deploys.
3. Run `composer test`.
