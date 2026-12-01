<?php

declare(strict_types=1);

use Tinywan\StaticPHP\Builder\PlatformDetector;
use Tinywan\StaticPHP\Builder\PluginConfig;
use Tinywan\StaticPHP\Builder\PrebuiltMicroManager;
use Tinywan\StaticPHP\Builder\SpcManager;

test('resolves targets and presets', function (): void {
    $config = PluginConfig::fromProject('/tmp/demo');
    $platform = new PlatformDetector('Windows', 'AMD64');
    $manager = new PrebuiltMicroManager($config, $platform, new SpcManager($config, $platform));

    expect($manager->resolveTarget('auto'))
        ->toBe('windows-x64')
        ->and($manager->resolvePreset('auto', 'windows-x64'))
        ->toBe('spc-max')
        ->and($manager->resolvePreset('auto', 'linux-x86_64'))
        ->toBe('common')
        ->and($manager->resolveTarget('linux-amd64'))
        ->toBe('linux-x86_64')
        ->and($manager->resolveTarget('linux-arm64'))
        ->toBe('linux-aarch64')
        ->and($manager->formatOutputBinaryNameForTarget('webman-app.exe', 'linux-x86_64'))
        ->toBe('webman-app')
        ->and($manager->formatOutputBinaryNameForTarget('webman-app', 'windows-x64'))
        ->toBe('webman-app.exe');
});

test('selects latest linux archive from html', function (): void {
    $html = <<<'HTML'
        <a href="/v3/php-bin/common/php-8.5.9-micro-linux-x86_64.tar.gz">old</a>
        <a href="/v3/php-bin/common/php-8.5.13-micro-linux-x86_64.tar.gz">latest</a>
        <a href="/v3/php-bin/common/php-8.5.13-micro-linux-x86_64.tar.gz.sha256">sha</a>
        <a href="/v3/php-bin/common/php-8.5.13-micro-linux-aarch64.tar.gz">arm</a>
        HTML;
    $config = PluginConfig::fromProject('/tmp/demo');
    $platform = new PlatformDetector('Windows', 'AMD64');
    $manager = new PrebuiltMicroManager($config, $platform, new SpcManager($config, $platform));

    expect($manager->selectLatestArchiveFromHtml($html, '8.5', 'linux-x86_64'))
        ->toBe('php-8.5.13-micro-linux-x86_64.tar.gz')
        ->and($manager->selectLatestArchiveFromHtml($html, '8.5', 'linux-aarch64'))
        ->toBe('php-8.5.13-micro-linux-aarch64.tar.gz');
});

test('selects latest windows archive from html', function (): void {
    $html = <<<'HTML'
        <a href="/v3/php-bin/spc-max/php-8.5.9-micro-win.zip">old</a>
        <a href="/v3/php-bin/spc-max/php-8.5.13-micro-win.zip">latest</a>
        <a href="/v3/php-bin/spc-max/php-8.5.13-micro-win.zip.sha256">sha</a>
        HTML;
    $config = PluginConfig::fromProject('/tmp/demo');
    $platform = new PlatformDetector('Windows', 'AMD64');
    $manager = new PrebuiltMicroManager($config, $platform, new SpcManager($config, $platform));

    expect($manager->selectLatestArchiveFromHtml($html, '8.5', 'windows-x64'))->toBe('php-8.5.13-micro-win.zip');
});

test('rejects mismatched unix preset for windows target', function (): void {
    $config = PluginConfig::fromProject('/tmp/demo');
    $platform = new PlatformDetector('Windows', 'AMD64');
    $manager = new PrebuiltMicroManager($config, $platform, new SpcManager($config, $platform));

    expect(static fn() => $manager->resolvePreset('common', 'windows-x64'))
        ->toThrow(RuntimeException::class, 'only provides Linux/macOS binaries');
});

test('rejects mismatched windows preset for linux target', function (): void {
    $config = PluginConfig::fromProject('/tmp/demo');
    $platform = new PlatformDetector('Windows', 'AMD64');
    $manager = new PrebuiltMicroManager($config, $platform, new SpcManager($config, $platform));

    expect(static fn() => $manager->resolvePreset('spc-max', 'linux-x86_64'))
        ->toThrow(RuntimeException::class, 'only provides Windows binaries');
});
