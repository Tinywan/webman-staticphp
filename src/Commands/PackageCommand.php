<?php

/**
 * @desc 一键构建并打包 Webman 单文件可执行程序（支持免编译预构建与跨平台打包）
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

namespace Tinywan\StaticPHP\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Tinywan\StaticPHP\Builder\CraftConfigGenerator;
use Tinywan\StaticPHP\Builder\MicroCombiner;
use Tinywan\StaticPHP\Builder\PharPackager;
use Tinywan\StaticPHP\Builder\PlatformDetector;
use Tinywan\StaticPHP\Builder\PluginConfig;
use Tinywan\StaticPHP\Builder\PrebuiltMicroManager;
use Tinywan\StaticPHP\Builder\SpcManager;

class PackageCommand extends Command
{
    protected static $defaultName = 'staticphp:package';
    protected static $defaultDescription = 'Build Webman project into a single self-contained binary using StaticPHP 3.0';

    public function __construct(
        private readonly ?string $projectRoot = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('staticphp:package')
            ->setDescription('Build Webman project into a single self-contained binary using StaticPHP 3.0')
            ->addOption(
                'prebuilt',
                null,
                InputOption::VALUE_REQUIRED,
                'Use official prebuilt micro.sfx preset (auto|common|bulk|gnu-bulk|minimal|spc-max|spc-min)',
            )
            ->addOption(
                'target',
                't',
                InputOption::VALUE_REQUIRED,
                'Target platform (auto|linux-x86_64|linux-aarch64|macos-aarch64|macos-x86_64|windows-x64)',
            )
            ->addOption(
                'php-version',
                null,
                InputOption::VALUE_REQUIRED,
                'Target PHP version for prebuilt micro.sfx (e.g. 8.5)',
            )
            ->addOption(
                'craft',
                null,
                InputOption::VALUE_NONE,
                'Compile custom php/micro.sfx locally via `spc craft` instead of using prebuilt',
            )
            ->addOption('skip-phar', null, InputOption::VALUE_NONE, 'Skip `webman build:phar` and reuse existing phar')
            ->addOption(
                'no-download-spc',
                null,
                InputOption::VALUE_NONE,
                'Disable automatic spc binary download when missing',
            )
            ->addOption('spc-bin', null, InputOption::VALUE_REQUIRED, 'Override path to existing spc binary')
            ->addOption(
                'proxy',
                null,
                InputOption::VALUE_REQUIRED,
                'HTTP/SOCKS5 proxy URL (e.g. http://127.0.0.1:7897)',
            )
            ->addOption('output', 'O', InputOption::VALUE_REQUIRED, 'Custom output executable path')
            ->addOption(
                'ini',
                'I',
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                'Additional php.ini directive(s)',
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $override = [];
        $spcBin = (string) $input->getOption('spc-bin');
        if ($spcBin !== '') {
            $override['spc']['binary'] = $spcBin;
        }
        $proxyOption = (string) $input->getOption('proxy');
        if ($proxyOption !== '') {
            $override['spc']['proxy'] = $proxyOption;
        }
        $phpVerOption = (string) $input->getOption('php-version');
        if ($phpVerOption !== '') {
            $override['craft']['php_version'] = $phpVerOption;
        }

        $config = PluginConfig::fromProject($this->projectRoot, $override !== [] ? $override : null);
        $platform = new PlatformDetector();
        $spc = new SpcManager($config, $platform);
        $prebuiltManager = new PrebuiltMicroManager($config, $platform, $spc);

        if (!$spc->hasBinary()) {
            if ($input->getOption('no-download-spc')) {
                $output->writeln('<error>StaticPHP binary (spc) not found at ' . $spc->binaryPath() . '.</error>');
                return self::FAILURE;
            }
            $spc->ensureBinary(false, static fn(string $msg) => $output->writeln("<comment>{$msg}</comment>"));
        }

        $targetOption = (string) $input->getOption('target');
        $resolvedTarget = $prebuiltManager->resolveTarget(
            $targetOption !== '' ? $targetOption : $config->prebuiltTarget(),
        );
        $hostTarget = $prebuiltManager->resolveTarget('auto');
        $prebuiltOption = $input->getOption('prebuilt');
        $useCraft = (bool) $input->getOption('craft');

        $microSfxPath = null;

        if ($useCraft) {
            $craftFile = PluginConfig::joinPath($spc->workDir(), 'craft.yml');
            if (!is_file($craftFile)) {
                $generator = new CraftConfigGenerator($config, $platform);
                $gen = $generator->writeTo($craftFile);
                $output->writeln("<info>Auto-generated craft.yml:</info> {$gen['path']}");
            }

            $output->writeln('<info>Step 1/3: Building PHP & micro.sfx locally via `spc craft`...</info>');
            $craftProcess = $spc->createProcess(['craft', '--no-interaction'], null);
            $craftProcess->run(static function (string $type, string $buffer) use ($output): void {
                $output->write($buffer);
            });
            if (!$craftProcess->isSuccessful()) {
                $output->writeln('<error>`spc craft` failed.</error>');
                return self::FAILURE;
            }
            $microSfxPath = $spc->microSfxPath();
        } else {
            $shouldUsePrebuilt =
                $prebuiltOption !== null && $prebuiltOption !== ''
                || $resolvedTarget !== $hostTarget
                || !$spc->hasMicroSfx();

            if ($shouldUsePrebuilt) {
                $preset = is_string($prebuiltOption) && $prebuiltOption !== ''
                    ? $prebuiltOption
                    : $config->prebuiltPreset();
                $output->writeln("<info>Step 1/3: Preparing official prebuilt micro.sfx ({$resolvedTarget})...</info>");
                $prebuilt = $prebuiltManager->ensureMicroSfx(
                    $preset,
                    $resolvedTarget,
                    $config->phpVersion(),
                    false,
                    static fn(string $msg) => $output->writeln("<comment>  {$msg}</comment>"),
                );
                $microSfxPath = $prebuilt['path'];
                $cacheLabel = $prebuilt['from_cache'] ? 'cached' : $prebuilt['archive'];
                $output->writeln(
                    "<info>Prebuilt micro.sfx ready:</info> {$microSfxPath} ({$prebuilt['preset']} / {$cacheLabel})",
                );
            } else {
                $microSfxPath = $spc->microSfxPath();
                $output->writeln("<info>Step 1/3: Reusing local micro.sfx:</info> {$microSfxPath}");
            }
        }

        $pharPath = $config->pharPath();
        if (!$input->getOption('skip-phar')) {
            $output->writeln('<info>Step 2/3: Packaging webman.phar...</info>');
            $packager = new PharPackager($config);
            $phpBinary = is_file($spc->builtPhpBinaryPath()) ? $spc->builtPhpBinaryPath() : PHP_BINARY;
            $pharPath = $packager->build($phpBinary, static function (string $buffer) use ($output): void {
                $output->write($buffer);
            });
            $output->writeln("<info>Phar ready:</info> {$pharPath}");
        } else {
            $output->writeln("<comment>Skipping build:phar, reusing {$pharPath}</comment>");
        }

        $output->writeln("<info>Step 3/3: Combining webman.phar with micro.sfx ({$resolvedTarget})...</info>");
        $combiner = new MicroCombiner($config, $platform, $spc);
        $customOutput = $input->getOption('output');
        /** @var list<string> $extraIni */
        $extraIni = (array) $input->getOption('ini');

        $result = $combiner->combine(
            $pharPath,
            is_string($customOutput) && $customOutput !== '' ? $customOutput : null,
            $extraIni,
            static function (string $buffer) use ($output): void {
                $output->write($buffer);
            },
            $microSfxPath,
            $resolvedTarget,
        );

        $sizeMb = round($result['size_bytes'] / 1048576, 2);
        $output->writeln('');
        $output->writeln('<info>Single-file Webman binary built successfully!</info>');
        $output->writeln("  Target   : {$resolvedTarget}");
        $output->writeln("  Binary   : {$result['binary']} ({$sizeMb} MB)");
        $output->writeln("  Manifest : {$result['manifest']}");

        return self::SUCCESS;
    }
}
