<?php

namespace LaraKube\Frameworks;

use Symfony\Component\Yaml\Yaml;

/**
 * One framework LaraKube can create, run and deploy, read from its folder's framework.yaml.
 * The LaraKube CLI and LaraKube Cloud read the same definition, so neither asks the other what a
 * framework needs.
 */
final readonly class Framework
{
    /** Every trait a definition may list. */
    public const array TRAITS = [
        'joins_commons',
        'laravel_app',
        'laravel_cli',
        'uses_database_url',
        'runs_queue_workers',
        'runs_scheduler',
        'deployable',
        'uses_npm',
        'hidden',
    ];

    /**
     * @param  list<string>  $traits
     * @param  list<string>  $rebuildScripts
     * @param  array<string, string>  $developmentEnvironment
     * @param  array<string, string>  $developmentCacheMounts
     * @param  list<string>  $developmentBuildWatch
     * @param  list<string>  $developmentBuildExtensions
     * @param  list<string>  $developmentBuildExclude
     * @param  list<array{name: string, port: int}>  $devPorts
     * @param  list<string>  $publicEnvPrefixes
     * @param  list<string>  $databaseDrivers
     * @param  list<string>  $cacheDrivers
     * @param  list<list<string>>  $markerFiles
     * @param  list<string>  $repoFiles
     * @param  list<string>  $phpExtensions
     * @param  list<list<string>>  $aloneMarkerFiles
     */
    public function __construct(
        public string $slug,
        public string $label,
        public string $description,
        public string $category,
        public string $tech,
        public bool $beta,
        public array $traits,
        public string $scaffoldCommand,
        public ?string $laravelCliFlag,
        /** The builder image a new app is made in, as `<image>:<version>` of the larakube-builder repository. */
        public ?string $builder,
        /**
         * The starter kits the installer offers, as flag name => label. `react` is passed as `--react`.
         *
         * @var array<string, string>
         */
        public array $kits,
        /**
         * What a new app can start with besides the installer's own choices, as name => label. The
         * LaraKube CLI knows each name as one of its features and installs it once the app is made.
         *
         * @var array<string, string>
         */
        public array $features,
        public ?string $consoleCommand,
        public ?string $sourceConsoleCommand,
        public array $rebuildScripts,
        public string $rebuildScriptFlags,
        public ?string $developmentBuilder,
        public string $devCommand,
        public ?string $developmentSetupCommand,
        public array $developmentEnvironment,
        public array $developmentCacheMounts,
        public ?string $developmentBuildCommand,
        public ?string $developmentBuildArtifact,
        public array $developmentBuildWatch,
        public array $developmentBuildExtensions,
        public array $developmentBuildExclude,
        public array $devPorts,
        public string $workspaceRuntime,
        public int $containerPort,
        public string $healthProbePath,
        public ?string $migrate,
        public string $proxyCommand,
        public ?string $postEnvSetupCommand,
        public array $publicEnvPrefixes,
        public array $databaseDrivers,
        public array $cacheDrivers,
        public array $markerFiles,
        public ?string $detectManifest,
        public ?string $detectPattern,
        public array $repoFiles,
        public string $directory,
        public ?string $detectUnless = null,
        public array $phpExtensions = [],
        public ?string $dockerfileOf = null,
        public array $aloneMarkerFiles = [],
    ) {}

    /** Why `name` can't name a new app, or null when it can. The Laravel CLI's own rule. */
    public static function invalidAppName(string $name): ?string
    {
        return preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $name) === 1
            ? null
            : 'An app name starts with a letter and has only letters, digits, hyphens or underscores.';
    }

    /** Where the builder images are published. */
    public const BUILDER_REGISTRY = 'ghcr.io/luchavez-technologies/larakube-builder';

    /** The full name of the image a new app is made in, or null when the framework names none. */
    public function builderImage(): ?string
    {
        return $this->builder === null ? null : self::BUILDER_REGISTRY.'/'.$this->builder;
    }

    /** Reads a framework's folder: its framework.yaml, with the Dockerfile template beside it. */
    public static function fromDirectory(string $directory): self
    {
        $data = Yaml::parseFile($directory.'/framework.yaml');

        if (! is_array($data)) {
            throw new InvalidFramework("{$directory}/framework.yaml is not a YAML mapping.");
        }

        return self::fromArray($data, $directory);
    }

    /** @param  array<mixed>  $data */
    public static function fromArray(array $data, string $directory): self
    {
        $field = new Fields($data);
        $slug = $field->string('slug');

        if (basename($directory) !== $slug) {
            throw new InvalidFramework("Framework [{$slug}] must live in a folder named {$slug}.");
        }

        $traits = $field->strings('traits');

        foreach ($traits as $trait) {
            if (! in_array($trait, self::TRAITS, true)) {
                throw InvalidFramework::field($slug, 'traits', 'one of '.implode(', ', self::TRAITS).", not {$trait}");
            }
        }

        $kits = $field->stringMap('scaffold.kits');
        foreach (array_keys($kits) as $kit) {
            if (preg_match('/^[a-z][a-z0-9-]*$/', (string) $kit) !== 1) {
                throw InvalidFramework::field($slug, 'scaffold.kits', 'flag names such as react, each with a label');
            }
        }

        $features = $field->stringMap('scaffold.features');
        foreach (array_keys($features) as $feature) {
            if (preg_match('/^[a-z][a-z0-9-]*$/', (string) $feature) !== 1) {
                throw InvalidFramework::field($slug, 'scaffold.features', 'feature names such as horizon, each with a label');
            }
        }

        $builder = $field->nullableString('scaffold.builder');
        if ($builder !== null && preg_match('/^[a-z][a-z0-9-]*:[0-9]+(\.[0-9]+)*$/', $builder) !== 1) {
            throw InvalidFramework::field($slug, 'scaffold.builder', '<image>:<version>, such as php:8.5');
        }

        $pattern = $field->nullableString('detect.pattern');

        if ($pattern !== null && @preg_match($pattern, '') === false) {
            throw InvalidFramework::field($slug, 'detect.pattern', 'a valid regular expression');
        }

        $unless = $field->nullableString('detect.unless');

        if ($unless !== null && @preg_match($unless, '') === false) {
            throw InvalidFramework::field($slug, 'detect.unless', 'a valid regular expression');
        }

        $dockerfileOf = $field->nullableString('deploy.dockerfile');

        if ($dockerfileOf !== null && ! is_file(dirname($directory)."/{$dockerfileOf}/dockerfile.blade.php")) {
            throw InvalidFramework::field($slug, 'deploy.dockerfile', 'a framework that has a Dockerfile template');
        }

        return new self(
            slug: $slug,
            label: $field->string('label'),
            description: $field->string('description'),
            category: $field->oneOf('category', ['fullstack', 'cms', 'frontend', 'docs']),
            tech: $field->string('tech'),
            beta: $field->bool('beta'),
            traits: $traits,
            scaffoldCommand: $field->string('scaffold.command'),
            laravelCliFlag: $field->nullableString('scaffold.laravel_cli_flag'),
            builder: $builder,
            kits: $kits,
            features: $features,
            consoleCommand: $field->nullableString('console.built'),
            sourceConsoleCommand: $field->nullableString('console.source'),
            rebuildScripts: $field->strings('rebuild.scripts'),
            rebuildScriptFlags: $field->nullableString('rebuild.flags') ?? '',
            developmentBuilder: $field->nullableString('development.builder'),
            devCommand: $field->string('development.command'),
            developmentSetupCommand: $field->nullableString('development.setup'),
            developmentEnvironment: $field->stringMap('development.environment'),
            developmentCacheMounts: $field->stringMap('development.cache_mounts'),
            developmentBuildCommand: $field->nullableString('development.build.command'),
            developmentBuildArtifact: $field->nullableString('development.build.artifact'),
            developmentBuildWatch: $field->strings('development.build.watch'),
            developmentBuildExtensions: $field->strings('development.build.extensions'),
            developmentBuildExclude: $field->strings('development.build.exclude'),
            devPorts: $field->ports('development.ports'),
            workspaceRuntime: $field->string('workspace_runtime'),
            containerPort: $field->int('deploy.container_port'),
            healthProbePath: $field->string('deploy.health_path'),
            migrate: $field->nullableString('deploy.migrate'),
            proxyCommand: $field->string('deploy.proxy_command'),
            postEnvSetupCommand: $field->nullableString('deploy.post_env_setup'),
            publicEnvPrefixes: $field->strings('public_env_prefixes'),
            databaseDrivers: $field->strings('drivers.database'),
            cacheDrivers: $field->strings('drivers.cache'),
            markerFiles: $field->groups('detect.markers'),
            detectManifest: $field->nullableString('detect.manifest'),
            detectPattern: $pattern,
            repoFiles: $field->strings('detect.repo_files'),
            directory: $directory,
            detectUnless: $unless,
            phpExtensions: $field->strings('php_extensions'),
            dockerfileOf: $dockerfileOf,
            aloneMarkerFiles: $field->groups('detect.alone'),
        );
    }

    public function has(string $trait): bool
    {
        return in_array($trait, $this->traits, true);
    }

    /** A console command as the built app runs it, or null when the framework has no console. */
    public function console(string $command): ?string
    {
        return $this->consoleCommand === null ? null : "{$this->consoleCommand} {$command}";
    }

    /** The same command run from source, compiling first when the code changed. */
    public function sourceConsole(string $command): ?string
    {
        return $this->sourceConsoleCommand === null ? null : "{$this->sourceConsoleCommand} {$command}";
    }

    /** The command a migration init container runs before the server starts, or null. */
    public function migrateCommand(): ?string
    {
        return $this->migrate === null ? null : $this->console($this->migrate);
    }

    /**
     * The Blade view that renders this framework's production Dockerfile, or null when it has none.
     * A framework built the same way as another names that one in `deploy.dockerfile` and has no
     * template of its own.
     */
    public function dockerfileView(): ?string
    {
        if ($this->dockerfileOf !== null) {
            return FrameworksServiceProvider::VIEWS.'::'.$this->dockerfileOf.'.dockerfile';
        }

        return is_file($this->directory.'/dockerfile.blade.php')
            ? FrameworksServiceProvider::VIEWS.'::'.$this->slug.'.dockerfile'
            : null;
    }

    /**
     * Whether a project folder holds this framework: its marker files, and what its manifest requires.
     * A group under `detect.alone` is enough by itself.
     */
    public function matches(string $projectPath): bool
    {
        if ($this->hasGroup($this->aloneMarkerFiles, $projectPath)) {
            return true;
        }

        if ($this->detectManifest !== null) {
            $manifest = "{$projectPath}/{$this->detectManifest}";

            if (! is_file($manifest) || ! $this->hasMarkers($projectPath)) {
                return false;
            }

            $contents = (string) file_get_contents($manifest);

            return ($this->detectPattern === null || preg_match($this->detectPattern, $contents) === 1)
                && ($this->detectUnless === null || preg_match($this->detectUnless, $contents) !== 1);
        }

        return $this->hasMarkers($projectPath);
    }

    /** Whether every file of one marker group is in the folder. */
    private function hasMarkers(string $projectPath): bool
    {
        return $this->hasGroup($this->markerFiles, $projectPath);
    }

    /** @param  list<list<string>>  $groups */
    private function hasGroup(array $groups, string $projectPath): bool
    {
        foreach ($groups as $group) {
            if ($group !== [] && array_filter($group, fn (string $file): bool => ! file_exists("{$projectPath}/{$file}")) === []) {
                return true;
            }
        }

        return false;
    }
}
