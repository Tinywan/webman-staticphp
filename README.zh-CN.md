<div align="center">

# Webman StaticPHP 构建插件

**基于 StaticPHP 3.0，将 Webman 应用打包成零依赖、跨平台的单文件可执行程序**

<p align="center">
  <img src="https://img.shields.io/badge/PHP-%3E%3D8.1-8892BF.svg?style=flat-square&logo=php" alt="PHP Version">
  <img src="https://img.shields.io/badge/Webman-Plugin-2F80ED.svg?style=flat-square" alt="Webman Plugin">
  <img src="https://img.shields.io/badge/StaticPHP-3.0-2E9E5B.svg?style=flat-square" alt="StaticPHP 3.0">
  <img src="https://img.shields.io/badge/Cross--Platform-Linux%20%7C%20macOS%20%7C%20Windows-2496ED.svg?style=flat-square" alt="Cross Platform">
  <img src="https://img.shields.io/badge/License-MIT-2E9E5B.svg?style=flat-square" alt="MIT License">
</p>

[English](README.md) | [中文](README.zh-CN.md)

</div>

## 📖 简介

`tinywan/webman-staticphp` 是面向 Webman 的 [StaticPHP 3.0](https://static-php.dev) 单文件构建与打包插件。它自动衔接 `webman build:phar`、固定版本 `spc` 管理、官方预构建 `micro.sfx`（含 SHA-256 校验与缓存）或 `craft.yml` 自定义编译，并输出独立的单文件可执行程序与 `build-manifest.json` 构建清单。

在默认预构建模式下，**宿主机无需安装 Visual Studio C++、GCC 或 Docker**——哪怕在 Windows 上，也能 10 秒直接打包出可在 Linux `x86_64` / `aarch64` 生产服务器运行的单文件 Webman！

## 🚀 快速开始

### 1. 安装插件

在 Webman 项目根目录执行：

```bash
composer require tinywan/webman-staticphp --dev
```

### 2. 检查环境

查看宿主机 PHP、固定版本 `spc` 二进制与 `micro.sfx` 状态：

```bash
php webman staticphp:doctor
```

### 3. 构建打包

```bash
# 默认预构建模式：自动下载 spc 与官方 micro.sfx（免 Visual Studio、免 Docker，10 秒出包）
php webman staticphp:package

# 在 Windows / macOS 上直接跨平台打出 Linux x86_64 生产包
php webman staticphp:package --target=linux-x86_64 --prebuilt=common --output=build/webman-linux-x86_64

# 打出 Linux ARM64 生产包（启用 56 扩展的 bulk 预设）
php webman staticphp:package --target=linux-aarch64 --prebuilt=bulk --output=build/webman-linux-arm64

# 定制编译模式：按 craft.yml 从源码编译自定义扩展
php webman staticphp:init
php webman staticphp:package --craft
```

### 4. 启动产物

将生成的单文件可执行程序复制到目标服务器（无需安装 PHP 环境）直接启动：

```bash
# Linux / macOS
chmod +x ./webman-linux-x86_64
./webman-linux-x86_64 start -d
./webman-linux-x86_64 status
./webman-linux-x86_64 stop
```

```powershell
# Windows
.\webman-app.exe start
```

## 📦 产物契约

根据构建方式的不同，插件提供两种交付模式：

### 形态 1：预构建跨平台极速单文件（`php webman staticphp:package`）

自动拉取 StaticPHP 3.0 官方预构建 `micro.sfx`（自动校验 `.sha256` 并缓存至 `runtime/staticphp/prebuilt/`），打包 `webman.phar` 后合并为单文件可执行程序：

```text
build/
├── webman-app              # 独立单文件可执行程序（Windows 为 webman-app.exe，约 14–18MB）
├── webman.phar             # Webman Phar 归档文件
└── build-manifest.json     # 目标平台、SHA-256、体积、PHP 版本与内嵌 php.ini 清单
```

#### 核心优势
* **零编译器、零 Docker**：不需要安装 Visual Studio C++、GCC、Xcode 或 Docker。
* **10 秒跨平台直出**：Windows / macOS 可直接打包 Linux `x86_64` / `aarch64` ELF 生产二进制。
* **官方丰富预设**：内置 `common`（37 扩展）、`bulk`（56 扩展）、`gnu-bulk`、`minimal`、`spc-max`（Windows 50 扩展）、`spc-min`。

#### 极简容器化示例（可选）
```dockerfile
FROM alpine:latest

WORKDIR /app
COPY build/webman-linux-x86_64 /app/webman-app
RUN chmod +x /app/webman-app

EXPOSE 8787
CMD ["./webman-app", "start"]
```

---

### 形态 2：自定义 `craft.yml` 源码编译（`php webman staticphp:package --craft`）

当业务需要官方预构建之外的冷门扩展时，基于 `craft.yml` 调用 StaticPHP 3.0 `spc craft` 从源码编译定制 PHP 8.1–8.6（支持原生与 Zig 交叉编译工具链），再合并 `webman.phar`：

```text
runtime/staticphp/
├── spc / spc.exe           # 固定版本 StaticPHP 3.0 二进制
├── craft.yml               # 声明式 PHP 版本、扩展、SAPI 与并行下载配置
└── buildroot/bin/
    ├── php / php.exe       # 自定义编译的静态 PHP CLI
    └── micro.sfx           # 自定义编译的 phpmicro 运行头
```

#### 核心优势
* **扩展完全可控**：按需裁剪或增加任意 StaticPHP 支持的扩展，抢先支持 PHP 8.6。
* **跨平台安全**：Windows 生成 `craft.yml` 时自动剔除 Unix 专属扩展（`pcntl`、`posix`、`event` 等）。
* **可复现构建**：配合 `php webman staticphp:init-ci` 一键生成 GitHub Actions 自动化发布流。

---

## 🛠️ 命令

| 命令 | 说明 |
| --- | --- |
| `php webman staticphp:package` | 使用预构建（或本地）`micro.sfx` 一键打包 Webman 单文件 |
| `php webman staticphp:package --target=linux-x86_64` | 跨平台打包 Linux `x86_64` 单文件生产二进制 |
| `php webman staticphp:package --prebuilt=bulk` | 指定官方预构建扩展预设（`common`、`bulk`、`spc-max` 等） |
| `php webman staticphp:package --craft` | 先按 `craft.yml` 编译自定义 `micro.sfx` 再打包 |
| `php webman staticphp:package --skip-phar` | 跳过 `build:phar`，直接复用已有 `build/webman.phar` |
| `php webman staticphp:package --output=... -I ...` | 自定义输出路径并内嵌额外的 `php.ini` 参数 |
| `php webman staticphp:doctor` | 检查 PHP、`spc` 二进制（`--download`、`--auto-fix`）与 `micro.sfx` 状态 |
| `php webman staticphp:init` | 生成 Webman 专用 `craft.yml`（`--php-version`、`--extensions`、`--parallel`、`--force`） |
| `php webman staticphp:init-ci` | 生成 GitHub Actions 自动化构建工作流（`.github/workflows/staticphp-build.yml`） |

## ⚙️ 配置

安装插件后，配置文件位于 `config/plugin/tinywan/staticphp/app.php`：

```php
return [
    'enable' => true,
    'spc' => [
        'version' => '3.0.0',
        'work_dir' => 'runtime/staticphp',
        'binary' => '',
        'download_base_url' => 'https://dl.static-php.dev/v3/spc-bin',
        'parallel' => 10,
    ],
    'prebuilt' => [
        'base_url' => 'https://dl.static-php.dev/v3/php-bin',
        'preset' => 'auto',
        'target' => 'auto',
    ],
    'craft' => [
        'php_version' => '8.5',
        'sapi' => ['cli', 'micro'],
        'extensions' => ['bcmath', 'ctype', 'curl', 'event', 'mbstring', 'opcache', 'openssl', 'pcntl', 'pdo', 'pdo_mysql', 'phar', 'posix', 'redis', 'sockets', 'zlib'],
        'windows_extensions' => ['bcmath', 'ctype', 'filter', 'mbstring', 'phar', 'session', 'tokenizer', 'zlib'],
    ],
    'build' => [
        'output_dir' => 'build',
        'output_name' => 'webman-app',
        'phar_path' => 'build/webman.phar',
        'custom_ini' => [
            'memory_limit=256M',
        ],
        'micro_sfx' => '',
    ],
];
```

CLI 参数（`--spc-bin`、`--target`、`--prebuilt`、`--php-version`、`--output`、`-I`）优先级高于 `app.php` 配置。

## 🎯 适用边界

- **宿主机 PHP**：`>= 8.1`（兼容 Webman `^1.5.4` / `^2.0`）。
- **支持目标平台**：`linux-x86_64`、`linux-aarch64`、`macos-aarch64`、`macos-x86_64`、`windows-x64`。
- **Windows 运行说明**：Windows 平台不支持 `pcntl`/`posix`，Webman 仅单进程前台运行；多进程守护模式（`start -d`）请打包 `linux-x86_64` 或 `linux-aarch64` 目标部署至 Linux 服务器。

## 🧪 质量与测试

项目使用 [Pest](https://pestphp.com) 编写测试，使用 [Mago](https://github.com/carthage-software/mago) 进行格式化、lint 和静态分析：

```bash
composer format:check
composer format
composer lint
composer analyse
composer test
composer check
```

## 🗺️ 相关文档

- [StaticPHP 3.0 官方文档](https://static-php.dev)
- [StaticPHP GitHub 仓库](https://github.com/crazywhalecc/static-php-cli)
- [Webman 官方文档](https://www.workerman.net/doc/webman/)
- [问题反馈](https://github.com/Tinywan/webman-staticphp/issues)
- [Tinywan](https://github.com/Tinywan)

## License

MIT © [Tinywan](https://github.com/Tinywan)
