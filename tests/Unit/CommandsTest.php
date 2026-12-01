<?php

declare(strict_types=1);

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tinywan\StaticPHP\Commands\DoctorCommand;
use Tinywan\StaticPHP\Commands\InitCiCommand;
use Tinywan\StaticPHP\Commands\InitCommand;

function createStaticPhpTempDir(): string
{
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'webman-staticphp-test-' . uniqid('', true);
    mkdir($dir, 0777, true);
    return $dir;
}

function removeStaticPhpTempDir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = scandir($dir) ?: [];
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            removeStaticPhpTempDir($path);
        } elseif (is_file($path)) {
            unlink($path);
        }
    }
    rmdir($dir);
}

test('init command generates craft.yml', function (): void {
    $tempDir = createStaticPhpTempDir();

    try {
        $tester = new CommandTester(new InitCommand($tempDir));
        $exitCode = $tester->execute([
            '--php-version' => '8.5',
            '--extensions' => 'mbstring,phar,zlib',
            '--parallel' => '8',
        ]);

        $craftFile =
            $tempDir
            . DIRECTORY_SEPARATOR
            . 'runtime'
            . DIRECTORY_SEPARATOR
            . 'staticphp'
            . DIRECTORY_SEPARATOR
            . 'craft.yml';
        expect($exitCode)->toBe(Command::SUCCESS)->and($craftFile)->toBeFile();

        $content = (string) file_get_contents($craftFile);
        expect($content)
            ->toContain('php-version: 8.5')
            ->and($content)
            ->toContain('extensions: "mbstring,phar,zlib"')
            ->and($content)
            ->toContain('parallel: 8');
    } finally {
        removeStaticPhpTempDir($tempDir);
    }
});

test('init-ci command generates github workflow', function (): void {
    $tempDir = createStaticPhpTempDir();

    try {
        $tester = new CommandTester(new InitCiCommand($tempDir));
        $exitCode = $tester->execute([]);

        $workflow =
            $tempDir
            . DIRECTORY_SEPARATOR
            . '.github'
            . DIRECTORY_SEPARATOR
            . 'workflows'
            . DIRECTORY_SEPARATOR
            . 'staticphp-build.yml';
        expect($exitCode)->toBe(Command::SUCCESS)->and($workflow)->toBeFile();

        $content = (string) file_get_contents($workflow);
        expect($content)
            ->toContain('staticphp:doctor --download --auto-fix')
            ->and($content)
            ->toContain('staticphp:package --craft');
    } finally {
        removeStaticPhpTempDir($tempDir);
    }
});

test('doctor command reports environment', function (): void {
    $tempDir = createStaticPhpTempDir();

    try {
        $tester = new CommandTester(new DoctorCommand($tempDir));
        $exitCode = $tester->execute([]);

        expect($exitCode)
            ->toBe(Command::SUCCESS)
            ->and($tester->getDisplay())
            ->toContain('StaticPHP Doctor')
            ->and($tester->getDisplay())
            ->toContain($tempDir);
    } finally {
        removeStaticPhpTempDir($tempDir);
    }
});
