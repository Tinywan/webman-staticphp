<?php

/**
 * @desc 插件配置读取与跨平台路径解析器
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

namespace Tinywan\StaticPHP\Builder;

final class PluginConfig
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly string $projectRoot,
        private readonly array $config,
    ) {}

    /**
     * @param array<string, mixed>|null $overrideConfig
     */
    public static function fromProject(?string $projectRoot = null, ?array $overrideConfig = null): self
    {
        $root = $projectRoot ?? (function_exists('base_path') ? (string) base_path() : (string) getcwd());
        $defaultsRaw = require dirname(__DIR__) . '/config/plugin/tinywan/staticphp/app.php';
        $defaults = is_array($defaultsRaw) ? $defaultsRaw : [];

        $loaded = [];
        if ($overrideConfig !== null) {
            $loaded = $overrideConfig;
        } elseif (function_exists('config')) {
            $candidate = config('plugin.tinywan.staticphp.app');
            if (is_array($candidate)) {
                $loaded = $candidate;
            }
        } else {
            $configFile = self::joinPath($root, 'config/plugin/tinywan/staticphp/app.php');
            if (is_file($configFile)) {
                $candidate = require $configFile;
                if (is_array($candidate)) {
                    $loaded = $candidate;
                }
            }
        }

        return new self($root, self::mergeRecursive($defaults, $loaded));
    }

    public function projectRoot(): string
    {
        return rtrim($this->projectRoot, "\\/");
    }

    public function spcVersion(): string
    {
        return (string) ($this->config['spc']['version'] ?? '3.0.0');
    }

    public function spcWorkDir(): string
    {
        $workDir = (string) ($this->config['spc']['work_dir'] ?? 'runtime/staticphp');
        return $this->resolvePath($workDir);
    }

    public function spcBinaryOverride(): string
    {
        $binary = trim((string) ($this->config['spc']['binary'] ?? ''));
        return $binary === '' ? '' : $this->resolvePath($binary);
    }

    public function spcDownloadBaseUrl(): string
    {
        return rtrim(
            (string) ($this->config['spc']['download_base_url'] ?? 'https://dl.static-php.dev/v3/spc-bin'),
            '/',
        );
    }

    public function prebuiltBaseUrl(): string
    {
        return rtrim((string) ($this->config['prebuilt']['base_url'] ?? 'https://dl.static-php.dev/v3/php-bin'), '/');
    }

    public function prebuiltPreset(): string
    {
        return (string) ($this->config['prebuilt']['preset'] ?? 'auto');
    }

    public function prebuiltTarget(): string
    {
        return (string) ($this->config['prebuilt']['target'] ?? 'auto');
    }

    public function parallel(): int
    {
        return max(1, (int) ($this->config['spc']['parallel'] ?? 10));
    }

    public function proxy(): string
    {
        $configured = trim((string) ($this->config['spc']['proxy'] ?? ''));
        if ($configured !== '') {
            return $configured;
        }

        foreach (['SPC_PROXY', 'HTTPS_PROXY', 'https_proxy', 'HTTP_PROXY', 'http_proxy'] as $envKey) {
            $value = getenv($envKey);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return '';
    }

    public function phpVersion(): string
    {
        return (string) ($this->config['craft']['php_version'] ?? '8.5');
    }

    /**
     * @return list<string>
     */
    public function sapi(): array
    {
        $sapi = $this->config['craft']['sapi'] ?? ['cli', 'micro'];
        return array_values(array_map('strval', is_array($sapi) ? $sapi : ['cli', 'micro']));
    }

    /**
     * @return list<string>
     */
    public function extensions(bool $isWindows = false): array
    {
        $key = $isWindows ? 'windows_extensions' : 'extensions';
        $exts = $this->config['craft'][$key] ?? $this->config['craft']['extensions'] ?? [];
        if (is_string($exts)) {
            $exts = array_filter(array_map('trim', explode(',', $exts)));
        }
        return array_values(array_map('strval', is_array($exts) ? $exts : []));
    }

    public function outputDir(): string
    {
        return $this->resolvePath((string) ($this->config['build']['output_dir'] ?? 'build'));
    }

    public function outputName(): string
    {
        return (string) ($this->config['build']['output_name'] ?? 'webman-app');
    }

    public function pharPath(): string
    {
        return $this->resolvePath((string) ($this->config['build']['phar_path'] ?? 'build/webman.phar'));
    }

    /**
     * @return list<string>
     */
    public function customIni(): array
    {
        $ini = $this->config['build']['custom_ini'] ?? [];
        if (is_string($ini)) {
            $lines = preg_split('/\r?\n/', trim($ini)) ?: [];
            return array_values(array_filter(array_map('trim', $lines)));
        }
        return array_values(array_filter(array_map('strval', is_array($ini) ? $ini : [])));
    }

    public function microSfxOverride(): string
    {
        $path = trim((string) ($this->config['build']['micro_sfx'] ?? ''));
        return $path === '' ? '' : $this->resolvePath($path);
    }

    public function resolvePath(string $path): string
    {
        if (self::isAbsolutePath($path)) {
            return $path;
        }
        return self::joinPath($this->projectRoot(), $path);
    }

    public static function isAbsolutePath(string $path): bool
    {
        if ($path === '') {
            return false;
        }
        if ($path[0] === '/' || $path[0] === '\\') {
            return true;
        }
        return (bool) preg_match('/^[A-Za-z]:[\\\\\/]/', $path);
    }

    public static function joinPath(string ...$parts): string
    {
        $normalized = [];
        foreach ($parts as $index => $part) {
            $trimmed = $index === 0 ? rtrim($part, "\\/") : trim($part, "\\/");
            if ($trimmed !== '') {
                $normalized[] = $trimmed;
            }
        }
        return implode(DIRECTORY_SEPARATOR, $normalized);
    }

    /**
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $override
     * @return array<string, mixed>
     */
    private static function mergeRecursive(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key]) && !array_is_list($value)) {
                $base[$key] = self::mergeRecursive($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        /** @var array<string, mixed> $result */
        $result = $base;
        return $result;
    }
}
