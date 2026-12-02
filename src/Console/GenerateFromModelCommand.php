<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;
use Panelume\Support\AiLabelEnhancer;
use Panelume\Support\LabelDictionary;
use Panelume\Support\ModelAnalyzer;
use Panelume\Support\ResourceGenerator;

class GenerateFromModelCommand extends Command
{
    protected $signature = 'panelume:from-model
        {model : The Eloquent model class (e.g., App\\Models\\User)}
        {--force : Overwrite existing file}
        {--format=php : Output format: php or yaml (declarative, no PHP resource class)}
        {--ai : Enhance with AI-powered labels and help text}
        {--policy : Also generate an authorization policy for the model}';

    protected $description = 'Generate a Panelume resource from an Eloquent model';

    public function handle(
        ModelAnalyzer $analyzer,
        ResourceGenerator $generator,
        LabelDictionary $labelDictionary,
        AiLabelEnhancer $aiLabelEnhancer,
    ): int {
        $modelInput = (string) $this->argument('model');
        $modelClass = $this->resolveModelClass($modelInput);

        if ($modelClass === null) {
            $attempted = implode('], [', $this->modelClassCandidates($modelInput));
            $this->error("Model class [{$modelInput}] not found. Tried [{$attempted}].");

            return self::FAILURE;
        }

        $analysis = $analyzer->analyze($modelClass);

        if ($this->option('ai')) {
            $labelEnhancerEnabled = config('fastpanel.ai.label_enhancer.enabled', false);

            if ($labelEnhancerEnabled) {
                if ($aiLabelEnhancer->isAvailable()) {
                    $analysis = $aiLabelEnhancer->enhance($analysis);
                    $this->info('AI label enhancement applied.');
                } else {
                    $analysis = $labelDictionary->enhance($analysis);
                    $this->warn('AI label enhancement requested but no configured driver credentials were found. Falling back to LabelDictionary.');
                }
            } else {
                if ($labelDictionary->isAvailable()) {
                    $analysis = $labelDictionary->enhance($analysis);
                    $this->info('LabelDictionary enhancement applied.');
                } else {
                    $this->warn('AI enhancement requested but LabelDictionary is unavailable. Set FASTPANEL_AI_KEY or enable FASTPANEL_AI_LABEL_ENHANCER with provider credentials.');
                }
            }
        }

        $format = strtolower((string) $this->option('format'));

        if (! in_array($format, ['php', 'yaml'], true)) {
            $this->error("Unknown format [{$format}]. Supported: php, yaml.");

            return self::FAILURE;
        }

        $shortName = class_basename($modelClass);

        if ($format === 'yaml') {
            $result = $this->writeYamlResource($modelClass, $analysis, $generator, $shortName);
            if ($result === self::SUCCESS && $this->option('policy')) {
                $this->generatePolicy($modelClass, $analysis);
            }

            return $result;
        }

        $code = $generator->generate($modelClass, $analysis);

        $path = app_path("Panelume/Resources/{$shortName}Resource.php");

        if (file_exists($path) && !$this->option('force')) {
            $this->warn("Resource already exists at [{$path}]. Use --force to overwrite.");

            return self::FAILURE;
        }

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $code);

        $this->info("Resource created at [{$path}].");

        if ($this->option('policy')) {
            $this->generatePolicy($modelClass, $analysis);
        }

        return self::SUCCESS;
    }

    private function writeYamlResource(
        string $modelClass,
        array $analysis,
        ResourceGenerator $generator,
        string $shortName,
    ): int {
        $path = app_path("Panelume/Resources/{$shortName}Resource.yaml");

        if (file_exists($path) && ! $this->option('force')) {
            $this->warn("Resource already exists at [{$path}]. Use --force to overwrite.");

            return self::FAILURE;
        }

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $generator->generateYaml($modelClass, $analysis));

        $this->info("Declarative YAML resource created at [{$path}].");
        $this->line('It is auto-discovered on boot — no registration needed.');

        return self::SUCCESS;
    }

    private function resolveModelClass(string $modelClass): ?string
    {
        foreach ($this->modelClassCandidates($modelClass) as $candidate) {
            if (class_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return list<class-string|string>
     */
    private function modelClassCandidates(string $modelClass): array
    {
        $modelClass = trim($modelClass, '\\');
        $candidates = [$modelClass];

        if (!str_contains($modelClass, '\\')) {
            array_unshift($candidates, trim(app()->getNamespace(), '\\').'\\Models\\'.$modelClass);
        }

        return array_values(array_unique($candidates));
    }

    protected function generatePolicy(string $modelClass, array $analysis): void
    {
        $shortName = class_basename($modelClass);
        $fullNamespace = trim(app()->getNamespace(), '\\');
        $policyPath = app_path("Policies/{$shortName}Policy.php");
        $modelVariable = lcfirst($shortName);

        if (file_exists($policyPath) && !$this->option('force')) {
            $this->warn("Policy already exists at [{$policyPath}]. Use --force to overwrite.");

            return;
        }

        if (!is_dir(app_path('Policies'))) {
            mkdir(app_path('Policies'), 0755, true);
        }

        $hasSoftDeletes = in_array('Illuminate\Database\Eloquent\SoftDeletes', $analysis['traits'] ?? []);
        $stub = $this->buildPolicyStub($fullNamespace, $modelClass, $shortName, $modelVariable, $hasSoftDeletes);

        file_put_contents($policyPath, $stub);

        $this->info("Policy created at [{$policyPath}].");
        $this->warn('The generated policy denies access until you define your authorization rules.');
    }

    protected function buildPolicyStub(
        string $namespace,
        string $modelClass,
        string $shortName,
        string $modelVariable,
        bool $hasSoftDeletes
    ): string {
        $authenticatableClass = "{$namespace}\\Models\\User";

        // When generating for the User model itself, the model parameter would
        // collide with the authenticated-user parameter (User $user, User $user).
        if ($modelVariable === 'user') {
            $modelVariable = 'model';
        }

        $imports = $modelClass === $authenticatableClass
            ? "use {$authenticatableClass};"
            : "use {$authenticatableClass};\n        use {$modelClass};";

        $stub = <<<PHP
        <?php

        namespace {$namespace}\Policies;

        {$imports}
        use Illuminate\Auth\Access\HandlesAuthorization;

        class {$shortName}Policy
        {
            use HandlesAuthorization;

            /**
             * Determine whether the user can view any models.
             */
            public function viewAny(User \$user): bool
            {
                return false;
            }

            /**
             * Determine whether the user can view the model.
             */
            public function view(User \$user, {$shortName} \${$modelVariable}): bool
            {
                return false;
            }

            /**
             * Determine whether the user can create models.
             */
            public function create(User \$user): bool
            {
                return false;
            }

            /**
             * Determine whether the user can update the model.
             */
            public function update(User \$user, {$shortName} \${$modelVariable}): bool
            {
                return false;
            }

            /**
             * Determine whether the user can delete the model.
             */
            public function delete(User \$user, {$shortName} \${$modelVariable}): bool
            {
                return false;
            }

        PHP;

        if ($hasSoftDeletes) {
            $stub .= <<<PHP

            /**
             * Determine whether the user can restore the model.
             */
            public function restore(User \$user, {$shortName} \${$modelVariable}): bool
            {
                return false;
            }

            /**
             * Determine whether the user can permanently delete the model.
             */
            public function forceDelete(User \$user, {$shortName} \${$modelVariable}): bool
            {
                return false;
            }

            PHP;
        }

        $stub .= "}\n";

        return $stub;
    }
}
