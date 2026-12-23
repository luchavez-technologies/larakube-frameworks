<?php

namespace LaraKube\Frameworks;

/**
 * Where a new app of a framework starts from: the newest stable release of a GitHub repository, unpacked
 * without its top folder, then named, as the Laravel CLI's `laravel new` does it.
 */
final readonly class Starter
{
    /** Where the app's name is written. */
    public const array NAME_IN = ['cargo'];

    public function __construct(
        public string $repository,
        public ?string $nameIn,
    ) {}

    /** Why `name` can't name a new app, or null when it can. The Laravel CLI's own rule. */
    public static function invalidName(string $name): ?string
    {
        return preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $name) === 1
            ? null
            : 'An app name starts with a letter and has only letters, digits, hyphens or underscores.';
    }

    /**
     * The starter's files with the app's name written in.
     *
     * @param  array<string, string>  $files  path => contents
     * @return array<string, string>
     */
    public function name(array $files, string $name): array
    {
        if (($problem = self::invalidName($name)) !== null) {
            throw new InvalidFramework($problem);
        }

        if ($this->nameIn === 'cargo') {
            if (! isset($files['Cargo.toml'])) {
                throw new InvalidFramework("The {$this->repository} starter has no Cargo.toml.");
            }

            $files['Cargo.toml'] = self::cargoPackageName($files['Cargo.toml'], $name);
        }

        return $files;
    }

    /** Sets `name` in Cargo.toml's [package] table, keeping every other line as it was. */
    private static function cargoPackageName(string $manifest, string $name): string
    {
        $lines = preg_split('/(?<=\n)/', $manifest) ?: [];
        $inPackage = false;

        foreach ($lines as $index => $line) {
            if (preg_match('/^\s*\[([^\]]+)\]\s*$/', $line, $table) === 1) {
                $inPackage = trim($table[1]) === 'package';

                continue;
            }

            if ($inPackage && preg_match('/^(\s*name\s*=\s*)"[^"]*"(.*)$/s', $line, $match) === 1) {
                $lines[$index] = $match[1].'"'.$name.'"'.$match[2];

                return implode('', $lines);
            }
        }

        throw new InvalidFramework('The starter\'s Cargo.toml has no [package] name.');
    }
}
