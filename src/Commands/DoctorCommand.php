<?php

/**
 * @desc 检查 StaticPHP 3.0 构建环境与 spc 二进制状态
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

namespace Tinywan\StaticPHP\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Tinywan\StaticPHP\Builder\PlatformDetector;
use Tinywan\StaticPHP\Builder\PluginConfig;
use Tinywan\StaticPHP\Builder\SpcManager;

class DoctorCommand extends Command
{
    protected static $defaultName = 'staticphp:doctor';
    protected static $defaultDescription = 'Check PHP, StaticPHP (spc) binary, and build prerequisites';

    public function __construct(
        private readonly ?string $projectRoot = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('staticphp:doctor')
            ->setDescription('Check PHP, StaticPHP (spc) binary, and build prerequisites')
            ->addOption('download', null, InputOption::VALUE_NONE, 'Download pinned spc binary if missing')
            ->addOption('auto-fix', null, InputOption::VALUE_NONE, 'Run `spc doctor --auto-fix` after checking binary')
            ->addOption('spc-bin', null, InputOption::VALUE_REQUIRED, 'Override path to existing spc binary');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $override = [];
        $spcBin = (string) $input->getOption('spc-bin');
        if ($spcBin !== '') {
            $override['spc']['binary'] = $spcBin;
        }

        $config = PluginConfig::fromProject($this->projectRoot, $override !== [] ? $override : null);
        $platform = new PlatformDetector();
        $spc = new SpcManager($config, $platform);

        $output->writeln('<info>StaticPHP Doctor</info>');
        $output->writeln(sprintf('  OS / Arch       : %s / %s', $platform->os(), $platform->arch()));
        $output->writeln(sprintf('  Host PHP        : %s (%s)', PHP_VERSION, PHP_BINARY));
        $output->writeln(sprintf('  Project Root    : %s', $config->projectRoot()));
        $output->writeln(sprintf('  SPC Work Dir    : %s', $spc->workDir()));
        $output->writeln(sprintf('  SPC Binary      : %s', $spc->binaryPath()));

        if ($input->getOption('download') === true && !$spc->hasBinary()) {
            $spc->ensureBinary(false, static fn(string $msg) => $output->writeln("<comment>  {$msg}</comment>"));
        }

        if ($spc->hasBinary()) {
            $version = $spc->detectVersion() ?? 'unknown';
            $output->writeln(sprintf('  SPC Status      : <info>OK (%s)</info>', $version));
        } else {
            $output->writeln('  SPC Status      : <comment>NOT FOUND (run with --download to install)</comment>');
        }

        if ($spc->hasMicroSfx()) {
            $output->writeln(sprintf('  micro.sfx       : <info>READY (%s)</info>', $spc->microSfxPath()));
        } else {
            $output->writeln(sprintf('  micro.sfx       : <comment>MISSING (%s)</comment>', $spc->microSfxPath()));
        }

        if ($input->getOption('auto-fix')) {
            if (!$spc->hasBinary()) {
                $spc->ensureBinary(false, static fn(string $msg) => $output->writeln("<comment>  {$msg}</comment>"));
            }
            $output->writeln('<info>Running `spc doctor --auto-fix`...</info>');
            $process = $spc->createProcess(['doctor', '--auto-fix', '--no-interaction'], 600);
            $process->run(static function (string $type, string $buffer) use ($output): void {
                $output->write($buffer);
            });
            if (!$process->isSuccessful()) {
                $output->writeln('<error>spc doctor --auto-fix failed.</error>');
                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
