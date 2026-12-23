<?php

namespace LaraKube\Frameworks;

/**
 * Reads typed fields from a parsed framework.yaml by dotted path, naming the framework and field in
 * every error so a broken definition fails where it is read.
 *
 * @internal
 */
final readonly class Fields
{
    /** @param  array<mixed>  $data */
    public function __construct(private array $data) {}

    public function string(string $path): string
    {
        $value = $this->get($path);

        if (! is_string($value) || $value === '') {
            throw InvalidFramework::field($this->slug(), $path, 'text');
        }

        return $value;
    }

    public function nullableString(string $path): ?string
    {
        $value = $this->get($path);

        return $value === null ? null : $this->string($path);
    }

    /** @param  list<string>  $allowed */
    public function oneOf(string $path, array $allowed): string
    {
        $value = $this->string($path);

        if (! in_array($value, $allowed, true)) {
            throw InvalidFramework::field($this->slug(), $path, 'one of '.implode(', ', $allowed));
        }

        return $value;
    }

    public function bool(string $path): bool
    {
        $value = $this->get($path) ?? false;

        if (! is_bool($value)) {
            throw InvalidFramework::field($this->slug(), $path, 'true or false');
        }

        return $value;
    }

    public function int(string $path): int
    {
        $value = $this->get($path);

        if (! is_int($value) || $value < 1) {
            throw InvalidFramework::field($this->slug(), $path, 'a whole number above 0');
        }

        return $value;
    }

    /** @return list<string> */
    public function strings(string $path): array
    {
        $value = $this->get($path) ?? [];

        if (! is_array($value) || ! array_is_list($value) || array_filter($value, fn (mixed $item): bool => ! is_string($item) || $item === '') !== []) {
            throw InvalidFramework::field($this->slug(), $path, 'a list of text');
        }

        return $value;
    }

    /** @return array<string, string> */
    public function stringMap(string $path): array
    {
        $value = $this->get($path) ?? [];

        if (! is_array($value) || array_filter($value, fn (mixed $item, int|string $key): bool => ! is_string($key) || ! is_string($item), ARRAY_FILTER_USE_BOTH) !== []) {
            throw InvalidFramework::field($this->slug(), $path, 'a mapping of text to text');
        }

        /** @var array<string, string> $value */
        return $value;
    }

    /** @return list<list<string>> */
    public function groups(string $path): array
    {
        $value = $this->get($path) ?? [];

        if (! is_array($value) || ! array_is_list($value)) {
            throw InvalidFramework::field($this->slug(), $path, 'a list of file lists');
        }

        foreach ($value as $group) {
            if (! is_array($group) || ! array_is_list($group) || $group === [] || array_filter($group, fn (mixed $file): bool => ! is_string($file) || $file === '') !== []) {
                throw InvalidFramework::field($this->slug(), $path, 'a list of file lists');
            }
        }

        /** @var list<list<string>> $value */
        return $value;
    }

    /** @return list<array{name: string, port: int}> */
    public function ports(string $path): array
    {
        $value = $this->get($path) ?? [];

        if (! is_array($value) || ! array_is_list($value)) {
            throw InvalidFramework::field($this->slug(), $path, 'a list of {name, port}');
        }

        $ports = [];

        foreach ($value as $port) {
            if (! is_array($port) || ! is_string($port['name'] ?? null) || ! is_int($port['port'] ?? null)) {
                throw InvalidFramework::field($this->slug(), $path, 'a list of {name, port}');
            }

            $ports[] = ['name' => $port['name'], 'port' => $port['port']];
        }

        return $ports;
    }

    private function get(string $path): mixed
    {
        $value = $this->data;

        foreach (explode('.', $path) as $key) {
            if (! is_array($value) || ! array_key_exists($key, $value)) {
                return null;
            }

            $value = $value[$key];
        }

        return $value;
    }

    private function slug(): string
    {
        return is_string($this->data['slug'] ?? null) ? $this->data['slug'] : '?';
    }
}
