<?php

/**
 * @desc StaticPHP 命令行注入配置
 * @author Tinywan(ShaoBo Wan)
 */

declare(strict_types=1);

return [
    Tinywan\StaticPHP\Commands\DoctorCommand::class,
    Tinywan\StaticPHP\Commands\InitCommand::class,
    Tinywan\StaticPHP\Commands\PackageCommand::class,
    Tinywan\StaticPHP\Commands\InitCiCommand::class,
];
