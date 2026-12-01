<?php

/**
 * @desc Webman 插件生命周期安装与卸载器
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

namespace Tinywan\StaticPHP;

class Install
{
    public const WEBMAN_PLUGIN = true;

    /**
     * @var array<string, string>
     */
    protected static array $pathRelation = [
        'config/plugin/tinywan/staticphp' => 'config/plugin/tinywan/staticphp',
    ];

    public static function install(): void
    {
        static::installByRelation();
    }

    public static function uninstall(): void
    {
        self::uninstallByRelation();
    }

    public static function installByRelation(): void
    {
        if (!function_exists('base_path') || !function_exists('copy_dir')) {
            return;
        }
        foreach (static::$pathRelation as $source => $dest) {
            $pos = strrpos($dest, '/');
            if ($pos !== false) {
                $parentDir = base_path() . '/' . substr($dest, 0, $pos);
                if (!is_dir($parentDir)) {
                    mkdir($parentDir, 0777, true);
                }
            }
            copy_dir(__DIR__ . "/{$source}", base_path() . "/{$dest}");
        }
    }

    public static function uninstallByRelation(): void
    {
        if (!function_exists('base_path') || !function_exists('remove_dir')) {
            return;
        }
        foreach (static::$pathRelation as $source => $dest) {
            $path = base_path() . "/{$dest}";
            if (!is_dir($path) && !is_file($path)) {
                continue;
            }
            remove_dir($path);
        }
    }
}
