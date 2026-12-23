<?php

namespace LaraKube\Frameworks;

/** Every framework this package defines, read once from its frameworks/ folder. */
final class Frameworks
{
    /** @var array<string, Framework>|null */
    private ?array $frameworks = null;

    public function __construct(private readonly string $directory = __DIR__.'/../frameworks') {}

    /** @return array<string, Framework> keyed by slug */
    public function all(): array
    {
        if ($this->frameworks !== null) {
            return $this->frameworks;
        }

        $frameworks = [];

        // scandir, not glob: glob finds nothing inside a phar, and the LaraKube CLI ships as one.
        foreach (scandir($this->directory) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..' && is_file("{$this->directory}/{$entry}/framework.yaml")) {
                $framework = Framework::fromDirectory("{$this->directory}/{$entry}");
                $frameworks[$framework->slug] = $framework;
            }
        }

        if ($frameworks === []) {
            throw new InvalidFramework("No framework definitions found in {$this->directory}.");
        }

        ksort($frameworks);

        return $this->frameworks = $frameworks;
    }

    public function find(string $slug): ?Framework
    {
        return $this->all()[$slug] ?? null;
    }

    public function directory(): string
    {
        return $this->directory;
    }
}
