<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Symfony\Component\Process\Process;

class PluginMarketplaceClient
{
    private const PACKAGIST_SEARCH = 'https://packagist.org/search.json';

    public function __construct(
        private ?string $composerBinary = null,
    ) {
        $this->composerBinary ??= config('fastpanel.plugin_marketplace.composer_binary');
        $this->composerBinary ??= $this->findComposer();
    }

    public function search(string $term, int $page = 1, int $perPage = 15): array
    {
        $url = self::PACKAGIST_SEARCH.'?'.http_build_query([
            'q' => $term.' type:fastpanel-plugin',
            'page' => $page,
            'per_page' => $perPage,
        ]);

        $context = stream_context_create(['http' => ['timeout' => 10]]);
        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            return ['results' => [], 'total' => 0];
        }

        $data = json_decode($response, true);

        return [
            'results' => array_map(fn ($p) => [
                'name' => $p['name'] ?? '',
                'description' => $p['description'] ?? '',
                'version' => $p['version'] ?? '',
                'repository' => $p['repository'] ?? '',
                'downloads' => $p['downloads'] ?? 0,
                'favers' => $p['favers'] ?? 0,
            ], $data['results'] ?? []),
            'total' => $data['total'] ?? 0,
        ];
    }

    public function install(string $package): array
    {
        return $this->runComposer('require', $package);
    }

    public function remove(string $package): array
    {
        return $this->runComposer('remove', $package);
    }

    public function update(string $package): array
    {
        return $this->runComposer('update', $package);
    }

    private function runComposer(string $command, string $package): array
    {
        if (! $this->isValidPackageName($package)) {
            return ['success' => false, 'output' => 'Invalid Composer package name.'];
        }

        if ($this->composerBinary === null) {
            return ['success' => false, 'output' => 'Composer binary not found.'];
        }

        $process = new Process([$this->composerBinary, $command, $package], base_path());
        $process->setTimeout(300);
        $process->run();

        return [
            'success' => $process->isSuccessful(),
            'output' => $process->getOutput().$process->getErrorOutput(),
            'exit_code' => $process->getExitCode(),
        ];
    }

    private function isValidPackageName(string $package): bool
    {
        return preg_match('~\A[a-z0-9]+(?:[_.-][a-z0-9]+)*/[a-z0-9]+(?:(?:[_.]|-{1,2})[a-z0-9]+)*\z~', $package) === 1;
    }

    private function findComposer(): ?string
    {
        $candidates = [
            'composer',
            'composer.phar',
            'composer.bat',
        ];

        foreach ($candidates as $name) {
            $process = new Process([$name, '--version']);
            $process->run();
            if ($process->isSuccessful()) {
                return $name;
            }
        }

        $global = getenv('COMPOSER_HOME') ?: ($_SERVER['COMPOSER_HOME'] ?? null);
        if ($global) {
            $path = $global.'/vendor/bin/composer';
            if (file_exists($path)) {
                return $path;
            }
        }

        // Check common locations
        $locations = [
            '/usr/local/bin/composer',
            '/usr/bin/composer',
            '/usr/local/bin/composer.phar',
        ];

        // Windows
        if (DIRECTORY_SEPARATOR === '\\') {
            $locations = array_merge($locations, [
                'C:\\ProgramData\\ComposerSetup\\bin\\composer.bat',
                'C:\\Program Files\\Composer\\composer.bat',
            ]);
        }

        foreach ($locations as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }
}
