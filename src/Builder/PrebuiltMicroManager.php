<?php

/**
 * @desc StaticPHP 3.0 官方预构建 micro.sfx 下载、校验与本地缓存管理器（免 Visual Studio / 免 Docker）
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

namespace Tinywan\StaticPHP\Builder;

use RuntimeException;
use Symfony\Component\Process\Process;

final class PrebuiltMicroManager
{
    public const TARGET_LINUX_X86_64 = 'linux-x86_64';
    public const TARGET_LINUX_AARCH64 = 'linux-aarch64';
    public const TARGET_MACOS_AARCH64 = 'macos-aarch64';
    public const TARGET_MACOS_X86_64 = 'macos-x86_64';
    public const TARGET_WINDOWS_X64 = 'windows-x64';

    /**
     * @var list<string>
     */
    private const SUPPORTED_TARGETS = [
        self::TARGET_LINUX_X86_64,
        self::TARGET_LINUX_AARCH64,
        self::TARGET_MACOS_AARCH64,
        self::TARGET_MACOS_X86_64,
        self::TARGET_WINDOWS_X64,
    ];

    public function __construct(
        private readonly PluginConfig $config,
        private readonly PlatformDetector $platform,
        private readonly SpcManager $spcManager,
    ) {}

    public function resolveTarget(?string $target = null): string
    {
        $raw = strtolower(trim((string) $target));
        if ($raw === '' || $raw === 'auto') {
            if ($this->platform->isWindows()) {
                return self::TARGET_WINDOWS_X64;
            }
            return sprintf('%s-%s', $this->platform->os(), $this->platform->arch());
        }

        $normalized = match ($raw) {
            'win', 'win64', 'windows', 'windows-x86_64' => self::TARGET_WINDOWS_X64,
            'linux', 'linux-amd64' => self::TARGET_LINUX_X86_64,
            'linux-arm64' => self::TARGET_LINUX_AARCH64,
            'macos', 'darwin', 'darwin-arm64', 'macos-arm64' => self::TARGET_MACOS_AARCH64,
            'darwin-x86_64', 'macos-amd64' => self::TARGET_MACOS_X86_64,
            default => $raw,
        };

        if (!in_array($normalized, self::SUPPORTED_TARGETS, true)) {
            throw new RuntimeException(
                "Unsupported target '{$target}'. Supported: " . implode(', ', self::SUPPORTED_TARGETS),
            );
        }

        return $normalized;
    }

    /**
     * @var list<string>
     */
    private const WINDOWS_PRESETS = ['spc-max', 'spc-min'];

    /**
     * @var list<string>
     */
    private const UNIX_PRESETS = ['common', 'bulk', 'gnu-bulk', 'minimal'];

    public function resolvePreset(?string $preset, string $target): string
    {
        $raw = strtolower(trim((string) $preset));
        if ($raw === '' || $raw === 'auto') {
            return $target === self::TARGET_WINDOWS_X64 ? 'spc-max' : 'common';
        }

        if ($target === self::TARGET_WINDOWS_X64 && in_array($raw, self::UNIX_PRESETS, true)) {
            throw new RuntimeException(
                "Preset '{$raw}' only provides Linux/macOS binaries. For target 'windows-x64', use --prebuilt=spc-max, --prebuilt=spc-min, or --prebuilt=auto.",
            );
        }

        if ($target !== self::TARGET_WINDOWS_X64 && in_array($raw, self::WINDOWS_PRESETS, true)) {
            throw new RuntimeException(
                "Preset '{$raw}' only provides Windows binaries. For target '{$target}', use --prebuilt=common, --prebuilt=bulk, --prebuilt=minimal, or --prebuilt=auto.",
            );
        }

        return $raw;
    }

    public function formatOutputBinaryNameForTarget(string $name, string $target): string
    {
        if ($target === self::TARGET_WINDOWS_X64) {
            return str_ends_with(strtolower($name), '.exe') ? $name : $name . '.exe';
        }
        return preg_replace('/\.exe$/i', '', $name) ?? $name;
    }

    /**
     * 从官方目录页 HTML 中解析最新匹配的 micro.sfx 压缩包文件名。
     */
    public function selectLatestArchiveFromHtml(string $html, string $phpVersion, string $target): string
    {
        $escapedVersion = preg_quote(trim($phpVersion), '/');
        if ($target === self::TARGET_WINDOWS_X64) {
            $pattern = '/href="[^"]*\/(php-' . $escapedVersion . '(?:\.\d+)?(?:-\d+)?-micro-win\.zip)"/i';
        } else {
            $escapedTarget = preg_quote($target, '/');
            $pattern =
                '/href="[^"]*\/(php-'
                . $escapedVersion
                . '(?:\.\d+)?(?:-\d+)?-micro-'
                . $escapedTarget
                . '\.tar\.gz)"/i';
        }

        if (preg_match_all($pattern, $html, $matches) < 1 || $matches[1] === []) {
            throw new RuntimeException("No prebuilt micro.sfx archive found for PHP {$phpVersion} ({$target}).");
        }

        $candidates = array_values(array_unique($matches[1]));
        usort($candidates, static function (string $a, string $b): int {
            $verA = self::extractVersionTuple($a);
            $verB = self::extractVersionTuple($b);
            return version_compare($verA, $verB);
        });

        return $candidates[count($candidates) - 1];
    }

    public function cachedMicroSfxPath(string $preset, string $target, string $phpVersion): string
    {
        return PluginConfig::joinPath(
            $this->spcManager->workDir(),
            'prebuilt',
            $preset,
            $target,
            'php-' . $phpVersion,
            'micro.sfx',
        );
    }

    /**
     * 确保目标平台预构建 micro.sfx 存在，不存在时自动下载、校验并解压缓存。
     *
     * @return array{path: string, preset: string, target: string, archive: string, from_cache: bool}
     */
    public function ensureMicroSfx(
        ?string $preset = null,
        ?string $target = null,
        ?string $phpVersion = null,
        bool $forceDownload = false,
        ?callable $onLog = null,
    ): array {
        $resolvedTarget = $this->resolveTarget($target);
        $resolvedPreset = $this->resolvePreset($preset, $resolvedTarget);
        $resolvedPhp = $phpVersion !== null && $phpVersion !== '' ? $phpVersion : $this->config->phpVersion();
        $cachedPath = $this->cachedMicroSfxPath($resolvedPreset, $resolvedTarget, $resolvedPhp);

        if (!$forceDownload && is_file($cachedPath)) {
            return [
                'path' => $cachedPath,
                'preset' => $resolvedPreset,
                'target' => $resolvedTarget,
                'archive' => 'cached',
                'from_cache' => true,
            ];
        }

        $baseUrl = rtrim($this->config->prebuiltBaseUrl(), '/');
        $indexUrl = "{$baseUrl}/{$resolvedPreset}/";
        if ($onLog !== null) {
            $onLog(
                "Resolving prebuilt micro.sfx ({$resolvedPreset} / {$resolvedTarget} / PHP {$resolvedPhp}) from {$indexUrl} ...",
            );
        }

        $html = $this->httpGet($indexUrl);
        $archiveName = $this->selectLatestArchiveFromHtml($html, $resolvedPhp, $resolvedTarget);
        $archiveUrl = "{$indexUrl}{$archiveName}";

        $cacheDir = dirname($cachedPath);
        if (!is_dir($cacheDir) && !mkdir($cacheDir, 0777, true) && !is_dir($cacheDir)) {
            throw new RuntimeException("Failed to create prebuilt cache directory: {$cacheDir}");
        }

        $archiveFile = PluginConfig::joinPath($cacheDir, $archiveName);
        if ($onLog !== null) {
            $onLog("Downloading {$archiveUrl} ...");
        }
        $this->downloadFile($archiveUrl, $archiveFile);

        $sha256Url = "{$archiveUrl}.sha256";
        $expectedSha = $this->tryHttpGet($sha256Url);
        if ($expectedSha !== null && preg_match('/([a-f0-9]{64})/i', $expectedSha, $m) === 1) {
            $actualSha = (string) hash_file('sha256', $archiveFile);
            if (!hash_equals(strtolower($m[1]), strtolower($actualSha))) {
                if (is_file($archiveFile)) {
                    unlink($archiveFile);
                }
                throw new RuntimeException("SHA-256 mismatch for {$archiveName}: expected {$m[1]}, got {$actualSha}");
            }
            if ($onLog !== null) {
                $onLog("Verified SHA-256 checksum for {$archiveName}.");
            }
        }

        $this->extractArchive($archiveFile, $cacheDir);
        if (is_file($archiveFile)) {
            unlink($archiveFile);
        }

        if (!is_file($cachedPath)) {
            $found = $this->findMicroSfxRecursively($cacheDir);
            if ($found === null) {
                throw new RuntimeException("micro.sfx not found after extracting {$archiveName} into {$cacheDir}");
            }
            rename($found, $cachedPath);
        }

        return [
            'path' => $cachedPath,
            'preset' => $resolvedPreset,
            'target' => $resolvedTarget,
            'archive' => $archiveName,
            'from_cache' => false,
        ];
    }

    private static function extractVersionTuple(string $filename): string
    {
        if (preg_match('/^php-(\d+\.\d+\.\d+)(?:-(\d+))?-micro-/i', $filename, $m) === 1) {
            $rev = isset($m[2]) && $m[2] !== '' ? $m[2] : '0';
            return $m[1] . '.' . $rev;
        }
        return '0.0.0.0';
    }

    private function httpGet(string $url): string
    {
        $curl = $this->platform->isWindows() ? 'curl.exe' : 'curl';
        $cmd = [$curl, '-fsSL'];
        $proxy = $this->config->proxy();
        if ($proxy !== '') {
            $cmd[] = '-x';
            $cmd[] = $proxy;
        }
        $cmd[] = $url;

        $process = new Process($cmd);
        $process->setTimeout(60);
        $process->run();

        if (!$process->isSuccessful()) {
            $error = trim($process->getErrorOutput() ?: $process->getOutput());
            throw new RuntimeException(
                "Failed to fetch {$url}: {$error}. If behind a firewall/DNS restriction, pass --proxy=http://127.0.0.1:7897 or set SPC_PROXY.",
            );
        }

        return $process->getOutput();
    }

    private function tryHttpGet(string $url): ?string
    {
        try {
            return $this->httpGet($url);
        } catch (RuntimeException) {
            return null;
        }
    }

    private function downloadFile(string $url, string $destination): void
    {
        $curl = $this->platform->isWindows() ? 'curl.exe' : 'curl';
        $cmd = [$curl, '-fsSL'];
        $proxy = $this->config->proxy();
        if ($proxy !== '') {
            $cmd[] = '-x';
            $cmd[] = $proxy;
        }
        $cmd[] = '-o';
        $cmd[] = $destination;
        $cmd[] = $url;

        $process = new Process($cmd);
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful() || !is_file($destination)) {
            $error = trim($process->getErrorOutput() ?: $process->getOutput());
            throw new RuntimeException(
                "Failed to download {$url}: {$error}. If behind a firewall/DNS restriction, pass --proxy=http://127.0.0.1:7897 or set SPC_PROXY.",
            );
        }
    }

    private function extractArchive(string $archiveFile, string $destDir): void
    {
        if (str_ends_with(strtolower($archiveFile), '.zip')) {
            $this->extractZipArchive($archiveFile, $destDir);
            return;
        }

        $tar = $this->platform->isWindows() ? 'tar.exe' : 'tar';
        $process = new Process([$tar, '-xf', $archiveFile, '-C', $destDir]);
        $process->setTimeout(120);
        $process->run();

        if (!$process->isSuccessful()) {
            $error = trim($process->getErrorOutput() ?: $process->getOutput());
            throw new RuntimeException("Failed to extract {$archiveFile}: {$error}");
        }
    }

    private function extractZipArchive(string $archiveFile, string $destDir): void
    {
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            $opened = $zip->open($archiveFile);
            if ($opened !== true) {
                throw new RuntimeException("Failed to open zip archive {$archiveFile} (code: {$opened})");
            }
            $extracted = $zip->extractTo($destDir);
            $zip->close();
            if (!$extracted) {
                throw new RuntimeException("Failed to extract zip archive {$archiveFile} into {$destDir}");
            }
            return;
        }

        $cmd = $this->platform->isWindows()
            ? ['tar.exe', '-xf', $archiveFile, '-C', $destDir]
            : ['unzip', '-o', $archiveFile, '-d', $destDir];

        $process = new Process($cmd);
        $process->setTimeout(120);
        $process->run();

        if (!$process->isSuccessful()) {
            $error = trim($process->getErrorOutput() ?: $process->getOutput());
            throw new RuntimeException(
                "Failed to extract zip {$archiveFile}: {$error}. Install PHP ext-zip or `unzip`.",
            );
        }
    }

    private function findMicroSfxRecursively(string $dir): ?string
    {
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $full = PluginConfig::joinPath($dir, $item);
            if (is_file($full) && strtolower($item) === 'micro.sfx') {
                return $full;
            }
            if (is_dir($full)) {
                $nested = $this->findMicroSfxRecursively($full);
                if ($nested !== null) {
                    return $nested;
                }
            }
        }
        return null;
    }
}
