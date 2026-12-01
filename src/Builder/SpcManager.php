<?php

/**
 * @desc StaticPHP 3.0 spc 二进制下载、缓存与进程执行管理器
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

namespace Tinywan\StaticPHP\Builder;

use RuntimeException;
use Symfony\Component\Process\Process;

final class SpcManager
{
    public function __construct(
        private readonly PluginConfig $config,
        private readonly PlatformDetector $platform,
    ) {}

    public function workDir(): string
    {
        $override = $this->config->spcBinaryOverride();
        if ($override !== '') {
            return dirname($override);
        }
        return $this->config->spcWorkDir();
    }

    public function binaryPath(): string
    {
        $override = $this->config->spcBinaryOverride();
        if ($override !== '') {
            return $override;
        }
        return PluginConfig::joinPath($this->config->spcWorkDir(), $this->platform->spcBinaryFilename());
    }

    public function microSfxPath(): string
    {
        $override = $this->config->microSfxOverride();
        if ($override !== '') {
            return $override;
        }
        return PluginConfig::joinPath($this->workDir(), 'buildroot', 'bin', 'micro.sfx');
    }

    public function builtPhpBinaryPath(): string
    {
        $filename = $this->platform->isWindows() ? 'php.exe' : 'php';
        return PluginConfig::joinPath($this->workDir(), 'buildroot', 'bin', $filename);
    }

    public function hasBinary(): bool
    {
        return is_file($this->binaryPath());
    }

    public function hasMicroSfx(): bool
    {
        return is_file($this->microSfxPath());
    }

    public function resolveDownloadVersion(): string
    {
        $version = trim($this->config->spcVersion());
        if (strtolower($version) !== 'latest') {
            return $version;
        }

        $url = $this->config->spcDownloadBaseUrl() . '/LATEST_VERSION.txt';
        $curl = $this->platform->isWindows() ? 'curl.exe' : 'curl';
        $cmd = [$curl, '-fsSL'];
        $proxy = $this->config->proxy();
        if ($proxy !== '') {
            $cmd[] = '-x';
            $cmd[] = $proxy;
        }
        $cmd[] = $url;

        $process = new Process($cmd);
        $process->setTimeout(30);
        $process->run();

        $content = trim($process->getOutput());
        if (!$process->isSuccessful() || $content === '') {
            throw new RuntimeException("Unable to resolve latest StaticPHP version from {$url}");
        }
        return $content;
    }

    /**
     * 确保 spc 二进制存在，不存在时自动下载。
     */
    public function ensureBinary(bool $forceDownload = false, ?callable $onLog = null): string
    {
        $target = $this->binaryPath();
        if (!$forceDownload && is_file($target)) {
            return $target;
        }

        $dir = dirname($target);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException("Failed to create StaticPHP work directory: {$dir}");
        }

        $version = $this->resolveDownloadVersion();
        $url = $this->platform->buildSpcDownloadUrl($this->config->spcDownloadBaseUrl(), $version);
        if ($onLog !== null) {
            $onLog("Downloading StaticPHP ({$version}) from {$url} ...");
        }

        $this->downloadFile($url, $target);

        if (!$this->platform->isWindows() && is_file($target)) {
            chmod($target, 0o755);
        }

        return $target;
    }

    public function detectVersion(): ?string
    {
        if (!$this->hasBinary()) {
            return null;
        }
        $process = $this->createProcess(['--version'], 30);
        $process->run();
        if (!$process->isSuccessful()) {
            return null;
        }
        return trim($process->getOutput());
    }

    /**
     * @param list<string> $arguments
     */
    public function createProcess(array $arguments, ?float $timeout = null): Process
    {
        $workDir = $this->workDir();
        if (!is_dir($workDir)) {
            mkdir($workDir, 0o777, true);
        }

        $env = null;
        $proxy = $this->config->proxy();
        if ($proxy !== '') {
            $env = ['SPC_PROXY' => $proxy];
        }

        $process = new Process(array_merge([$this->binaryPath()], $arguments), $workDir, $env);
        $process->setTimeout($timeout);
        return $process;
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
                "Failed to download {$url}: {$error}. If behind a firewall, pass --proxy=http://127.0.0.1:7897 or set SPC_PROXY.",
            );
        }
    }
}
