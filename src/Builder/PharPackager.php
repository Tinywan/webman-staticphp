<?php

/**
 * @desc Webman Phar 打包执行器（封装 php -d phar.readonly=0 webman build:phar）
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

namespace Tinywan\StaticPHP\Builder;

use RuntimeException;
use Symfony\Component\Process\Process;

final class PharPackager
{
    public function __construct(
        private readonly PluginConfig $config,
    ) {}

    public function build(?string $phpBinary = null, ?callable $onOutput = null): string
    {
        $projectRoot = $this->config->projectRoot();
        $webmanEntry = PluginConfig::joinPath($projectRoot, 'webman');
        if (!is_file($webmanEntry)) {
            throw new RuntimeException("Webman console entry not found: {$webmanEntry}");
        }

        $php = $phpBinary !== null && $phpBinary !== '' ? $phpBinary : PHP_BINARY;
        $process = new Process([$php, '-d', 'phar.readonly=0', 'webman', 'build:phar'], $projectRoot);
        $process->setTimeout(300);
        $process->run(static function (string $type, string $buffer) use ($onOutput): void {
            if ($onOutput !== null) {
                $onOutput($buffer);
            }
        });

        if (!$process->isSuccessful()) {
            $error = trim($process->getErrorOutput() ?: $process->getOutput());
            throw new RuntimeException("Failed to build webman.phar: {$error}");
        }

        $pharPath = $this->config->pharPath();
        if (!is_file($pharPath)) {
            throw new RuntimeException("Expected phar artifact not found after build: {$pharPath}");
        }

        return $pharPath;
    }
}
