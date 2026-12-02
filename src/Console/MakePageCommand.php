<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class MakePageCommand extends Command
{
    protected $signature = 'panelume:make-page
        {name : The name of the page class (e.g., ReportsPage)}
        {--view= : The view name to use (e.g., reports.overview)}
        {--force : Overwrite existing page class}';

    protected $description = 'Scaffold a new Panelume Page class';

    private Filesystem $files;

    public function __construct(Filesystem $files)
    {
        parent::__construct();
        $this->files = $files;
    }

    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));
        if ($name === '') {
            $this->error('Page name is required.');

            return self::FAILURE;
        }

        if (!str_ends_with($name, 'Page')) {
            $name .= 'Page';
        }

        $namespace = trim((string) app()->getNamespace(), '\\').'\\Panelume\\Pages';
        $className = $name;
        $targetDir = app_path('Panelume/Pages');
        $targetPath = $targetDir.'/'.$className.'.php';

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        if (is_file($targetPath) && !$this->option('force')) {
            $this->warn("Page already exists at [{$targetPath}]. Use --force to overwrite.");

            return self::FAILURE;
        }

        $stub = $this->buildStub($namespace, $className, (string) ($this->option('view') ?? ''));
        file_put_contents($targetPath, $stub);

        $this->info("Page created at [{$targetPath}].");
        $this->refreshComposerAutoload();

        return self::SUCCESS;
    }

    private function buildStub(string $namespace, string $className, string $view): string
    {
        $stubPath = __DIR__.'/stubs/page.stub';
        $stub = is_file($stubPath) ? file_get_contents($stubPath) : $this->fallbackStub();

        $viewName = $view !== '' ? $view : 'pages.'.strtolower(str_replace('Page', '', $className));

        return str_replace(
            ['{{namespace}}', '{{class}}', '{{view}}'],
            [$namespace, $className, $viewName],
            $stub
        );
    }

    private function fallbackStub(): string
    {
        return <<<'PHP'
        <?php

        namespace {{namespace}};

        use Panelume\Pages\Page;

        class {{class}} extends Page
        {
            public static function defaultView(): string
            {
                return '{{view}}';
            }
        }

        PHP;
    }

    private function refreshComposerAutoload(): void
    {
        $composer = base_path('composer.json');
        if (!is_file($composer)) {
            return;
        }

        $autoload = $this->files->get($composer);
        if (!preg_match('/"autoload"\s*:/', $autoload)) {
            $this->line('  Tip: add the Pages folder to composer.json autoload-dev or autoload to autoload it automatically.');

            return;
        }

        $this->line('  Tip: run "composer dump-autoload" in the host application to register the new class.');
    }
}
