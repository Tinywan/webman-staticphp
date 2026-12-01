<?php

declare(strict_types=1);

use Tinywan\StaticPHP\Builder\CraftConfigGenerator;
use Tinywan\StaticPHP\Builder\PlatformDetector;
use Tinywan\StaticPHP\Builder\PluginConfig;

test('renders linux craft.yml with unix extensions', function (): void {
    $config = PluginConfig::fromProject('/tmp/demo');
    $platform = new PlatformDetector('Linux', 'x86_64');
    $generator = new CraftConfigGenerator($config, $platform);

    $rendered = $generator->render('8.6', ['pcntl', 'posix', 'event', 'mbstring', 'zlib'], 12);

    expect($rendered['skipped'])
        ->toBe([])
        ->and($rendered['extensions'])
        ->toBe(['pcntl', 'posix', 'event', 'mbstring', 'zlib'])
        ->and($rendered['yaml'])
        ->toContain('php-version: 8.6')
        ->and($rendered['yaml'])
        ->toContain('extensions: "pcntl,posix,event,mbstring,zlib"')
        ->and($rendered['yaml'])
        ->toContain('parallel: 12');
});

test('strips unix-only extensions on windows', function (): void {
    $config = PluginConfig::fromProject('D:\\tmp\\demo');
    $platform = new PlatformDetector('Windows', 'AMD64');
    $generator = new CraftConfigGenerator($config, $platform);

    $rendered = $generator->render('8.5', ['pcntl', 'posix', 'event', 'mbstring', 'phar', 'zlib'], 10);

    expect($rendered['skipped'])
        ->toBe(['pcntl', 'posix', 'event'])
        ->and($rendered['extensions'])
        ->toBe(['mbstring', 'phar', 'zlib'])
        ->and($rendered['yaml'])
        ->toContain('extensions: "mbstring,phar,zlib"');
});
