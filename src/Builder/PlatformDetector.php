<?php

/**
 * @desc 跨平台操作系统与架构识别器（适配 StaticPHP 3.0 二进制命名规范）
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

namespace Tinywan\StaticPHP\Builder;

final class PlatformDetector
{
    public function __construct(
        private readonly string $osFamily = PHP_OS_FAMILY,
        private readonly string $machine = '',
    ) {}

    public function os(): string
    {
        return match (strtolower($this->osFamily)) {
            'windows' => 'windows',
            'darwin' => 'macos',
            default => 'linux',
        };
    }

    public function isWindows(): bool
    {
        return $this->os() === 'windows';
    }

    public function arch(): string
    {
        $raw = strtolower($this->machine !== '' ? $this->machine : php_uname('m'));

        return match (true) {
            str_contains($raw, 'arm64'), str_contains($raw, 'aarch64') => 'aarch64',
            default => 'x86_64',
        };
    }

    public function spcBinaryFilename(): string
    {
        return $this->isWindows() ? 'spc.exe' : 'spc';
    }

    public function spcAssetName(): string
    {
        if ($this->isWindows()) {
            return 'spc-windows-x64.exe';
        }
        return sprintf('spc-%s-%s', $this->os(), $this->arch());
    }

    public function buildSpcDownloadUrl(string $baseUrl, string $version): string
    {
        $base = rtrim($baseUrl, '/');
        $ver = trim($version, '/');
        return sprintf('%s/%s/%s', $base, $ver, $this->spcAssetName());
    }

    public function formatOutputBinaryName(string $name): string
    {
        if ($this->isWindows() && !str_ends_with(strtolower($name), '.exe')) {
            return $name . '.exe';
        }
        return $name;
    }
}
