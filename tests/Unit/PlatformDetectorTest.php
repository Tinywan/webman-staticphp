<?php

declare(strict_types=1);

use Tinywan\StaticPHP\Builder\PlatformDetector;

test('detects linux x86_64 platform', function (): void {
    $detector = new PlatformDetector('Linux', 'x86_64');

    expect($detector->os())
        ->toBe('linux')
        ->and($detector->isWindows())
        ->toBeFalse()
        ->and($detector->arch())
        ->toBe('x86_64')
        ->and($detector->spcBinaryFilename())
        ->toBe('spc')
        ->and($detector->spcAssetName())
        ->toBe('spc-linux-x86_64')
        ->and($detector->buildSpcDownloadUrl('https://dl.static-php.dev/v3/spc-bin/', '3.0.0'))
        ->toBe('https://dl.static-php.dev/v3/spc-bin/3.0.0/spc-linux-x86_64')
        ->and($detector->formatOutputBinaryName('webman-app'))
        ->toBe('webman-app');
});

test('detects macos arm64 platform', function (): void {
    $detector = new PlatformDetector('Darwin', 'arm64');

    expect($detector->os())
        ->toBe('macos')
        ->and($detector->arch())
        ->toBe('aarch64')
        ->and($detector->spcAssetName())
        ->toBe('spc-macos-aarch64');
});

test('detects windows x64 platform', function (): void {
    $detector = new PlatformDetector('Windows', 'AMD64');

    expect($detector->os())
        ->toBe('windows')
        ->and($detector->isWindows())
        ->toBeTrue()
        ->and($detector->spcBinaryFilename())
        ->toBe('spc.exe')
        ->and($detector->spcAssetName())
        ->toBe('spc-windows-x64.exe')
        ->and($detector->formatOutputBinaryName('webman-app'))
        ->toBe('webman-app.exe')
        ->and($detector->formatOutputBinaryName('webman-app.exe'))
        ->toBe('webman-app.exe');
});
