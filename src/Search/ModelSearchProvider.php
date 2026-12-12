<?php

namespace VkmApps\XForm\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use InvalidArgumentException;
use ReflectionClass;
use VkmApps\XForm\Search\Contracts\SearchableModel;

class ModelSearchProvider extends SearchProvider
{
    /** @var class-string<Model> */
    protected string $modelClass;

    /** @var array<int, string> */
    protected array $columns = [];

    /**
     * Configure the ad-hoc provider and enforce the model's searchable allow-list.
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<int, string>  $requestedColumns
     */
    public function configure(string $modelClass, array $requestedColumns = []): self
    {
        if (! class_exists($modelClass) || ! is_subclass_of($modelClass, Model::class)) {
            throw new InvalidArgumentException("Search model [{$modelClass}] must be a valid Eloquent Model.");
        }

        $allowedSpecs = static::resolveAllowedColumns($modelClass);
        $allowedMap = [];
        foreach ($allowedSpecs as $spec) {
            [$col] = explode(':', trim($spec), 2);
            $allowedMap[trim($col)] = trim($spec);
        }

        if ($requestedColumns === []) {
            $this->modelClass = $modelClass;
            $this->columns = array_values($allowedSpecs);

            return $this;
        }

        $validated = [];
        foreach ($requestedColumns as $spec) {
            $spec = trim($spec);
            if ($spec === '') {
                continue;
            }
            [$col] = explode(':', $spec, 2);
            $col = trim($col);

            if (! array_key_exists($col, $allowedMap)) {
                throw new InvalidArgumentException(
                    "Column [{$col}] is not in [{$modelClass}]'s searchable allow-list."
                );
            }

            $validated[] = str_contains($spec, ':') ? $spec : $allowedMap[$col];
        }

        $this->modelClass = $modelClass;
        $this->columns = $validated;

        return $this;
    }

    /**
     * Resolve the searchable allow-list from SearchableModel or static $searchable.
     *
     * @param  class-string<Model>  $modelClass
     * @return array<int, string>
     */
    public static function resolveAllowedColumns(string $modelClass): array
    {
        if (is_subclass_of($modelClass, SearchableModel::class)) {
            $cols = $modelClass::searchableColumns();
            if ($cols !== []) {
                return $cols;
            }
        }

        $ref = new ReflectionClass($modelClass);
        if ($ref->hasProperty('searchable')) {
            $prop = $ref->getProperty('searchable');
            if ($prop->isStatic() && $prop->isPublic()) {
                $cols = $prop->getValue();
                if (is_array($cols) && $cols !== []) {
                    return $cols;
                }
            }
        }

        throw new InvalidArgumentException(
            "Model [{$modelClass}] must implement SearchableModel or define `public static array \$searchable` for inline <x-form.search>."
        );
    }

    public function query(Request $request, array $context = []): Builder
    {
        return ($this->modelClass)::query();
    }

    public function searchable(): array
    {
        return $this->columns;
    }

    public function map(Model $record): array
    {
        if ($record instanceof SearchableModel) {
            return $record->toSearchResult();
        }

        $label = $record->getAttribute('name')
            ?? $record->getAttribute('title')
            ?? $record->getAttribute('label')
            ?? (string) $record->getKey();

        return [
            'value' => $record->getKey(),
            'label' => (string) $label,
        ];
    }
}
