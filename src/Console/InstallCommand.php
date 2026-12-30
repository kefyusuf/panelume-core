<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'panelume:install
        {--headless : Install in headless mode (API only, no Blade views)}';

    protected $description = 'Install Panelume and publish assets';

    public function handle(): int
    {
        $status = $this->call('vendor:publish', ['--tag' => 'fastpanel-config']);
        if ($status !== self::SUCCESS) {
            return $status;
        }

        $status = $this->call('vendor:publish', ['--tag' => 'fastpanel-assets', '--force' => true]);
        if ($status !== self::SUCCESS) {
            return $status;
        }

        // Fresh installs need Panelume's tables; skip inside automated test
        // environments where the host suite owns the database lifecycle.
        if (!app()->environment('testing')) {
            $status = $this->call('migrate', ['--force' => true]);
            if ($status !== self::SUCCESS) {
                return $status;
            }
        }

        if (!$this->option('headless')) {
            $this->info('Panelume installed in full-stack mode.');
            $this->line('Next: generate your first resource with php artisan panelume:from-model');
        } else {
            if (!$this->configureHeadlessMode(config_path('fastpanel.php'))) {
                return self::FAILURE;
            }

            $this->info('Panelume installed in headless mode (API only).');
        }

        return self::SUCCESS;
    }

    private function configureHeadlessMode(string $configPath): bool
    {
        if (!is_file($configPath)) {
            $this->error("Panelume config was not found at [{$configPath}].");

            return false;
        }

        $config = file_get_contents($configPath);

        if ($config === false) {
            $this->error("Panelume config at [{$configPath}] could not be read.");

            return false;
        }

        $config = str_replace(
            "'mode' => env('FASTPANEL_MODE', 'full'),",
            "'mode' => env('FASTPANEL_MODE', 'headless'),",
            $config
        );

        $config = preg_replace(
            "/('admin'\\s*=>\\s*\\[[\\s\\S]*?'mode'\\s*=>\\s*)'full'/",
            "$1'headless'",
            $config,
            1
        ) ?? $config;

        // Headless mode registers routes on the headless channel. The admin
        // panel must declare that channel or route inventory validation fails.
        $config = preg_replace(
            "/('admin'\\s*=>\\s*\\[[\\s\\S]*?'channel_guards'\\s*=>\\s*)\\['web'\\s*=>\\s*\\['web'\\]\\]/",
            "$1['headless' => []]",
            $config,
            1
        ) ?? $config;

        if (file_put_contents($configPath, $config) === false) {
            $this->error("Panelume config at [{$configPath}] could not be written.");

            return false;
        }

        return true;
    }
}
