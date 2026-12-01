<?php

declare(strict_types=1);

use Tinywan\StaticPHP\Builder\PluginConfig;

test('resolves defaults and overrides', function (): void {
    $config = PluginConfig::fromProject('/workspace/demo', [
        'spc' => [
            'version' => '3.0.0',
            'parallel' => 16,
            'proxy' => 'http://127.0.0.1:7897',
        ],
        'build' => [
            'output_name' => 'tinywan-server',
        ],
    ]);

    expect($config->projectRoot())
        ->toBe('/workspace/demo')
        ->and($config->spcVersion())
        ->toBe('3.0.0')
        ->and($config->parallel())
        ->toBe(16)
        ->and($config->proxy())
        ->toBe('http://127.0.0.1:7897')
        ->and($config->outputName())
        ->toBe('tinywan-server')
        ->and($config->phpVersion())
        ->toBe('8.5')
        ->and($config->sapi())
        ->toBe(['cli', 'micro'])
        ->and($config->customIni())
        ->toBe(['memory_limit=256M']);
});

test('detects absolute paths across platforms', function (): void {
    expect(PluginConfig::isAbsolutePath('/usr/local/bin/spc'))
        ->toBeTrue()
        ->and(PluginConfig::isAbsolutePath('D:\\AI\\tmp\\spc.exe'))
        ->toBeTrue()
        ->and(PluginConfig::isAbsolutePath('C:/tools/spc.exe'))
        ->toBeTrue()
        ->and(PluginConfig::isAbsolutePath('runtime/staticphp'))
        ->toBeFalse();
});
