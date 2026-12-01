<?php

declare(strict_types=1);

use Tinywan\StaticPHP\Install;

test('install class declares webman plugin constant', function (): void {
    expect(Install::WEBMAN_PLUGIN)->toBeTrue();
});

test('install and uninstall are safe when webman helpers are absent', function (): void {
    Install::install();
    Install::uninstall();

    expect(true)->toBeTrue();
});
