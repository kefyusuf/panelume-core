<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class AuthCommand extends Command
{
    protected $signature = 'panelume:auth
        {--fortify : Add Laravel Fortify integration for 2FA support}
        {--views-only : Only publish auth view files}';

    protected $description = 'Scaffold Panelume authentication views and routes';

    private Filesystem $files;

    public function __construct(Filesystem $files)
    {
        parent::__construct();
        $this->files = $files;
    }

    public function handle(): int
    {
        if (!$this->option('fortify')) {
            $this->publishAuth();
        } else {
            $this->publishFortifyAuth();
        }

        $this->info('Panelume authentication scaffolding published successfully.');
        $this->line('You can now access the login page at /admin/login');

        return self::SUCCESS;
    }

    protected function publishAuth(): void
    {
        $this->exportViews();
        $this->exportRoutes();

        if (!$this->option('views-only')) {
            $this->exportControllers();
        }
    }

    protected function publishFortifyAuth(): void
    {
        $this->exportViews();

        $this->info('Fortify mode: only views were published. Configure Fortify separately.');
    }

    protected function exportViews(): void
    {
        $sourcePath = __DIR__.'/../../resources/views/auth';
        $targetPath = resource_path('views/vendor/fastpanel/auth');

        if (!is_dir($targetPath)) {
            $this->files->makeDirectory($targetPath, 0755, true);
        }

        $this->files->copyDirectory($sourcePath, $targetPath);

        $this->info('Auth views published to '.$targetPath);
    }

    protected function exportRoutes(): void
    {
        $sourcePath = __DIR__.'/../../routes/auth.php';
        $targetPath = base_path('routes/fastpanel-auth.php');

        if (!$this->files->exists($targetPath)) {
            $this->files->copy($sourcePath, $targetPath);
            $this->info('Auth routes published to '.$targetPath);
            $this->warn('Remember to require the auth routes in your RouteServiceProvider or web.php:');
            $this->line("    require __DIR__.'/fastpanel-auth.php';");
        } else {
            $this->warn('Auth routes file already exists at '.$targetPath.'. Skipping.');
        }
    }

    protected function exportControllers(): void
    {
        $sourcePath = __DIR__.'/../Http/Controllers/Auth';
        $targetPath = app_path('Http/Controllers/Panelume/Auth');

        if (!is_dir($targetPath)) {
            $this->files->makeDirectory($targetPath, 0755, true);
        }

        foreach ($this->files->files($sourcePath) as $file) {
            $target = $targetPath.'/'.$file->getFilename();
            if (!$this->files->exists($target)) {
                $this->files->copy($file->getPathname(), $target);
            }
        }

        $this->info('Auth controllers published to '.$targetPath);
    }
}
