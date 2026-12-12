<?php

namespace VkmApps\XForm\View\Components\Form;

use Closure;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Contracts\View\View;

class Select extends FormElement
{
    private const ALLOWED_HTML_TAGS = [
        'b', 'strong', 'i', 'em', 'u', 's', 'small', 'mark',
        'br', 'hr', 'span', 'div', 'p', 'ul', 'ol', 'li', 'sub', 'sup',
    ];

    private const ALLOWED_HTML_ATTRS = ['class', 'title', 'aria-label', 'aria-hidden'];

    public function __construct(
        public string $minWidth = 'revert-layer',
        public string $maxHeight = '400px',
        public ?array $list = ['yes' => 1, 'no' => 0],
        public ?string $uuid = null,
        public ?string $name = null,
        public ?string $label = null,
        public string $placeholder = '-',
        public ?string $icon = null,
        public ?string $model = null,
        public ?string $rule = null,
        public ?string $tooltip = null,
        public ?string $popover = null,
        public ?string $confirm = null,
        public ?bool $group = false,
        public bool $groupValue = false,
        public bool $html = false,
        public mixed $value = null,
        public ?bool $required = false,
        public ?bool $searchable = false,
        public ?bool $inline = false,
        public bool $live = false,
        public bool $legacy = false,
    ) {
        parent::__construct();
    }

    public function isGrouped(): bool
    {
        return (bool) $this->group || $this->groupValue;
    }

    /**
     * Normalize flat, grouped, and group-value lists into an ordered array
     * so JavaScript preserves PHP's exact ordering even for numeric values.
     *
     * @return array<int, array<string, mixed>>
     */
    public function normalizedList(): array
    {
        $list = $this->list ?? [];

        if (!$this->isGrouped()) {
            $items = [];
            foreach ($list as $itemLabel => $itemValue) {
                $items[] = $this->buildOption((string) $itemLabel, $itemValue);
            }

            return $items;
        }

        $groups = [];
        foreach ($list as $groupLabel => $groupData) {
            if (!is_array($groupData)) {
                continue;
            }

            $hasValue = $this->groupValue
                && array_key_exists('value', $groupData)
                && $groupData['value'] !== null
                && $groupData['value'] !== '';

            $rawItems = array_key_exists('items', $groupData) && is_array($groupData['items'])
                ? $groupData['items']
                : ($hasValue ? [] : $groupData);

            $items = [];
            foreach ($rawItems as $itemLabel => $itemValue) {
                if (is_array($itemValue)) {
                    continue;
                }
                $items[] = $this->buildOption((string) $itemLabel, $itemValue);
            }

            $formattedLabel = $this->formatLabel((string) $groupLabel);

            $groups[] = [
                'label' => $formattedLabel,
                'value' => $hasValue ? (string) $groupData['value'] : null,
                'selectable' => $hasValue,
                'search' => $this->toSearchText($formattedLabel),
                'items' => $items,
            ];
        }

        return $groups;
    }

    /**
     * @return array{value: string, label: string, search: string}
     */
    protected function buildOption(string $label, mixed $value): array
    {
        $formattedLabel = $this->formatLabel($label);

        return [
            'value' => is_bool($value) ? (string) ((int) $value) : (string) $value,
            'label' => $formattedLabel,
            'search' => $this->toSearchText($formattedLabel),
        ];
    }

    protected function formatLabel(string $label): string
    {
        if (!$this->html) {
            return $label;
        }

        return $this->sanitizeHtml($label);
    }

    public function toSearchText(string $label): string
    {
        if ($this->html) {
            $spaced = (string) preg_replace('/<(?:br|hr)\s*\/?>|<\/(?:div|p|li|ul|ol)>/i', ' ', $label);
            $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } else {
            $text = $label;
        }

        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)));
    }

    /**
     * Sanitize option HTML using an explicit tag/attribute allowlist when `html` is enabled.
     */
    protected function sanitizeHtml(string $dirty): string
    {
        if ($dirty === '' || !str_contains($dirty, '<')) {
            return $dirty;
        }

        if (!class_exists(DOMDocument::class)) {
            return strip_tags($dirty, '<' . implode('><', self::ALLOWED_HTML_TAGS) . '>');
        }

        $previousErrorState = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__xf_root__">'
            . $dirty
            . '</div></body></html>';

        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorState);

        $root = $dom->getElementById('__xf_root__');
        if (!$root) {
            return htmlspecialchars($dirty, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $this->sanitizeNodeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return $output;
    }

    private function sanitizeNodeChildren(DOMNode $parent): void
    {
        for ($i = $parent->childNodes->length - 1; $i >= 0; $i--) {
            $child = $parent->childNodes->item($i);
            if (!$child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            // Drop dangerous containers along with their contents
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math'], true)) {
                $parent->removeChild($child);
                continue;
            }

            $this->sanitizeNodeChildren($child);

            if (!in_array($tag, self::ALLOWED_HTML_TAGS, true)) {
                // Unwrap disallowed tags while keeping their sanitized text/children
                while ($child->firstChild) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);
                continue;
            }

            for ($a = $child->attributes->length - 1; $a >= 0; $a--) {
                $attr = $child->attributes->item($a);
                if ($attr && !in_array(strtolower($attr->name), self::ALLOWED_HTML_ATTRS, true)) {
                    $child->removeAttribute($attr->name);
                }
            }
        }
    }

    public function render(): View|Closure|string
    {
        // If legacy is true, render standard HTML <select>, otherwise render custom dropdown
        return $this->legacy ? view('x-form::select') : view('x-form::dropdown');
    }
}
