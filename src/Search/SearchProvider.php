<?php

namespace VkmApps\XForm\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class SearchProvider
{
    /**
     * Optional server-side cache TTL in seconds. Null disables server caching.
     */
    public ?int $cacheTtl = null;

    /**
     * Authorize whether the current request may execute this search.
     */
    public function authorize(Request $request): bool
    {
        return true;
    }

    /**
     * Build the base Eloquent query (apply tenant scopes, active filters, etc.).
     */
    abstract public function query(Request $request, array $context = []): Builder;

    /**
     * Searchable columns with optional match mode suffix:
     * ['id:prefix', 'code:exact', 'name:contains'] (plain 'name' defaults to 'contains').
     *
     * @return array<int, string>
     */
    abstract public function searchable(): array;

    /**
     * Layer 2: Columns to SELECT from the database. Return null to leave query() untouched.
     *
     * @return array<int, string>|null
     */
    public function select(): ?array
    {
        return null;
    }

    /**
     * Optional hook to override search filtering (e.g. Laravel Scout or full-text search).
     * Return null to fall back to the built-in multi-word LIKE/exact matcher.
     */
    public function searchUsing(Builder $query, string $term, array $context = []): ?Builder
    {
        return null;
    }

    /**
     * Layer 3: Map an Eloquent model into the public JSON result item.
     *
     * @return array{value: mixed, label: string, sublabel?: ?string, url?: ?string, meta?: array<string, mixed>}
     */
    abstract public function map(Model $record): array;

    /**
     * Scope key for server-side caching so results never leak across users or tenants.
     */
    public function cacheKeyScope(Request $request, array $context = []): string
    {
        $userId = $request->user()?->getAuthIdentifier() ?? 'guest';

        return 'u:' . $userId . ':c:' . md5(json_encode($context));
    }

    /**
     * Execute a search query and return normalized pagination/results data.
     */
    public function execute(
        Request $request,
        string $term,
        int $limit,
        int $offset,
        string $resultsMode,
        array $context = []
    ): array {
        $query = $this->query($request, $context);

        if ($select = $this->select()) {
            $query->select($select);
        }

        $customQuery = $this->searchUsing($query, $term, $context);
        if ($customQuery !== null) {
            $query = $customQuery;
        } else {
            $this->applyDefaultSearch($query, $term);
        }

        $limit = max(1, min($limit, 100));
        $offset = max(0, $offset);

        if ($resultsMode === 'paginate') {
            $page = intdiv($offset, $limit) + 1;
            $paginator = $query->paginate($limit, ['*'], 'page', $page);
            $items = collect($paginator->items())->map(fn (Model $row) => $this->map($row))->values()->all();

            return [
                'items' => $items,
                'has_more' => $paginator->hasMorePages(),
                'next_offset' => $paginator->hasMorePages() ? $offset + $limit : null,
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ];
        }

        // 'limit' and 'more' use the limit + 1 trick to avoid COUNT(*) queries.
        $rows = $query->offset($offset)->limit($limit + 1)->get();
        $hasMore = $rows->count() > $limit;
        $sliced = $hasMore ? $rows->slice(0, $limit) : $rows;

        return [
            'items' => $sliced->map(fn (Model $row) => $this->map($row))->values()->all(),
            'has_more' => $hasMore,
            'next_offset' => ($resultsMode === 'more' && $hasMore) ? $offset + $limit : null,
        ];
    }

    /**
     * Resolve preset ID(s) into mapped result items for edit forms.
     *
     * @param  array<int, mixed>  $values
     * @return array<int, array<string, mixed>>
     */
    public function resolveValues(Request $request, array $values, array $context = []): array
    {
        $clean = array_values(array_filter($values, static fn ($v) => $v !== null && $v !== ''));
        if ($clean === []) {
            return [];
        }

        $query = $this->query($request, $context);
        if ($select = $this->select()) {
            $query->select($select);
        }

        $keyName = $query->getModel()->getQualifiedKeyName();

        return $query->whereIn($keyName, $clean)
            ->get()
            ->map(fn (Model $row) => $this->map($row))
            ->values()
            ->all();
    }

    /**
     * Apply multi-word AND + per-column OR matching.
     */
    protected function applyDefaultSearch(Builder $query, string $term): void
    {
        $words = preg_split('/\s+/u', trim($term), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($words === []) {
            return;
        }

        $specs = $this->parseSearchableSpecs($this->searchable());
        if ($specs === []) {
            return;
        }

        foreach ($words as $word) {
            $query->where(function (Builder $sub) use ($specs, $word) {
                foreach ($specs as [$column, $mode]) {
                    $escaped = $this->escapeLike($word);
                    match ($mode) {
                        'exact' => $sub->orWhere($column, '=', $word),
                        'prefix' => $sub->orWhere($column, 'LIKE', $escaped . '%'),
                        default => $sub->orWhere($column, 'LIKE', '%' . $escaped . '%'),
                    };
                }
            });
        }
    }

    /**
     * Parse ['id:prefix', 'code:exact', 'name'] into [[column, mode], ...].
     *
     * @param  array<int, string>  $columns
     * @return array<int, array{0: string, 1: string}>
     */
    protected function parseSearchableSpecs(array $columns): array
    {
        $parsed = [];
        foreach ($columns as $spec) {
            $parts = explode(':', trim($spec), 2);
            $col = trim($parts[0]);
            $mode = isset($parts[1]) ? strtolower(trim($parts[1])) : 'contains';

            if ($col === '' || ! preg_match('/^[a-zA-Z0-9_.]+$/', $col)) {
                continue;
            }

            if (! in_array($mode, ['contains', 'prefix', 'exact'], true)) {
                $mode = 'contains';
            }

            $parsed[] = [$col, $mode];
        }

        return $parsed;
    }

    protected function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }
}
