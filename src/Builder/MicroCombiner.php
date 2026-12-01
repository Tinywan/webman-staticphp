<?php

/**
 * @desc StaticPHP micro:combine 单文件合并器与构建清单生成器
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

namespace Tinywan\StaticPHP\Builder;

use RuntimeException;

final class MicroCombiner
{
    public function __construct(
        private readonly PluginConfig $config,
        private readonly PlatformDetector $platform,
        private readonly SpcManager $spcManager,
    ) {}

    /**
     * @param list<string> $extraIni
     * @return array{binary: string, manifest: string, size_bytes: int}
     */
    public function combine(
        string $pharPath,
        ?string $outputPath = null,
        array $extraIni = [],
        ?callable $onOutput = null,
        ?string $microSfxPath = null,
        ?string $targetPlatform = null,
    ): array {
        if (!is_file($pharPath)) {
            throw new RuntimeException("Phar archive not found: {$pharPath}");
        }

        if (!$this->spcManager->hasBinary()) {
            throw new RuntimeException('StaticPHP binary (spc) not found: ' . $this->spcManager->binaryPath());
        }

        $microSfx = $microSfxPath !== null && $microSfxPath !== '' ? $microSfxPath : $this->spcManager->microSfxPath();
        if (!is_file($microSfx)) {
            throw new RuntimeException(
                "micro.sfx not found at {$microSfx}. Run `php webman staticphp:package` (prebuilt) or `--craft`.",
            );
        }

        $resolvedTarget = $targetPlatform ?? sprintf('%s-%s', $this->platform->os(), $this->platform->arch());
        $defaultFilename = $resolvedTarget === PrebuiltMicroManager::TARGET_WINDOWS_X64
            ? (
                str_ends_with(strtolower($this->config->outputName()), '.exe')
                    ? $this->config->outputName()
                    : $this->config->outputName() . '.exe'
            )
            : preg_replace('/\.exe$/i', '', $this->config->outputName()) ?? $this->config->outputName();

        $targetOutput =
            $outputPath !== null && $outputPath !== ''
                ? $this->config->resolvePath($outputPath)
                : PluginConfig::joinPath($this->config->outputDir(), $defaultFilename);

        $outputDir = dirname($targetOutput);
        if (!is_dir($outputDir) && !mkdir($outputDir, 0777, true) && !is_dir($outputDir)) {
            throw new RuntimeException("Failed to create output directory: {$outputDir}");
        }

        $args = ['micro:combine', $pharPath, '-M', $microSfx, '-O', $targetOutput];
        $iniEntries = array_values(array_unique(array_merge($this->config->customIni(), $extraIni)));
        foreach ($iniEntries as $iniLine) {
            $trimmed = trim($iniLine);
            if ($trimmed !== '') {
                $args[] = '-I';
                $args[] = $trimmed;
            }
        }

        $process = $this->spcManager->createProcess($args, 300);
        $process->run(static function (string $type, string $buffer) use ($onOutput): void {
            if ($onOutput !== null) {
                $onOutput($buffer);
            }
        });

        if (!$process->isSuccessful()) {
            $error = trim($process->getErrorOutput() ?: $process->getOutput());
            throw new RuntimeException("Failed to combine single-file binary: {$error}");
        }

        // spc.exe on Windows automatically appends .exe to -O even for Linux/macOS targets
        if (!is_file($targetOutput) && is_file($targetOutput . '.exe')) {
            if (!rename($targetOutput . '.exe', $targetOutput)) {
                throw new RuntimeException("Failed to rename {$targetOutput}.exe to {$targetOutput}");
            }
        }

        if (!is_file($targetOutput)) {
            $error = trim($process->getErrorOutput() ?: $process->getOutput());
            throw new RuntimeException("Expected combined binary not found at {$targetOutput}: {$error}");
        }

        $sizeBytes = (int) filesize($targetOutput);
        $manifestPath = PluginConfig::joinPath($outputDir, 'build-manifest.json');
        $manifest = [
            'builder' => 'tinywan/webman-staticphp',
            'built_at' => gmdate('c'),
            'host_os' => $this->platform->os(),
            'host_arch' => $this->platform->arch(),
            'target' => $resolvedTarget,
            'spc_version' => $this->spcManager->detectVersion() ?? $this->config->spcVersion(),
            'php_version' => $this->config->phpVersion(),
            'phar_path' => $pharPath,
            'micro_sfx' => $microSfx,
            'binary_path' => $targetOutput,
            'binary_size_bytes' => $sizeBytes,
            'binary_sha256' => hash_file('sha256', $targetOutput),
            'custom_ini' => $iniEntries,
        ];

        file_put_contents(
            $manifestPath,
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n",
        );

        return [
            'binary' => $targetOutput,
            'manifest' => $manifestPath,
            'size_bytes' => $sizeBytes,
        ];
    }
}
