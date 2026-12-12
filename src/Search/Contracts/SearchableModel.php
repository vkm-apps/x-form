<?php

namespace VkmApps\XForm\Search\Contracts;

interface SearchableModel
{
    /**
     * Columns (with optional :prefix, :exact, :contains suffix) allowed for inline <x-form.search>.
     *
     * @return array<int, string>
     */
    public static function searchableColumns(): array;

    /**
     * Transform the model into a public search result payload.
     *
     * @return array{value: mixed, label: string, sublabel?: ?string, url?: ?string, meta?: array<string, mixed>}
     */
    public function toSearchResult(): array;
}
