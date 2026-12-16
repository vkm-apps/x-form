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
     * Append ':raw' to skip accent/case normalization, e.g. 'email:exact:raw'.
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
     * @return array{value: mixed, label: string, sublabel?: ?string, url?: ?string, image?: ?string, trailing?: string|array{text: string, type?: string, color?: string}|null, meta?: array<string, mixed>}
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
            $items = collect($paginator->items())->map(fn (Model $row) => $this->sanitizeItem($this->map($row)))->values()->all();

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
            'items' => $sliced->map(fn (Model $row) => $this->sanitizeItem($this->map($row)))->values()->all(),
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
        $clean = array_values(array_filter(
            array_slice($values, 0, 100),
            static fn ($v) => (is_string($v) || is_int($v)) && $v !== '' && mb_strlen((string) $v) <= 191
        ));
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
            ->map(fn (Model $row) => $this->sanitizeItem($this->map($row)))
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

        $grammar = $query->getQuery()->getGrammar();
        $driver = $query->getQuery()->getConnection()->getDriverName();
        $collation = $this->searchCollation($driver);
        $escape = $driver === 'sqlite' ? " ESCAPE '\\'" : '';

        foreach ($words as $word) {
            $folded = $this->fold($word);
            $escapedRaw = $this->escapeLike($word);
            $escapedFolded = $this->escapeLike($folded);

            $query->where(function (Builder $sub) use ($specs, $word, $folded, $escapedRaw, $escapedFolded, $grammar, $collation, $escape) {
                foreach ($specs as [$column, $mode, $raw]) {
                    $wrapped = $grammar->wrap($column);
                    // Normalized: accent/case-insensitive. Raw (opt-out): untouched value.
                    $needle = $raw ? $word : $folded;
                    $like = $raw ? $escapedRaw : $escapedFolded;
                    $lhs = (! $raw && $collation) ? "{$wrapped} COLLATE {$collation}" : $wrapped;

                    // All user input is bound as a parameter; only validated identifiers are interpolated.
                    match ($mode) {
                        'exact' => $sub->orWhereRaw("{$lhs} = ?", [$needle]),
                        'prefix' => $sub->orWhereRaw("{$lhs} LIKE ?{$escape}", [$like . '%']),
                        default => $sub->orWhereRaw("{$lhs} LIKE ?{$escape}", ['%' . $like . '%']),
                    };
                }
            });
        }
    }

    /**
     * Accent- and case-insensitive collation used for normalized matching (MySQL/MariaDB).
     * utf8mb4_unicode_ci treats Βασίλης = βασιλησ = ΒΑΣΙΛΗΣ and works on both MySQL and MariaDB.
     */
    protected function searchCollation(string $driver): ?string
    {
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return null;
        }

        $collation = config('x-form.search.collation', 'utf8mb4_unicode_ci');

        // Identifier-safe check since the collation is interpolated into SQL.
        return is_string($collation) && preg_match('/^[a-z0-9_]+$/i', $collation) ? $collation : null;
    }

    /**
     * Fold text for language-agnostic matching: Unicode NFD, strip diacritics,
     * lowercase, and unify Greek final sigma.
     */
    protected function fold(string $value): string
    {
        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($value, \Normalizer::FORM_D);
            $value = is_string($normalized) ? $normalized : $value;
        }

        $value = preg_replace('/\p{Mn}+/u', '', $value) ?? $value;
        $value = mb_strtolower($value, 'UTF-8');

        return str_replace('ς', 'σ', $value);
    }

    /**
     * Whitelist and sanitize a mapped item before it is sent to the browser.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected function sanitizeItem(array $item): array
    {
        $out = [
            'value' => is_scalar($item['value'] ?? null) ? $item['value'] : null,
            'label' => (string) ($item['label'] ?? ''),
            'sublabel' => isset($item['sublabel']) ? (string) $item['sublabel'] : null,
            'url' => $this->safeUrl($item['url'] ?? null),
            'image' => $this->safeUrl($item['image'] ?? null, allowData: true),
            'trailing' => $this->normalizeTrailing($item['trailing'] ?? null),
            'meta' => is_array($item['meta'] ?? null) ? $item['meta'] : [],
        ];

        return $out;
    }

    /**
     * Only allow http(s), root-relative and (optionally) raster data: URLs.
     */
    protected function safeUrl(mixed $url, bool $allowData = false): ?string
    {
        if (! is_string($url) || ($url = trim($url)) === '' || mb_strlen($url) > 2048) {
            return null;
        }

        // Strip control chars / whitespace tricks (e.g. "java\tscript:").
        if (preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return null;
        }

        if (preg_match('#^/(?!/)#', $url)) {
            return $url;
        }

        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }

        if ($allowData && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[A-Za-z0-9+/=]+$#i', $url)) {
            return $url;
        }

        return null;
    }

    /**
     * @return array{text: string, badge: bool, color: string}|null
     */
    protected function normalizeTrailing(mixed $trailing): ?array
    {
        if (is_string($trailing) || is_numeric($trailing)) {
            $text = (string) $trailing;
            $badge = false;
            $color = 'gray';
        } elseif (is_array($trailing) && isset($trailing['text'])) {
            $text = (string) $trailing['text'];
            $badge = ($trailing['type'] ?? 'text') === 'badge';
            $color = in_array($trailing['color'] ?? null, ['gray', 'green', 'red', 'yellow', 'blue', 'purple'], true)
                ? $trailing['color'] : 'gray';
        } else {
            return null;
        }

        return $text === '' ? null : ['text' => mb_substr($text, 0, 60), 'badge' => $badge, 'color' => $color];
    }

    /**
     * Parse ['id:prefix', 'code:exact', 'name'] into [[column, mode], ...].
     *
     * @param  array<int, string>  $columns
     * @return array<int, array{0: string, 1: string, 2: bool}>
     */
    protected function parseSearchableSpecs(array $columns): array
    {
        $parsed = [];
        foreach ($columns as $spec) {
            // Format: column[:mode[:raw]] — ':raw' opts out of accent/case normalization.
            $parts = explode(':', trim($spec), 3);
            $col = trim($parts[0]);
            $mode = isset($parts[1]) ? strtolower(trim($parts[1])) : 'contains';
            $raw = (isset($parts[2]) && strtolower(trim($parts[2])) === 'raw')
                // Key columns are numeric/binary: COLLATE would error, and folding is meaningless.
                || (bool) preg_match('/(^|\.)(id|uuid|ulid)$|_id$/i', $col);

            if ($col === '' || ! preg_match('/^[a-zA-Z0-9_.]+$/', $col)) {
                continue;
            }

            if (! in_array($mode, ['contains', 'prefix', 'exact'], true)) {
                $mode = 'contains';
            }

            $parsed[] = [$col, $mode, $raw];
        }

        return $parsed;
    }

    protected function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }
}
