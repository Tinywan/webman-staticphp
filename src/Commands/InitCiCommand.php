<?php

/**
 * @desc 生成 GitHub Actions 跨平台 StaticPHP 3.0 构建流水线
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

namespace Tinywan\StaticPHP\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Tinywan\StaticPHP\Builder\PluginConfig;

class InitCiCommand extends Command
{
    protected static $defaultName = 'staticphp:init-ci';
    protected static $defaultDescription = 'Generate GitHub Actions workflow for StaticPHP 3.0 Webman builds';

    public function __construct(
        private readonly ?string $projectRoot = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('staticphp:init-ci')
            ->setDescription('Generate GitHub Actions workflow for StaticPHP 3.0 Webman builds')
            ->addOption('force', 'f', InputOption::VALUE_NONE, 'Overwrite existing workflow file');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $config = PluginConfig::fromProject($this->projectRoot);
        $workflowPath = PluginConfig::joinPath($config->projectRoot(), '.github', 'workflows', 'staticphp-build.yml');

        if (is_file($workflowPath) && !$input->getOption('force')) {
            $output->writeln(
                "<comment>Workflow already exists at {$workflowPath}. Use --force to overwrite.</comment>",
            );
            return self::FAILURE;
        }

        $dir = dirname($workflowPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $spcVersion = $config->spcVersion();
        $phpVersion = $config->phpVersion();
        $outputName = $config->outputName();

        $yaml = <<<YAML
            name: Build StaticPHP Webman Binary

            on:
              workflow_dispatch:
              push:
                tags:
                  - 'v*'

            jobs:
              build-linux:
                runs-on: ubuntu-latest
                steps:
                  - name: Checkout repository
                    uses: actions/checkout@v4

                  - name: Setup PHP {$phpVersion}
                    uses: shivammathur/setup-php@v2
                    with:
                      php-version: '{$phpVersion}'

                  - name: Install Composer dependencies
                    run: composer install --no-dev --optimize-autoloader --no-interaction

                  - name: Download StaticPHP {$spcVersion} & check environment
                    run: php webman staticphp:doctor --download --auto-fix

                  - name: Generate craft.yml & build single-file Webman binary
                    run: |
                      php webman staticphp:init --force
                      php webman staticphp:package --craft --output=build/{$outputName}-linux-x86_64

                  - name: Upload Linux binary artifact
                    uses: actions/upload-artifact@v4
                    with:
                      name: {$outputName}-linux-x86_64
                      path: |
                        build/{$outputName}-linux-x86_64
                        build/build-manifest.json

            YAML;

        file_put_contents($workflowPath, $yaml);
        $output->writeln("<info>Generated GitHub Actions workflow:</info> {$workflowPath}");

        return self::SUCCESS;
    }
}
