<?php

/**
 * @desc 生成 StaticPHP 3.0 craft.yml 配置文件
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

namespace Tinywan\StaticPHP\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Tinywan\StaticPHP\Builder\CraftConfigGenerator;
use Tinywan\StaticPHP\Builder\PlatformDetector;
use Tinywan\StaticPHP\Builder\PluginConfig;
use Tinywan\StaticPHP\Builder\SpcManager;

class InitCommand extends Command
{
    protected static $defaultName = 'staticphp:init';
    protected static $defaultDescription = 'Generate StaticPHP 3.0 craft.yml tailored for Webman';

    public function __construct(
        private readonly ?string $projectRoot = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('staticphp:init')
            ->setDescription('Generate StaticPHP 3.0 craft.yml tailored for Webman')
            ->addOption('php-version', null, InputOption::VALUE_REQUIRED, 'Target PHP version (8.1 - 8.6)')
            ->addOption('extensions', null, InputOption::VALUE_REQUIRED, 'Comma-separated PHP extensions')
            ->addOption('parallel', null, InputOption::VALUE_REQUIRED, 'Parallel download concurrency')
            ->addOption('path', null, InputOption::VALUE_REQUIRED, 'Custom path to write craft.yml')
            ->addOption('force', 'f', InputOption::VALUE_NONE, 'Overwrite existing craft.yml');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $config = PluginConfig::fromProject($this->projectRoot);
        $platform = new PlatformDetector();
        $spc = new SpcManager($config, $platform);
        $generator = new CraftConfigGenerator($config, $platform);

        $customPath = (string) $input->getOption('path');
        $targetFile = $customPath !== ''
            ? $config->resolvePath($customPath)
            : PluginConfig::joinPath($spc->workDir(), 'craft.yml');

        if (is_file($targetFile) && !$input->getOption('force')) {
            $output->writeln("<comment>craft.yml already exists at {$targetFile}. Use --force to overwrite.</comment>");
            return self::FAILURE;
        }

        $phpVersion = $input->getOption('php-version');
        $extensionsOption = $input->getOption('extensions');
        $extensionsOverride = is_string($extensionsOption) && trim($extensionsOption) !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $extensionsOption))))
            : null;
        $parallelOption = $input->getOption('parallel');
        $parallel = is_string($parallelOption) && $parallelOption !== '' ? (int) $parallelOption : null;

        $result = $generator->writeTo(
            $targetFile,
            is_string($phpVersion) && $phpVersion !== '' ? $phpVersion : null,
            $extensionsOverride,
            $parallel,
        );

        $output->writeln("<info>Generated craft.yml:</info> {$result['path']}");
        $output->writeln('Extensions: ' . implode(', ', $result['extensions']));
        if ($result['skipped'] !== []) {
            $output->writeln(
                '<comment>Skipped Unix-only extensions on Windows: ' . implode(', ', $result['skipped']) . '</comment>',
            );
        }

        return self::SUCCESS;
    }
}
