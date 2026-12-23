<?php

use LaraKube\Frameworks\Frameworks;
use LaraKube\Frameworks\InvalidFramework;
use Symfony\Component\Process\Process;

it('reads the frameworks from inside a phar, as the LaraKube CLI ships', function (): void {
    $root = dirname(__DIR__);
    $work = sys_get_temp_dir().'/frameworks-phar-'.bin2hex(random_bytes(4));
    mkdir($work);

    $script = <<<'PHP'
        <?php
        [$root, $phar] = array_slice($argv, 1);
        $archive = new Phar($phar);
        foreach (['src', 'frameworks'] as $folder) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$folder}", FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                $archive->addFile($file->getPathname(), substr($file->getPathname(), strlen($root) + 1));
            }
        }
        $archive->setStub('<?php __HALT_COMPILER();');
        require $root.'/vendor/autoload.php';
        $frameworks = new LaraKube\Frameworks\Frameworks("phar://{$phar}/frameworks");
        echo implode(',', array_keys($frameworks->all()));
        PHP;
    file_put_contents("{$work}/build.php", $script);

    $process = new Process([PHP_BINARY, '-d', 'phar.readonly=0', "{$work}/build.php", $root, "{$work}/frameworks.phar"]);
    $process->run();

    expect($process->getErrorOutput())->toBe('')
        ->and($process->getOutput())->toContain('laravel-rust');

    array_map(unlink(...), glob("{$work}/*") ?: []);
    rmdir($work);
});

it('says so when it finds no framework definitions', function (): void {
    $empty = sys_get_temp_dir().'/frameworks-empty-'.bin2hex(random_bytes(4));
    mkdir($empty);

    expect(fn () => (new Frameworks($empty))->all())
        ->toThrow(InvalidFramework::class, 'No framework definitions found');

    rmdir($empty);
});
