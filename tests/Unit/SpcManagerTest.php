<?php

declare(strict_types=1);

use Tinywan\StaticPHP\Builder\PlatformDetector;
use Tinywan\StaticPHP\Builder\PluginConfig;
use Tinywan\StaticPHP\Builder\SpcManager;

test('resolves default and overridden spc paths', function (): void {
    $config = PluginConfig::fromProject('/workspace/app', [
        'spc' => [
            'work_dir' => 'runtime/staticphp',
            'proxy' => 'http://127.0.0.1:7897',
        ],
    ]);
    $platform = new PlatformDetector('Linux', 'x86_64');
    $manager = new SpcManager($config, $platform);

    expect($manager->workDir())
        ->toContain('runtime')
        ->and($manager->binaryPath())
        ->toEndWith('spc')
        ->and($manager->microSfxPath())
        ->toEndWith('micro.sfx')
        ->and($manager->builtPhpBinaryPath())
        ->toEndWith('php');

    $overrideConfig = PluginConfig::fromProject('/workspace/app', [
        'spc' => [
            'binary' => '/opt/staticphp/spc',
        ],
    ]);
    $overrideManager = new SpcManager($overrideConfig, $platform);

    expect($overrideManager->workDir())
        ->toBe('/opt/staticphp')
        ->and($overrideManager->binaryPath())
        ->toBe('/opt/staticphp/spc');
});
