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

        foreach (glob($this->directory.'/*/framework.yaml') ?: [] as $file) {
            $framework = Framework::fromDirectory(dirname($file));
            $frameworks[$framework->slug] = $framework;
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
