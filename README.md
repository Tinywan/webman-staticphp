# webman-staticphp

StaticPHP 3.0 single-file binary builder and packager plugin for [Webman](https://www.workerman.net/doc/webman/).

[中文文档](README.zh-CN.md)

## Features

- **StaticPHP 3.0 Native**: Built around StaticPHP 3.0 (`spc`), `craft.yml`, parallel downloads, and `phpmicro`.
- **Cross-Platform**: Supports Linux (`x86_64` / `aarch64`), macOS (`x86_64` / `aarch64`), and Windows (`x64`).
- **Two Packaging Modes**:
  - **Fast Combine**: Reuses an existing `micro.sfx` and packages `webman.phar` into a standalone executable in seconds.
  - **Custom Craft (`--craft`)**: Compiles a custom PHP 8.1–8.6 + extensions `micro.sfx` from `craft.yml`, then combines with `webman.phar`.
- **Zero CWD Pitfalls**: Automatically manages `spc` working directory, `webman build:phar` execution root, and Windows extension filtering (`pcntl`/`posix`/`event`).
- **Build Manifest**: Outputs `build-manifest.json` with SHA-256 hash, size, PHP version, and custom INI directives.

## Requirements

- PHP >= 8.1
- Webman `^1.5.4` or `^2.0`
- `webman/console` `^1.0` or `^2.0`

## Installation

```bash
composer require tinywan/webman-staticphp --dev
```

## Commands

| Command | Description |
| :--- | :--- |
| `php webman staticphp:doctor` | Check PHP, `spc` binary, and `micro.sfx` status (`--download`, `--auto-fix`, `--spc-bin=...`) |
| `php webman staticphp:init` | Generate a Webman-tailored `craft.yml` (`--php-version`, `--extensions`, `--parallel`, `--force`) |
| `php webman staticphp:package` | Package Webman into a single self-contained binary (`--craft`, `--skip-phar`, `--spc-bin=...`, `--output=...`, `-I ...`) |
| `php webman staticphp:init-ci` | Generate a GitHub Actions workflow (`.github/workflows/staticphp-build.yml`) |

## Quickstart (Zero Visual Studio, Zero Docker)

```bash
# 1. Package Webman for the current OS (auto-downloads spc + official prebuilt micro.sfx)
php webman staticphp:package

# 2. Cross-package a Linux x86_64 production binary right from Windows or macOS
php webman staticphp:package --target=linux-x86_64 --prebuilt=common --output=build/webman-linux-x86_64

# 3. Cross-package for Linux ARM64
php webman staticphp:package --target=linux-aarch64 --prebuilt=bulk --output=build/webman-linux-arm64
```

Need custom extensions not included in official prebuilt bundles? Compile locally via `craft.yml`:

```bash
php webman staticphp:doctor --download --auto-fix
php webman staticphp:init
php webman staticphp:package --craft
```

## Configuration

Configuration file: `config/plugin/tinywan/staticphp/app.php`.

## Testing

```bash
composer test
```

## License

MIT © [Tinywan](https://github.com/Tinywan)
