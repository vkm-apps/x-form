<?php

namespace VkmApps\XForm\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeSearchProviderCommand extends Command
{
    protected $signature = 'make:search-provider
        {name : The name of the search provider class}
        {--model= : Optional Eloquent model class to scaffold query, searchable, and select columns from}
        {--force : Overwrite the search provider if it already exists}';

    protected $description = 'Create a new X-Form SearchProvider class';

    public function handle(): int
    {
        $rawName = trim((string) $this->argument('name'));
        $className = Str::studly(class_basename(str_replace('\\', '/', $rawName)));

        if ($className === '') {
            $this->components->error('Invalid search provider name.');

            return self::FAILURE;
        }

        $targetPath = app_path("Search/{$className}.php");

        if (File::exists($targetPath) && ! $this->option('force')) {
            $this->components->error("Search provider [{$targetPath}] already exists. Use --force to overwrite.");

            return self::FAILURE;
        }

        [$modelUse, $modelShort, $searchableColumns, $selectColumns, $labelColumn, $sublabelColumn, $keyColumn] = $this->resolveModelMetadata();

        $stub = $this->buildStub(
            className: $className,
            modelUse: $modelUse,
            modelShort: $modelShort,
            searchableColumns: $searchableColumns,
            selectColumns: $selectColumns,
            keyColumn: $keyColumn,
            labelColumn: $labelColumn,
            sublabelColumn: $sublabelColumn,
        );

        File::ensureDirectoryExists(dirname($targetPath));
        File::put($targetPath, $stub);

        $alias = Str::snake(Str::pluralStudly(preg_replace('/(SearchProvider|Search|Provider)$/', '', $className) ?: $className));

        $this->components->info("Search provider [App\\Search\\{$className}] created successfully.");
        $this->newLine();
        $this->line('  Next steps:');
        $this->line("  1. Register the alias in <comment>config/x-form.php</comment> under <comment>'search.providers'</comment>:");
        $this->line("     <info>'{$alias}' => \\App\\Search\\{$className}::class,</info>");
        $this->line('  2. Use it in Blade:');
        $this->line("     <info><x-form.search provider=\"{$alias}\" model=\"".Str::singular($alias)."_id\" /></info>");

        return self::SUCCESS;
    }

    /**
     * @return array{0: string, 1: string, 2: array<int, string>, 3: array<int, string>, 4: string, 5: ?string, 6: string}
     */
    protected function resolveModelMetadata(): array
    {
        $modelOpt = trim((string) ($this->option('model') ?? ''));

        if ($modelOpt === '') {
            return [
                'App\\Models\\Customer',
                'Customer',
                ['id:exact', 'name'],
                ['id', 'name'],
                'name',
                null,
                'id',
            ];
        }

        $modelClass = str_contains($modelOpt, '\\')
            ? ltrim($modelOpt, '\\')
            : 'App\\Models\\' . Str::studly($modelOpt);

        $modelShort = class_basename($modelClass);
        $keyColumn = 'id';
        $searchable = ['id:exact', 'name'];
        $select = ['id', 'name'];
        $labelColumn = 'name';
        $sublabelColumn = null;

        if (class_exists($modelClass) && is_subclass_of($modelClass, Model::class)) {
            /** @var Model $instance */
            $instance = new $modelClass();
            $keyColumn = $instance->getKeyName() ?: 'id';
            $fillable = array_values(array_filter(
                $instance->getFillable(),
                static fn (string $col): bool => ! Str::endsWith($col, ['_id', '_at', 'password', 'token', 'secret'])
            ));

            if ($fillable !== []) {
                $picked = array_slice($fillable, 0, 3);
                $searchable = array_values(array_unique(array_merge(["{$keyColumn}:exact"], $picked)));
                $select = array_values(array_unique(array_merge([$keyColumn], $picked)));
                $labelColumn = $picked[0];
                $sublabelColumn = $picked[1] ?? null;
            } else {
                $searchable = ["{$keyColumn}:exact", 'name'];
                $select = [$keyColumn, 'name'];
            }
        }

        return [
            $modelClass,
            $modelShort,
            $searchable,
            $select,
            $labelColumn,
            $sublabelColumn,
            $keyColumn,
        ];
    }

    /**
     * @param  array<int, string>  $searchableColumns
     * @param  array<int, string>  $selectColumns
     */
    protected function buildStub(
        string $className,
        string $modelUse,
        string $modelShort,
        array $searchableColumns,
        array $selectColumns,
        string $keyColumn,
        string $labelColumn,
        ?string $sublabelColumn,
    ): string {
        $searchableExport = $this->formatPhpList($searchableColumns);
        $selectExport = $this->formatPhpList($selectColumns);
        $sublabelLine = $sublabelColumn
            ? "\n            'sublabel' => \$record->{$sublabelColumn},"
            : '';

        return <<<PHP
<?php

namespace App\Search;

use {$modelUse};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use VkmApps\XForm\Search\SearchProvider;

class {$className} extends SearchProvider
{
    public function authorize(Request \$request): bool
    {
        return \$request->user() !== null;
    }

    public function query(Request \$request, array \$context = []): Builder
    {
        return {$modelShort}::query();
    }

    public function searchable(): array
    {
        return {$searchableExport};
    }

    // Only these columns are loaded. Keep in sync with map().
    public function select(): ?array
    {
        return {$selectExport};
    }

    public function map(Model \$record): array
    {
        return [
            'value' => \$record->{$keyColumn},
            'label' => (string) \$record->{$labelColumn},{$sublabelLine}
        ];
    }
}

PHP;
    }

    /**
     * @param  array<int, string>  $items
     */
    protected function formatPhpList(array $items): string
    {
        $quoted = array_map(static fn (string $v): string => "'" . addslashes($v) . "'", $items);

        return '[' . implode(', ', $quoted) . ']';
    }
}
