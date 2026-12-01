# webman-staticphp

基于 **StaticPHP 3.0** 的 [Webman](https://www.workerman.net/doc/webman/) 单文件可执行程序编译与打包插件。

[English](README.md)

## 核心特性

- **免 Visual Studio、免 Docker、10 秒跨平台出包**：自动下载 StaticPHP 3.0 官方预构建 `micro.sfx`（含 SHA-256 校验与本地缓存），在 Windows 上也能直接打出 **Linux x86_64 / ARM64** 生产单文件！
- **原生适配 StaticPHP 3.0**：完整支持 `spc` 固定版本管理、`craft.yml` 声明式配置、并行下载与 `phpmicro` 单文件合并。
- **双模式构建**：
  - **极速预构建模式（默认）**：自动下载并缓存官方 `micro.sfx`（Windows `spc-max` 50 扩展 / Linux `common` 37 扩展 / `bulk` 56 扩展），几秒钟完成打包；
  - **定制编译模式（`--craft`）**：需要冷门扩展时，根据 `craft.yml` 从源码编译定制 PHP 8.1–8.6。
- **零目录踩坑**：自动隔离 `webman` 项目根目录与 `spc` 工作目录，Windows 下自动剔除 Unix 专属扩展（`pcntl`/`posix`/`event`）。
- **构建清单**：自动输出 `build-manifest.json`，记录目标平台、SHA-256、体积、PHP 版本与内嵌 `php.ini` 参数。

## 环境要求

- PHP >= 8.1
- Webman `^1.5.4` 或 `^2.0`
- `webman/console` `^1.0` 或 `^2.0`

## 安装

```bash
composer require tinywan/webman-staticphp --dev
```

## 命令一览

| 命令 | 说明 |
| :--- | :--- |
| `php webman staticphp:doctor` | 检查环境、下载固定版本 `spc`（支持 `--download`、`--auto-fix`、`--spc-bin=...`） |
| `php webman staticphp:init` | 生成适配 Webman 的 `craft.yml`（支持 `--php-version`、`--extensions`、`--parallel`、`--force`） |
| `php webman staticphp:package` | 一键打包 Webman 单文件可执行程序（支持 `--craft`、`--skip-phar`、`--spc-bin=...`、`--output=...`、`-I`） |
| `php webman staticphp:init-ci` | 生成 GitHub Actions 自动化构建工作流（`.github/workflows/staticphp-build.yml`） |

## 快速上手（零编译环境，10 秒出包）

```bash
# 1. 一键打出当前平台的单文件可执行程序（自动下载 spc + 官方预构建 micro.sfx）
php webman staticphp:package

# 2. 在 Windows / macOS 上直接打出 Linux 生产服务器单文件（无需 Docker、无需 Visual Studio）
php webman staticphp:package --target=linux-x86_64 --prebuilt=common --output=build/webman-linux-x86_64

# 3. 也可以打出 Linux ARM64（树莓派 / ARM 服务器）单文件
php webman staticphp:package --target=linux-aarch64 --prebuilt=bulk --output=build/webman-linux-arm64
```

如需自定义冷门扩展从源码编译：

```bash
php webman staticphp:doctor --download --auto-fix
php webman staticphp:init
php webman staticphp:package --craft
```

## 开源协议

MIT © [Tinywan](https://github.com/Tinywan)
