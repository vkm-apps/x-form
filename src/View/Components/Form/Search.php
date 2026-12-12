<?php

namespace VkmApps\XForm\View\Components\Form;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use VkmApps\XForm\Search\ModelSearchProvider;
use VkmApps\XForm\Search\SearchManager;

class Search extends FormElement
{
    /** @var array<int, string> */
    public array $parsedColumns = [];

    public function __construct(
        public ?string $label = null,
        public ?string $model = null,
        public ?string $provider = null,
        public ?string $searchModel = null,
        public string|array|null $searchesFor = null,
        public string $mode = 'select',
        public bool $multiple = false,
        public string $results = 'limit',
        public ?int $limit = null,
        public ?int $debounce = null,
        public ?int $min = null,
        public mixed $value = null,
        public mixed $displayValue = null,
        public array $displayValues = [],
        public array $context = [],
        public ?string $endpoint = null,
        public bool $live = false,
        public bool $navigate = false,
        public ?string $placeholder = null,
        public ?string $icon = null,
        public ?bool $required = false,
        public ?string $tooltip = null,
        public ?string $popover = null,
        public ?string $rule = null,
        public bool $invalid = false,
        public string|bool|null $group = false,
    ) {
        parent::__construct();

        $this->limit = max(1, (int) ($this->limit ?? config('x-form.search.limit', 10)));
        $this->debounce = max(0, (int) ($this->debounce ?? config('x-form.search.debounce', 300)));
        $this->min = max(1, (int) ($this->min ?? config('x-form.search.min_chars', 2)));

        if (! in_array($this->mode, ['select', 'links', 'action'], true)) {
            $this->mode = 'select';
        }

        if (! in_array($this->results, ['limit', 'more', 'paginate'], true)) {
            $this->results = 'limit';
        }

        $this->parsedColumns = $this->normalizeColumns($this->searchesFor);
    }

    /**
     * Build the signed/encrypted token payload for the search endpoint.
     */
    public function searchToken(): string
    {
        if (! $this->provider && ! $this->searchModel) {
            throw new InvalidArgumentException('<x-form.search> requires either a `provider` or `search-model` attribute.');
        }

        /** @var SearchManager $manager */
        $manager = app(SearchManager::class);

        $payload = [
            'results' => $this->results,
            'limit' => $this->limit,
            'min' => $this->min,
            'context' => $this->context,
        ];

        if ($this->provider) {
            $payload['provider'] = $manager->resolveProviderClass($this->provider);
        } else {
            // Fail fast at render time if model or columns violate the allow-list
            app(ModelSearchProvider::class)->configure((string) $this->searchModel, $this->parsedColumns);
            $payload['model'] = $this->searchModel;
            $payload['columns'] = $this->parsedColumns;
        }

        return $manager->createToken($payload);
    }

    /**
     * Resolve the search endpoint URL.
     */
    public function endpointUrl(): string
    {
        if ($this->endpoint) {
            return $this->endpoint;
        }

        $routeName = (string) config('x-form.search.route_name', 'x-form.search');

        return Route::has($routeName) ? route($routeName) : url('/x-form/search');
    }

    /**
     * Resolve preset selection items server-side for edit forms (avoids an extra HTTP round-trip on load).
     *
     * @return array<int, array<string, mixed>>
     */
    public function resolveInitialSelection(mixed $currentValue = null): array
    {
        if ($this->mode !== 'select') {
            return [];
        }

        $val = $currentValue ?? $this->value;
        $values = $this->multiple ? Arr::wrap($val) : ($val !== null && $val !== '' ? [$val] : []);
        $values = array_values(array_filter($values, static fn ($v) => $v !== null && $v !== ''));

        if ($values === []) {
            return [];
        }

        // Manual label overrides
        if (! $this->multiple && $this->displayValue !== null) {
            return [[
                'value' => $values[0],
                'label' => (string) $this->displayValue,
            ]];
        }

        if ($this->multiple && $this->displayValues !== []) {
            return collect($values)->map(fn ($v) => [
                'value' => $v,
                'label' => (string) ($this->displayValues[$v] ?? $v),
            ])->all();
        }

        /** @var SearchManager $manager */
        $manager = app(SearchManager::class);
        $provider = $this->provider
            ? app($manager->resolveProviderClass($this->provider))
            : app(ModelSearchProvider::class)->configure((string) $this->searchModel, $this->parsedColumns);

        $request = request();
        if (! $provider->authorize($request)) {
            return [];
        }

        return $provider->resolveValues($request, $values, $this->context);
    }

    /**
     * @return array<int, string>
     */
    protected function normalizeColumns(string|array|null $columns): array
    {
        if ($columns === null || $columns === '') {
            return [];
        }

        $list = is_string($columns) ? explode(',', $columns) : $columns;

        return array_values(array_filter(array_map(
            static fn ($item) => trim((string) $item),
            $list
        )));
    }

    public function render(): View|Closure|string
    {
        return view('x-form::search');
    }
}
