# VKM APPS | X-Form

[![Latest Version on Packagist](https://img.shields.io/packagist/v/vkm-apps/x-form.svg?style=flat-square)](https://packagist.org/packages/vkm-apps/x-form)
[![Total Downloads](https://img.shields.io/packagist/dt/vkm-apps/x-form.svg?style=flat-square)](https://packagist.org/packages/vkm-apps/x-form)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)


#### ✨ Supercharge your Laravel form building!

Create beautiful, fully interactive forms in a single line of Blade code. No more repeating boilerplate layouts, validation classes, error handlers, and input styles! 🚀💻

**X-Form v2** is a highly polished collection of Blade components for **Laravel 11, 12, and 13+**, built on top of **Livewire 4**, **AlpineJS 3**, and **Tailwind CSS 4**. It makes form creation lightning-fast and fully interactive while ensuring complete customization via published configurations.

To enjoy full compatibility, please install the VKM JS plugins bundle:
👉 [https://github.com/vkm-apps/vkm-js](https://github.com/vkm-apps/vkm-js)

📖 Interactive Documentation &amp; Live Examples:
👉 [https://www.vkm-apps/x-form](https://www.vkm-apps/x-form)

---

## Requirements

- **PHP**: `^8.2`
- **Laravel / Support**: `^11.0 | ^12.0 | ^13.0`
- **Livewire**: `^4.0`
- **AlpineJS**: `^3.0`
- **Tailwind CSS**: `^4.0`
- **PHP Phone Engine**: `giggsey/libphonenumber-for-php` *(installed automatically via Composer — powers `phone` validation, formatting, and `PhoneCast`)*
- **Client Phone Formatting (npm peer)**: `libphonenumber-js` (`npm i libphonenumber-js` — required for `<x-form.phone>` client-side `AsYouType` formatting and on-blur rescue; no manual `import` needed in `app.js`, as it is lazy-loaded via `libphonenumber-js/min` on idle/focus)
- **VKM JS Plugins (npm)**: `@vkm-js/tooltip`, `@vkm-js/datepicker`, `@vkm-js/modal` *(install only the plugins used by your components)*

---

## Installation & Setup

Install the package via Composer:

```bash
composer require vkm-apps/x-form
```

Install and publish the configuration files using the setup command:

```bash
php artisan x-form:install
```

> [!NOTE]
> The install command can publish `config/x-form.php` (short `.xf-*` class hooks + behavioral settings), Blade views, and assets. Most visual customization can be done directly in CSS via `--xf-*` custom properties.

### 1. Install Frontend Dependencies (`npm`)

Install only the optional packages your forms use (`@alpinejs/anchor` for `<x-form.search>`, `libphonenumber-js` for `<x-form.phone>`, and `@vkm-js/*` plugins for tooltips, datepickers, and the file-URL modal):

```bash
npm i @alpinejs/anchor libphonenumber-js @vkm-js/tooltip @vkm-js/datepicker @vkm-js/modal
```

### 2. Tailwind CSS & Asset Imports (`resources/css/app.css`)

Add the `@source` directives so Tailwind CSS 4 scans the package views and your config, and import the X-Form stylesheet (`.xf-*` component classes, `--xf-*` theme tokens, loading animations, CSS icons, and country/phone flag sprites) alongside any `vkm-js` plugin styles you use (kept separate from `x-form.css` so unused plugins aren't required):

```css
/* Scan X-Form Blade views and published config */
@source '../../vendor/vkm-apps/x-form/resources/views/components/**/*.blade.php';
@source '../../config/x-form.php';

/* X-Form styles (.xf-* classes, CSS tokens, loading animations, flags & icons) */
@import '../../vendor/vkm-apps/x-form/resources/assets/css/x-form.css';

/* Required vkm-js styles (include the ones your forms use) */
@import '../../node_modules/@vkm-js/tooltip/src/tooltip.css';       /* tooltip="..." / popover="..." */
@import '../../node_modules/@vkm-js/datepicker/src/datepicker.css'; /* <x-form.date> */
@import '../../node_modules/@vkm-js/modal/src/modal.css';           /* <x-form.file-url> */
```

### 3. JavaScript & `vkm-js` Plugins (`resources/js/app.js`)

Register `@alpinejs/anchor` (if not already registered) and the required `vkm-js` AlpineJS plugins on `alpine:init`:

```js
import anchor from '@alpinejs/anchor';
import tooltip from '@vkm-js/tooltip';
import datepicker from '@vkm-js/datepicker';
import modal from '@vkm-js/modal';

document.addEventListener('alpine:init', () => {
    Alpine.plugin(anchor);     // Required for <x-form.search> (Alpine >= 3.13)
    Alpine.plugin(tooltip);    // Required for `tooltip="..."` on all components
    Alpine.plugin(datepicker); // Required for <x-form.date>
    Alpine.plugin(modal);      // Required for <x-form.file-url>
});
```

Also import `x-form.js` (single entry point that powers the dynamic loading overlays, countries/phone helpers, and lazy-loads the rich-text editor chunk only on pages with `<x-form.editor>`):

```js
import '../../vendor/vkm-apps/x-form/resources/assets/js/x-form.js';
```

And install `libphonenumber-js` in your app (no manual `import` in `resources/js/app.js` is required — `<x-form.phone>` lazy-loads `libphonenumber-js/min` automatically when mounted):

```bash
npm i libphonenumber-js
```

> [!IMPORTANT]
> `<x-form.country>`, `<x-form.phone>`, and `<x-form.editor>` require the `x-form.js` import above. `<x-form.phone>` additionally uses `libphonenumber-js` for client-side `AsYouType` formatting and on-blur rescue suggestions (degrading gracefully to plain sanitized input if unavailable).

| `vkm-js` Plugin | Required By |
|---|---|
| `tooltip` | `tooltip="..."` attribute on labels, inputs, checkboxes, selects, etc. |
| `datepicker` | `<x-form.date>` (single & range date pickers) |
| `modal` | `<x-form.file-url>` file manager |

> [!TIP]
> Components like `<x-form.input>`, `<x-form.textarea>`, `<x-form.password>`, `<x-form.code>`, `<x-form.select>`, `<x-form.country>`, `<x-form.phone>`, `<x-form.money>`, `<x-form.checkbox>`, `<x-form.radio>`, and `<x-form.disabled>` work with standard AlpineJS 3 (bundled with Livewire) and only need `tooltip` if you use the `tooltip` prop.

>
> Tooltips/Popovers: Please note that you can use anywhere in your app x-tooltip for tooltips and x-tooltip.popover for popovers. See [https://github.com/vkm-apps/vkm-js](https://github.com/vkm-apps/vkm-js) for more information.
---

## Available Components

Here is a summary of the available Blade components and their key features:

| Component Tag | Core Purpose | Special Features |
|---|---|---|
| [`<x-form.input>`](#input) | Standard text/number inputs | Prepend/append slots, live validation, group sizing, tooltips/popovers |
| [`<x-form.textarea>`](#textarea) | Multiline text input | Auto-resizing heights, character countdown counter, limit restriction |
| [`<x-form.password>`](#password) | Password entry | Interactive visibility toggle (eye/eye-off icon) |
| [`<x-form.code>`](#code-and-two-factor-confirmation) | Verification & OTP codes | Auto-advance focus, paste distribution, configurable digits & groups |
| [`<x-form.select>`](#select-and-dropdown) | Select dropdowns | Rich searchable dropdowns, grouped & HTML options, native select fallback |
| [`<x-form.search>`](#async-search) | Async search combobox | Server-backed `SearchProvider` search, single/multi badges, link/action modes |
| [`<x-form.country>`](#country-selector) | Country selector | 250 countries (249 ISO + `XK`), searchable by name/ISO, Tailwind-styled flags |
| [`<x-flag>`](#standalone-flags) | Standalone flag | Single sprite, resize/shape with Tailwind classes (`w-6`, `rounded-full`, `square`) |
| [`<x-form.phone>`](#phone-input) | International phone input | Dial-code picker, `AsYouType`, on-blur rescue, `libphonenumber` backend |
| [`<x-form.phone-text>`](#phone-display--backend-helpers) | Read-only phone text | Formats stored E.164 values with optional country flag |
| [`<x-form.checkbox>`](#checkboxes-and-radio-buttons) | Checkboxes | Single/grouped layouts, nested modules with tooltip and group toggles |
| [`<x-form.radio>`](#checkboxes-and-radio-buttons) | Radio buttons | Consistent styling, horizontal/vertical layouts |
| [`<x-form.date>`](#date-picker) | Native date picker | Range date pickers, multi-locale, Livewire & plain HTML form bindings |
| [`<x-form.disabled>`](#disabled-inputs) | Rich read-only displays | Inline actions (Copy, Link, Mail, Phone, Fax, Maps), currency formatting |
| [`<x-form.money>`](#money-input) | Locale-aware currency inputs | Hybrid input (digits & `.` while editing, locale-formatted on blur), canonical numeric bindings, dynamic placeholders |
| [`<x-form.editor>`](#rich-text-editor) | Rich text WYSIWYG editor | Formatting, colors, tables, YouTube embeds, custom image editor |
| [`<x-form.editor-modal>`](#rich-text-editor) | Singleton table manager | Renders the shared table management modal |
| [`<x-form.file>`](#file-upload) | File uploader | File previews, drag-and-drop dropzones, multiple file support |
| [`<x-form.file-url>`](#file-url-browser) | File-URL selector | Integrated file manager popup to insert public file URLs directly |
| [`<x-form.icon>`](#icon-helper) | SVG icon utility | Lightweight helper to render predefined system icons |

---

## Global Features & Shared Attributes

All components inheriting from the core `FormElement` support a set of rich, interactive features that make writing beautiful, accessible interfaces straightforward:

### 1. Tooltips & Popovers
Add quick informational tips next to your labels automatically.
- `tooltip="Your message"`: Shows a small info icon next to the label that displays a tooltip on hover.
- `popover="Your rich HTML message"` (or `<x-slot:popover>` on `<x-form.label>`): Shows an info icon that opens an AlpineJS popover dialog on click via `x-tooltip.popover`.

```blade
<x-form.input model="title" label="Title" tooltip="This is a short tooltip." />
<x-form.input model="slug" label="Slug" popover="<strong>URL friendly</strong> slug. Only letters, numbers, and dashes are allowed." />
```

### 2. Required Markings
- `required`: Adds a red asterisk (`*`) to the label automatically.

```blade
<x-form.input model="name" label="Name" required />
```

### 3. Prepend & Append Slots
Enables nesting icons, buttons, text badges, or custom HTML inside the input layout.
- `<x-slot:prepend>`: Inserts content before the input field.
- `<x-slot:append>`: Inserts content after the input field.
- Use `.xf-prepend` and `.xf-append` on slot elements to inherit the main input border width, color, radius, and dark mode tokens automatically.

```blade
<x-form.input model="price" label="Price" type="number">
    <x-slot:prepend><span class="xf-prepend">$</span></x-slot:prepend>
    <x-slot:append><span class="xf-append">USD</span></x-slot:append>
</x-form.input>
```

### 4. Livewire Model Modifiers
Binds model updates utilizing Livewire 4 modifiers out of the box:
- `live`: Updates the model on every keypress (`wire:model.live`).
- `live="1000"` or `live.1000`: Debounces live updates (`wire:model.live.debounce.1000ms`). Any numeric millisecond value is supported (e.g. `live.300`, `live="500"`).
- `blur`: Updates the model when input focus is lost (`wire:model.live.blur`).
- `change`: Updates the model when input selection changes (`wire:model.live.change`).
- *Omitted* (default): Standard deferred model binding (`wire:model`), matching Livewire 4 defaults for maximum performance.

```blade
{{-- Deferred by default (Livewire 4) --}}
<x-form.input model="title" label="Title" />

{{-- Live updates --}}
<x-form.input model="search" label="Search" live />

{{-- Debounced live updates (dot or attribute syntax) --}}
<x-form.input model="search" label="Search" live.300 />
<x-form.input model="search" label="Search" live="1000" />

{{-- On blur --}}
<x-form.input model="email" label="Email" blur />
```

> [!NOTE]
> For choice inputs (`<x-form.checkbox>`, `<x-form.radio>`, `<x-form.select>`), passing `live` automatically translates to `wire:model.live.change` to ensure network requests are dispatched on the `change` event.

---

## Input

A fully customizable input field with automated label generation, validation highlights, accessibility attributes, and error message outputs.

```blade
<x-form.input model="title" label="Title" />
```

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `model` | `string\|null` | `null` | The Livewire model property to bind to. |
| `name` | `string\|null` | `null` | Name attribute (defaults to `model`). |
| `label` | `string\|null` | `null` | Text label display. |
| `type` | `string` | `'text'` | HTML input type (`number`, `email`, `tel`, `url`, `text`, etc.). |
| `placeholder`| `string\|null` | `null` | Input placeholder text. |
| `icon` | `string\|null` | `null` | Icon CSS classes (e.g. FontAwesome) displayed next to the label. |
| `required` | `bool` | `false` | Marks the field as required (red asterisk). |
| `tooltip` | `string\|null` | `null` | Tooltip info text. |
| `popover` | `string\|null` | `null` | Rich HTML popover content. |
| `group` | `string\|bool` | `false` | Flex sizing wrapper. Values: `'sm'`, `'lg'`, `'xl'`, or `false`. |
| `validate` | `string\|bool` | `false` | Client-side validation trigger. Values: `'blur'`, `true` (keyup), or `false`. |
| `international` | `bool` | `false` | Format using international grouping without a leading national trunk prefix. |
| `border` | `bool` | `true` | Show input border. |
| `invalid` | `bool` | `false` | Manually force the input to show validation error styling. |

```blade
{{-- Large, instantly validating number input --}}
<x-form.input type="number" model="age" label="Age" group="lg" validate="blur" required />
```

---

## Textarea

Textareas support character counts, maximum limits, auto-height resizing, and error bindings.

```blade
<x-form.textarea model="description" label="Description" placeholder="Enter details..." />
```

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `model` | `string\|null` | `null` | The Livewire model property to bind to. |
| `name` | `string\|null` | `null` | Name attribute. |
| `label` | `string\|null` | `null` | Text label display. |
| `rows` | `int` | `5` | Height size in rows. |
| `limit` | `int` | `0` | Character limit. If `> 0`, turns count display into remaining counter. |
| `showCount` | `bool` | `true` | Show/hide the character counter underneath. |
| `icon` | `string\|null` | `null` | Icon classes beside the label. |
| `required` | `bool` | `false` | Marks the field as required. |
| `tooltip` | `string\|null` | `null` | Tooltip text. |
| `popover` | `string\|null` | `null` | Popover content. |

```blade
{{-- Textarea with a 250-character limit counter --}}
<x-form.textarea model="bio" label="Biography" limit="250" rows="4" required />
```

---

## Password

A secure password input that automatically renders a show/hide toggle button (eye icon) using AlpineJS under the hood.

```blade
<x-form.password model="password" label="New Password" required />
```

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `model` | `string\|null` | `null` | The Livewire model property to bind to. |
| `name` | `string\|null` | `null` | Name attribute. |
| `label` | `string\|null` | `null` | Text label display. |
| `icon` | `string\|null` | `null` | Icon classes next to the label. |
| `required` | `bool` | `false` | Marks the field as required. |
| `tooltip` | `string\|null` | `null` | Tooltip text. |
| `popover` | `string\|null` | `null` | Popover content. |
| `group` | `string\|null` | `null` | Sized wrapper. Supported values: `'sm'`, `'lg'`, `'xl'`, or `null`. |
| `validate` | `string\|bool` | `false` | Real-time validation trigger (`'blur'`, `true`, or `false`). |

---

## Code and Two-Factor Confirmation

A streamlined multi-box code input designed for two-factor authentication (2FA), OTP, SMS verification, and security confirmation codes.
As the user types into each box, focus automatically advances to the next. Supports backspacing to previous boxes, arrow key navigation, full paste distribution (e.g. pasting `"340012"` or `"340-012"` fills all boxes), and mobile SMS auto-fill via `autocomplete="one-time-code"`.

```blade
{{-- Default 6 digits, split into 2 groups of 3 with a dot separator --}}
<x-form.code model="two_factor_code" label="Code" />

{{-- Custom 4 digits (e.g. 2 groups of 2) --}}
<x-form.code model="pin" label="Security PIN" digits="4" />

{{-- 8 digits without grouping / separator --}}
<x-form.code model="recovery_code" label="Recovery Code" digits="8" :split="false" />
```

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `digits` | `int\|string` | `6` | Number of digit input boxes (optional, defaults to 6). |
| `split` | `int\|bool\|null` | `null` | Group size for segmented boxes. Defaults to half when even and `>= 4` (e.g. 3 for 6 digits). Set `0` or `false` to disable grouping. |
| `separator` | `string\|null` | `'•'` | Separator character or HTML rendered between groups. Configured via `config('x-form.code.separator_char')`. |
| `model` | `string\|null` | `null` | The Livewire model property to bind to. |
| `name` | `string\|null` | `null` | Traditional form submission name for the hidden input. |
| `value` | `string\|null` | `null` | Initial pre-filled code value. |
| `label` | `string\|null` | `null` | Text label display. Clicking the label focuses the first box. |
| `numeric` | `bool` | `true` | Restricts inputs to numbers `0-9` and shows numeric keypad on mobile devices (`inputmode="numeric"`). |
| `autofocus` | `bool` | `false` | Automatically focuses the first box on page load. |
| `required` | `bool` | `false` | Marks the field as required. |
| `tooltip` | `string\|null` | `null` | Tooltip text. |
| `popover` | `string\|null` | `null` | Popover content. |
| `icon` | `string\|null` | `null` | Icon next to label. |
| `validate` | `string\|bool` | `false` | Client-side validation trigger (`'blur'`, `true`, or `false`). |

---

## Select and Dropdown

Renders an interactive dropdown with custom searching, grouped options, sanitized HTML labels, styled scrollbars, and dynamic state bindings. Alternatively, it can fall back to a native browser select element.

```blade
<x-form.select :list="$this->countryList" model="country" label="Country of Origin" />
```

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `list` | `array\|null` | `['yes'=>1,'no'=>0]` | Options mapping array (`Label => Value`). Preserves exact PHP order without `array_flip()`. |
| `model` | `string\|null` | `null` | The Livewire model property to bind to. |
| `name` | `string\|null` | `null` | Name attribute. |
| `value` | `mixed` | `null` | Initial/selected value for plain HTML forms. |
| `label` | `string\|null` | `null` | Text label display. |
| `placeholder` | `string` | `'-'` | Default display placeholder text (e.g. `"Select an option"`). |
| `icon` | `string\|null` | `null` | Prepend HTML or CSS class icon inside the select button. |
| `searchable` | `bool` | `false` | Enable/disable text filter search within the list. |
| `inline` | `bool` | `false` | Place the search input inline inside the popup instead of overlaying the select button. |
| `group` | `bool` | `false` | Enable grouped options (`'Group Label' => ['Option' => 'value']`). |
| `groupValue` | `bool` | `false` | Allow group headers themselves to be selectable (`'Group' => ['value' => ..., 'items' => [...]]`). |
| `html` | `bool` | `false` | Allow sanitized HTML formatting inside option and group labels. |
| `confirm` | `string\|null` | `null` | Optional confirmation prompt before changing selection. |
| `legacy` | `bool` | `false` | Set to `true` to fallback to a native `<select>` instead of the styled custom dropdown. |
| `minWidth` | `string` | `'revert-layer'` | Set dropdown container minimum width (e.g. `'250px'`). |
| `maxHeight` | `string` | `'400px'` | Set dropdown container maximum height (e.g. `'300px'`). |
| `required` | `bool` | `false` | Marks the field as required. |
| `tooltip` | `string\|null` | `null` | Tooltip text. |
| `popover` | `string\|null` | `null` | Popover content. |
| `live` | `bool` | `false` | Force live updates immediately upon item selection. |

### Options Array Format
Use `Label => Value` pairs directly. The component normalizes the list internally so **exact PHP ordering is preserved even when values are numeric** — `array_flip()` is no longer needed:

```php
#[Computed]
public function statusList(): array
{
    return [
        'Pending' => 1,
        'Active' => 2,
        'Archived' => 0,
    ];
}
```

### Grouped & HTML Options

```blade
{{-- Grouped options --}}
<x-form.select :list="$groupedCategories" model="category_id" label="Category" group searchable />

{{-- Selectable group headers + sanitized HTML labels --}}
<x-form.select :list="$richCategories" model="category_id" label="Category" group-value html />
```

### Advanced Select Usage

```blade
{{-- Custom searchable dropdown with inline input --}}
<x-form.select
    :list="$this->statusList"
    model="status"
    label="Status"
    searchable
    inline
    placeholder="Choose a status..."
/>

{{-- Native browser select fallback --}}
<x-form.select
    :list="$this->statusList"
    model="status"
    label="Status"
    legacy
/>
```

---

## Async Search

Server-backed async combobox powered by `Route::xFormSearch()` (`POST /x-form/search`) with signed encrypted tokens, client LRU caching, request cancellation, and keyboard navigation. Backed exclusively by dedicated `SearchProvider` classes so authorization, tenant query scoping, selected columns, and response mapping stay out of your Eloquent models.

### 1. Register the search endpoint once (`routes/web.php`)

```php
Route::xFormSearch();

// Or customize the URI / route name (and optionally wrap in middleware):
Route::xFormSearch('/backend/search'); // keeps 'x-form.search' route name (auto-detected)
Route::xFormSearch('/search', 'app.search'); // custom name: set 'search.route_name' => 'app.search' in config/x-form.php
```

### 2. Generate a `SearchProvider`

```bash
php artisan make:search-provider CustomerSearch --model=Customer
```

This creates `app/Search/CustomerSearch.php`:

```php
<?php

namespace App\Search;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use VkmApps\XForm\Search\SearchProvider;

class CustomerSearch extends SearchProvider
{
    public function authorize(Request $request): bool
    {
        return $request->user() !== null;
    }

    public function query(Request $request, array $context = []): Builder
    {
        return Customer::query()->where('is_active', true);
    }

    public function searchable(): array
    {
        return ['id:exact', 'name', 'email:contains:raw'];
    }

    // Only these columns are loaded. Keep in sync with map().
    public function select(): ?array
    {
        return ['id', 'name', 'email', 'avatar_url', 'status'];
    }

    public function map(Model $record): array
    {
        return [
            'value' => $record->id,
            'label' => (string) $record->name,
            'sublabel' => $record->email,
            'image' => $record->avatar_url, // optional: 36px rounded-sm thumbnail on the left
            'trailing' => [                 // optional: string or badge on the right
                'text' => $record->status,
                'type' => 'badge',
                'color' => 'green',
            ],
        ];
    }
}
```

#### Result Item Shape (`map()`)

| Key | Type | Where it appears |
|---|---|---|
| `value` | `mixed` | Submitted value (hidden input / `wire:model`). |
| `label` | `string` | Primary row text, selected badge label, and input text. |
| `sublabel` | `?string` | Muted secondary line below `label` (vertically centered with `image`). |
| `image` | `?string` | Optional `rounded-sm` 36px thumbnail on the left (`http(s)://`, `/path`, or raster `data:image/*`). |
| `trailing` | `string\|array\|null` | Optional right-side text or badge (`['text' => '...', 'type' => 'badge', 'color' => 'gray\|green\|red\|yellow\|blue\|purple']`). |
| `url` | `?string` | Redirect target in `mode="links"`. Displays a right chevron when `trailing` is omitted. |
| `meta` | `array` | Extra payload exposed to custom `$row` / `$badge` slots and `x-form:search-action` events (never put secrets here). |

> [!NOTE]
> **Requirements & Search Normalization:**
> - **Anchor positioning:** `<x-form.search>` teleports its dropdown to `<body>` and uses Alpine's `x-anchor` to flip/shift with page scroll. Install `@alpinejs/anchor` (`npm install @alpinejs/anchor`) and register `Alpine.plugin(anchor)` on Alpine `>= 3.13`.
> - **Accent & case folding:** On MySQL/MariaDB, terms are folded in PHP (Unicode NFD, diacritics stripped, lowercase, Greek `ς` → `σ`) and matched using `x-form.search.collation` (`utf8mb4_unicode_ci`). Append `:raw` in `searchable()` (e.g. `'email:exact:raw'`) to opt out per column; key columns (`id`, `uuid`, `ulid`, `*_id`) opt out automatically.

Optional hooks on `SearchProvider`:
- `searchUsing(Builder $query, string $term, array $context = []): ?Builder` — plug in Laravel Scout or full-text search (return `null` to fall back to the built-in multi-word matcher).
- `public ?int $cacheTtl = 60;` — enable server-side caching scoped per user and context via `cacheKeyScope()`.

### 3. Register an alias & render `<x-form.search>`

In `config/x-form.php`:

```php
'search' => [
    'providers' => [
        'customers' => \App\Search\CustomerSearch::class,
    ],
    'css' => [
        // Override or append Tailwind classes to any search part:
        // inline_box, inline_input, dropdown, list, item, item_active, item_selected,
        // item_check, sublabel, badge, badge_remove, clear, clear_all, hint, empty,
        // load_more, page_btn, skeleton
        'badge' => 'xf-search-badge rounded-full',
    ],
],
```

In your Blade view:

```blade
<x-form.search provider="customers" model="customer_id" label="Customer" live />
<x-form.search provider="customers" model="assignee_ids" label="Assignees" multiple />
<x-form.search provider="customers" model="assignee_ids" label="Assignees" multiple badges="inline" />
<x-form.search :provider="\App\Search\CustomerSearch::class" mode="links" navigate />
```

#### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `provider` | `string` | *required* | Alias from `x-form.search.providers` or a `SearchProvider` FQCN. |
| `model` | `string\|null` | `null` | Livewire property name (also derives `name` and validation `rule`). |
| `mode` | `string` | `'select'` | `'select'`, `'links'` (navigates to `item.url`), or `'action'` (dispatches `x-form:search-action`). |
| `multiple` | `bool` | `false` | Enable multi-selection in `select` mode. Keeps the dropdown open with the current query and results list intact so you can toggle multiple items rapidly; clear the search input to reset results. |
| `badges` | `string` | `'below'` | Multi-select badge placement: `'below'` (badge tray + `Clear all (N)`) or `'inline'` (inside the input box with `Clear` button and `Backspace` removal). |
| `results` | `string` | `'limit'` | Result volume mode: `'limit'` (truncation hint), `'more'` (`Load more results` button), or `'paginate'` (`Prev` / `Next` pagination). |
| `limit` | `int\|null` | `10` | Max items per request (`x-form.search.limit`). |
| `debounce` | `int\|null` | `300` | Input debounce in milliseconds (`x-form.search.debounce`). |
| `min` | `int\|null` | `2` | Minimum characters before querying (`x-form.search.min_chars`). |
| `value` | `mixed` | `null` | Initial value (or array of values for `multiple`) on non-Livewire edit forms. |
| `display-value` / `display-values` | `mixed\|array` | `null` / `[]` | Manual label overrides for initial values (skips server-side `resolveValues()`). |
| `context` | `array` | `[]` | Extra context passed to `SearchProvider::query()` and `resolveValues()`. |
| `endpoint` | `string\|null` | `null` | Custom endpoint URL (defaults to `route('x-form.search')`). |
| `live` | `bool` | `false` | Sync `wire:model` immediately on selection/removal (`wire:model.live` also supported). |
| `navigate` | `bool` | `false` | Use `Livewire.navigate()` instead of full-page navigation in `mode="links"`. |

**Named slots:** `row` (custom result row), `badge` (custom selected badge), `empty` (custom empty state), `loadingSlot` (custom loading skeleton), `prepend`, and `append`.

#### Multi-Select Behavior & Badge Placement (`badges`)

When `multiple` is enabled in `mode="select"`:
- **Persistent results while selecting:** Clicking or pressing `Enter` on a result toggles its selection (adding or removing its badge) without closing the dropdown, clearing the search query, or resetting the results list. Clear or edit the search input to reset or refine results.
- **`badges="below"` *(default)*:** Full-width input with a badge tray and `Clear all (N)` button below the input.
- **`badges="inline"`:** Badges and input share a single bordered box with an inline `Clear` button and `Backspace` removal.

> [!NOTE]
> Use `badges="inline"` rather than `inline` on `<x-form.search>` — `inline` is reserved on `<x-form.select>` and `<x-form.country>` for placing the label beside the control.

#### Dynamic `$context` & Security

- **Livewire `$context` sync:** Pass `:context="['company_id' => $company_id]"` without adding a `wire:key` wrapper. When `$context` changes, `<x-form.search>` swaps its encrypted token in place without remounting or losing input focus, aborts pending requests, clears stale dropdown items (or re-runs the query if the dropdown was open), and preserves `query` and `selected`.
- **Selection invalidation:** If a `$context` change invalidates the current selection, clear or revalidate the bound property in your Livewire `updatedX()` hook (`$wire.$watch` automatically syncs the cleared value back to the component).
- **Security & rate limiting:** Encrypted search tokens are bound to the authenticated user (`auth()->id()`), `SearchProvider::query($request, $context)` must always scope by the authenticated user, and `Route::xFormSearch()` applies `throttle:60,1` by default (configurable via `x-form.search.throttle`).

---

## Country Selector

A dedicated country dropdown built on top of `<x-form.select>`, preloaded with all 249 ISO 3166-1 alpha-2 entries plus Kosovo (`XK`) and searchable by name or ISO code.

> [!NOTE]
> **Requirements:** Import `x-form.js` in `resources/js/app.js` (required) and `x-form.css` in `resources/css/app.css` (required when using `flags`).

```blade
<x-form.country model="country" label="Country" />
```

### Component Properties

Inherits all `<x-form.select>` properties (with `searchable` defaulting to `true`), plus:

| Attribute | Type | Default | Description |
|---|---|---|---|
| `flags` | `string\|bool\|null` | `false` | Show country flags. Accepts `true`, `'rounded'`, `'circular'`, or custom Tailwind classes (e.g. `'w-6 rounded-md'`). |
| `searchable` | `bool` | `true` | Filter countries by name or ISO code. |
| `list` | `array\|null` | `null` | Optional custom country list override (defaults to all 250 entries). |

```blade
{{-- With rounded flags and native live updates --}}
<x-form.country model="billing_country" label="Billing Country" flags="rounded" live />

{{-- With circular flags or custom Tailwind classes --}}
<x-form.country model="shipping_country" label="Shipping Country" flags="circular" inline />
<x-form.country model="office_country" label="Office" flags="w-6 rounded-md" />
```

### Country Enum, Helpers & Validation

```php
use VkmApps\XForm\Enums\Country;
use VkmApps\XForm\Support\Countries;

// Eloquent model cast
protected $casts = [
    'country' => Country::class,
];

$user->country->value;   // 'GR'
$user->country->title(); // 'Greece'
$user->country->dial();  // '+30'

// O(1) lookup helpers
Countries::exists('GR');          // true
Countries::findByDial('+1 416');  // prefers anchor (US) or preferred ISO
```

Validation rules:

| Rule | Validates |
|---|---|
| `'country'` | Valid country ISO code (case-insensitive, accepts `Country` enum or `XK`) |
| `'country:tel'` | Valid dialing prefix (e.g. `+33` or `33`) |
| `'country:language'` | Valid ISO 639 language code |
| `'country:locale'` | Valid `ll_CC` / `ll-CC` pair (loosely coupled: any known language + any known ISO, e.g. `fr_CH`, `en_GR`) |

---

## Standalone Flags

All flags come from a single cached 4:3 sprite (`flags.webp`) and are sized and shaped with standard Tailwind classes:

```blade
<x-flag iso-code="GR" />
<x-flag :iso-code="$user->country" class="w-6 rounded-md" />
<x-flag iso-code="FR" square class="size-6 rounded-full" />

{{-- Or directly with <i> --}}
<i class="xf-flag xf-flag-gr w-6 rounded-md"></i>
<i class="xf-flag xf-flag--square xf-flag-gr size-6 rounded-full"></i>
```

---

## Phone Input

An international phone number field combining a searchable country dial-code picker with a `type="tel"` / `autocomplete="tel"` input, lazy-loaded `libphonenumber-js/min` `AsYouType` formatting (caret-at-end safe), `+`/`00` prefix switching, and on-blur smart rescue suggestions.

> [!NOTE]
> **Requirements:**
> - Import `x-form.js` in `resources/js/app.js` (required) and `x-form.css` in `resources/css/app.css` (required when using `flags`).
> - Install `npm i libphonenumber-js` in your host app for client-side `AsYouType` formatting and on-blur rescue suggestions (**no manual `import` in `app.js` needed** — `libphonenumber-js/min` is lazy-loaded automatically on idle/focus).
> - Backend validation (`phone` rules) and formatting (`Phone` helper / `PhoneCast`) use `giggsey/libphonenumber-for-php`, which is installed automatically via Composer.

```blade
<x-form.phone model="phone" label="Phone Number" default-country="GR" flags />
```

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `model` | `string\|null` | `null` | The Livewire model property to bind to. |
| `label` | `string\|null` | `null` | Text label display. |
| `defaultCountry` | `Country\|string\|null` | `config('x-form.phone.default_country', 'GR')` | Default ISO code (or `Country` enum) for the dial-code picker. |
| `flags` | `string\|bool\|null` | `false` | Show country flags (`true`, `'rounded'`, `'circular'`, or Tailwind classes). |
| `value` | `PhoneNumber\|string\|null` | `null` | Initial phone value for plain HTML forms. |
| `placeholder` | `string\|null` | `null` | Custom placeholder (defaults to a national example for `defaultCountry`). |
| `icon` | `string\|null` | `null` | Icon classes next to the label. |
| `required` | `bool` | `false` | Marks the field as required. |
| `tooltip` | `string\|null` | `null` | Tooltip text. |
| `popover` | `string\|null` | `null` | Popover content. |
| `group` | `string\|bool\|null` | `false` | Sizing wrapper (`'sm'`, `'lg'`, `'xl'`, or `false`). |
| `validate` | `string\|bool` | `false` | Client-side validation trigger (`'blur'`, `true`, or `false`). |
| `international` | `bool` | `false` | Format using international grouping without a leading national trunk prefix. |
| `border` | `bool` | `true` | Show input border. |
| `invalid` | `bool` | `false` | Manually force validation error styling. |

### Phone Display & Backend Helpers

```php
use VkmApps\XForm\Casts\PhoneCast;
use VkmApps\XForm\Support\Phone;

// Eloquent cast (stores E.164, returns Stringable PhoneNumber)
protected $casts = [
    'phone' => PhoneCast::class,
];

Phone::isValid('+1 212-555-0199');                 // true
Phone::normalize('0033 2 10 41 44 54');            // '+33210414454'
Phone::format('+12125550199');                     // '+1 212-555-0199'
Phone::format('+12125550199', 'national');         // '(212) 555-0199'
Phone::country('+14165550100');                    // Country::CA
Phone::type('+306912345678');                      // 'mobile'
```

Read-only display component:

```blade
<x-form.phone-text :value="$user->phone" format="international" flag class="size-4 rounded-sm" />
```

Validation rules (`giggsey/libphonenumber-for-php`):

| Rule | Behavior |
|---|---|
| `'phone'` | Any valid international number (`00` prefix accepted); suggests `"Did you mean +33…?"` when rescuable |
| `'phone:US'` / `'phone:GR,FR'` | Valid and belongs to the listed region(s) (area-code aware: `+1 416…` → `CA`) |
| `'phone:mobile'` / `'phone:fixed'` / `'phone:voip'` | Restrict allowed number types (comma-combinable, e.g. `'phone:GR,mobile'`) |
| `'phone:no_premium'` / `'phone:no_toll_free'` / `'phone:no_shared_cost'` | Block service number types |

---

## Checkboxes and Radio Buttons

Tailwind-styled choice groups supporting horizontal/vertical alignments, descriptions, tooltips, and interactive group toggles.

### Single Checkbox (Boolean)
If you omit the `:list` attribute, the component renders a single checkbox representing a boolean value (e.g., binds to a boolean property `true`/`false`). The label is displayed inline next to the checkbox.
```blade
<x-form.checkbox model="remember_me" label="Remember Me" required />
```

### Flat Checkbox Group
If you pass the `:list` attribute, the component renders a list of checkboxes matching the option keys and values. The label is displayed as a header above the list.
```blade
<x-form.checkbox :list="$this->optionsList" model="interests" label="Interests" />
```

### Radio Group
```blade
<x-form.radio :list="$this->optionsList" model="gender" label="Gender" />
```

### Component Properties (Checkbox & Radio)

| Attribute | Type | Default | Description |
|---|---|---|---|
| `list` | `array\|null` | `null` | Options array (`Title => Value`). If null, renders a single boolean checkbox. |
| `model` | `string\|null` | `null` | Livewire model binding. |
| `name` | `string\|null` | `null` | Name attribute. |
| `label` | `string\|null` | `null` | Label text. |
| `horizontal` | `bool` | `false` | Render list horizontally. (Vertical stack is the default). |
| `required` | `bool` | `false` | Marks the field as required. |
| `tooltip` | `string\|null` | `null` | Tooltip icon and message text. |
| `popover` | `string\|null` | `null` | Popover icon and HTML content. |
| **Checkbox Only** | | | |
| `grouped` | `bool` | `false` | Enables nested category groups (requires multi-dimensional list). |
| `group` | `bool` | `false` | Alias for `grouped`. |
| `perColumn` | `int` | `20` | Columns chunk sizes. |
| `toggle` | `string\|null` | `null` | Livewire method called when category header checkbox is clicked (bypasses default AlpineJS toggle). |
| `tooltipKey` | `string\|null` | `null` | Array key used for items tooltips when `grouped` is true. |

```blade
{{-- Horizontal row alignment for Radios --}}
<x-form.radio :list="$this->optionsList" model="gender" horizontal />
```

---

### Grouped Checkboxes (With Header Checkboxes & Tooltips)

Grouped checkboxes are designed for complex nested layouts (e.g., system permissions categorized by module) and support dynamic **tooltips** and **automatic header toggles**.

You can use either:
```blade
<x-form.checkbox-group :list="$countries" model="selectedCountries" label="Destination Countries" />
```
or the `group` attribute alias:
```blade
<x-form.checkbox :list="$countries" model="selectedCountries" label="Destination Countries" group />
```

**Header Checkbox Select-All**: Each category header features a functional checkbox. Checking/unchecking the header checkbox toggles all items in that category client-side via AlpineJS. In addition, checking all individual items in a category automatically checks the header checkbox.

**Example Array Structure:**
```php
$countries = [
    'Europe' => [
        ['id' => 'gr', 'title' => 'Greece', 'description' => 'Greece is located in southeastern Europe.'],
        ['id' => 'it', 'title' => 'Italy', 'description' => 'Italy is a peninsula in the Mediterranean Sea.'],
    ],
    'Asia' => [
        ['id' => 'jp', 'title' => 'Japan', 'description' => 'Japan is an island country in East Asia.'],
    ],
];
```

**Custom Livewire Toggle Function (Optional):**
If you want to run backend PHP code when a group header is clicked, pass the `toggle` attribute with your Livewire method name:
```php
public function toggleGroup($groupName)
{
    // $groupName is passed as 'Europe' or 'Asia'
    // Custom select-all or deselect-all logic here...
}
```

```blade
<x-form.checkbox
    :list="$countries"
    model="selectedCountries"
    label="Destination Countries"
    group
    toggle="toggleGroup"
    tooltip-key="description"
/>
```

---

## Date Picker

A powerful, native-feeling calendar date input wrapper that uses the AlpineJS date picker extension. It supports ranges, locales, and handles both Livewire property binding and normal HTML form submissions.

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `model` | `string\|null` | `null` | Livewire model property. |
| `name` | `string\|null` | `null` | Name attribute. |
| `label` | `string\|null` | `null` | Text label display. |
| `range` | `bool` | `false` | Enable range picker (displays side-by-side start and end inputs). |
| `month` | `bool` | `false` | Enable month picker mode (`x-datepicker.month`). |
| `locale` | `string` | `'en'` | Locale language code (e.g. `'el'`, `'es'`, `'de'`). |
| `required` | `bool` | `false` | Marks field as required. |
| `icon` | `string\|null` | `null` | Custom icon beside label. |
| `tooltip` | `string\|null` | `null` | Tooltip info text. |
| `popover` | `string\|null` | `null` | Popover content. |

### Single Date Picker
```blade
<x-form.date model="appointment_date" label="Appointment Date" />
```

### Date Range Picker
When `range` is enabled, the component displays two side-by-side inputs for selecting start and end boundaries.
```blade
<x-form.date model="travel_dates" range label="Travel Duration" />
```

### Month Picker
Pass `month` to enable month selection mode:
```blade
<x-form.date model="billing_month" month label="Billing Month" />
```

### Locales Support
Pass language codes to initialize localized date displays:
```blade
<x-form.date model="appointment_date" locale="el" label="Ημερομηνία" />
```

### Native HTML Form Mode
If the `model` attribute is omitted, the date picker works as a plain form input writing to a hidden field for standard PHP POST requests.
- **Single date mode:** Submits to the input `name` parameter.
- **Range date mode:** Submits to `[name]_start` and `[name]_end` (e.g., if `name="travel_dates"`, POST fields will be `travel_dates_start` and `travel_dates_end`).

```blade
{{-- Submits birth_date --}}
<x-form.date name="birth_date" label="Date of Birth" />

{{-- Submits hotel_dates_start and hotel_dates_end --}}
<x-form.date name="hotel_dates" range label="Hotel Booking" />
```

---

## Disabled Inputs

The `x-form.disabled` component displays non-editable content in a clean, consistent format. It is equipped with quick-action wrapper tags that support instant interactivity without writing extra Javascript.

```blade
<x-form.disabled label="API Token" value="vkm_token_abcdef123456" copy />
```

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `label` | `string\|null` | `null` | Text label display. |
| `value` | `string\|null` | `null` | Value string to display. |
| `icon` | `string\|null` | `null` | Icon classes or custom SVG string overlay. |
| `currency` | `string\|null` | `null` | Currency symbol formatting based on code (e.g., `'USD'`, `'EUR'`). |
| `copy` | `bool` | `false` | Adds a copy-to-clipboard button with instant feedback. |
| `link` | `bool` | `false` | Renders the value as a clickable link that opens in a new tab. |
| `mail` | `bool` | `false` | Renders a `mailto:` link to open the default email client. |
| `phone` | `bool` | `false` | Renders a `tel:` link for direct call features. |
| `fax` | `bool` | `false` | Renders a `fax:` link. |
| `map` | `bool` | `false` | Renders a link that opens Google Maps with the address value preloaded. |
| `tooltip` | `string\|null` | `null` | Tooltip info text. |

### Advanced Usage Examples

**Display Currency Formatting:**
Prepend locale-aware currency symbols dynamically resolved from the ISO code.
```blade
<x-form.disabled label="Invoice Value" value="1,240.00" currency="USD" />
```

**Custom Icon Overlay:**
```blade
<x-form.disabled label="Status" value="Active" icon="fa-solid fa-circle-check" />
```

**Prepend & Append Slots:**
```blade
<x-form.disabled value="vasilis.milopoulos@gmail.com" mail>
    <x-slot:prepend><span class="text-xs text-gray-500">[Verified]</span></x-slot:prepend>
</x-form.disabled>
```

---

## Money Input

A locale-aware money input component built with AlpineJS. While editing, it accepts only digits and `.` (automatically converting numpad `,` to `.`), and formats the displayed value on blur using the locale's thousands and decimal separators while always keeping a canonical numeric value for Livewire and traditional form submissions.

```blade
<x-form.money model="price" label="Unit Price" />
```

### Key Features

1. **Automatic Locale & Currency Resolution**: Using PHP's `NumberFormatter` class, the component automatically resolves the decimal separator, thousands separator, currency symbol, symbol position (prefix vs. suffix), and default decimal places.
2. **Dynamic Placeholders**: If no explicit `placeholder` is provided, the component dynamically generates a formatted placeholder representing the currency format (e.g. `1,000.00` for `en-US` / `USD`, or `1.000,00` for `de-DE` / `EUR`).
3. **Dual Bindings**: A visible, styled text input handles the masked presentation using AlpineJS, while a hidden input stores the raw, unformatted float value (`rawValue`) for clean database storing and Livewire updates.
4. **Livewire & Plain HTML Form Support**: Integrates seamlessly with Livewire's binding modifiers (`live`, `blur`, `change`) and supports traditional form submissions using the `name` attribute.

### Component Properties

| Attribute | Type | Default | Description                                                                                                                     |
|---|---|---|---------------------------------------------------------------------------------------------------------------------------------|
| `model` | `string\|null` | `null` | The Livewire model property to bind to.                                                                                         |
| `name` | `string\|null` | `null` | Name attribute for traditional forms (defaults to `model`).                                                                     |
| `label` | `string\|null` | `null` | Text label display.                                                                                                             |
| `placeholder`| `string\|null` | `null` | Custom input placeholder. Defaults to a dynamically generated placeholder (e.g., `1,000.00`) based on resolved settings.        |
| `currency` | `string\|null` | `null` | ISO 3-letter currency code (e.g. `'USD'`, `'EUR'`, `'GBP'`). Falls back to `config('x-form.currency')`.                         |
| `locale` | `string\|null` | `null` | Locale tag (e.g. `'en_US'`, `'el_GR'`, `'de_DE'`, `'en'`) or language (`'en'`, `'de'`, etc.). Falls back to application locale. |
| `decimals` | `int\|null` | `null` | Number of decimal places. Falls back to currency's default decimal places resolved via `NumberFormatter`.                            |
| `icon` | `string\|null` | `null` | Icon classes next to the label.                                                                                                 |
| `required` | `bool` | `false` | Marks the field as required (red asterisk).                                                                                     |
| `tooltip` | `string\|null` | `null` | Tooltip info text.                                                                                                              |
| `popover` | `string\|null` | `null` | Rich HTML popover content.                                                                                                     |
| `group` | `string\|bool` | `false` | Sizing wrapper. Supported values: `'sm'`, `'lg'`, `'xl'`, or `false`.                                                           |
| `validate` | `string\|bool` | `false` | Client-side validation trigger. Supported values: `'blur'`, `true` (keyup), or `false`.                                         |
| `border` | `bool` | `true` | Show input border.                                                                                                              |
| `invalid` | `bool` | `false` | Force the input to display validation error styling.                                                                            |

### Advanced Examples

**Custom Currency & Locale:**
Explicitly define a different currency and locale. The input automatically positions the symbol (prefix or suffix) and formats numbers correctly.
```blade
{{-- German locale with Euro (symbol € placed as suffix, e.g. 1.000,00) --}}
<x-form.money model="price" label="Price" currency="EUR" locale="de-DE" />

{{-- US locale with GBP (symbol £ placed as prefix, e.g. £1,000.00) --}}
<x-form.money model="price" label="Price in Pounds" currency="GBP" locale="en-US" />
```

**Custom Decimal Places:**
You can specify custom decimal places (e.g., for commodities, exchange rates, or precision pricing).
```blade
<x-form.money model="rate" label="Exchange Rate" decimals="4" />
```

---

## Rich Text Editor

An HTML WYSIWYG editor containing formatting tools, custom text and highlight colors, table structures, and links. It also has features for YouTube embeds, image sizing, and Livewire File Manager integrations.

```blade
<x-form.editor model="html_content" label="Rich Text Content" />
```

### Component Properties

| Attribute   | Type           | Default | Description                                                                          |
|-------------|----------------|---------|--------------------------------------------------------------------------------------|
| `model`     | `string\|null` | `null`  | Livewire model property to bind to.                                                  |
| `label`     | `string\|null` | `null`  | Text label display.                                                                  |
| `content`   | `string\|null` | `null`  | Initial HTML content (optional; automatically synced from `model` if omitted).       |
| `watch-for` | `string\|null` | `null`  | Tracked variable (e.g. language) to force reactive HTML updates when records switch. |
| `disk`      | `string\|null` | `null`  | Optional filesystem disk override for this editor when `#[FileManager]` is enabled.  |

> [!NOTE]
> **Auto-Injected Singletons**
> The shared table modal, image editor modal, video embed modal, color picker, and table context menu are automatically injected once per page by `<x-form.editor>` via `@once` + `x-teleport="body"`. No manual `<x-form.editor-modal />` placement is needed, and multiple editors on the same page share these singletons with deferred initialization on interaction/visibility.

### Enabling the File Manager (`#[FileManager]`)

Add the `#[FileManager]` attribute to your Livewire component to enable the Media Manager button on all `<x-form.editor>` instances in that component using a single shared `<livewire:filemanager>` modal:

```php
use Livewire\Component;
use VkmApps\XForm\Attributes\FileManager;

#[FileManager] // Uses config('x-form.disk.name') by default
class EditPost extends Component
{
    // ...
}
```

To override the configured filesystem disk for a specific Livewire component, pass the disk name to the attribute:

```php
#[FileManager('s3')]
class EditPost extends Component
{
    // ...
}
```

Individual editors can also override the disk via `disk="..."`. One isolated `<livewire:filemanager>` singleton is mounted per unique disk on the page, keeping `$disk_name` locked server-side:

```blade
<x-form.editor model="body" />
<x-form.editor model="attachments_html" disk="s3" />
```

### Reactive Array Updates
If you are updating dynamic models and arrays inside Livewire and need the text editor's HTML to stay reactive without breaking input focus, pass the identifier of the tracked array inside the `watch-for` property. For example let's say we change a locale to view content.fr from content.en then for $locale we do:
```blade
<x-form.editor model="item.content" watch-for="locale" label="Editable Item" />
```

---

## File Upload

Allows users to upload files via standard buttons or high-fidelity, drag-and-drop dropzones.

```blade
<x-form.file model="attachment" label="Document Attachment" button="Choose File..." />
```

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `model` | `string\|null` | `null` | Livewire model binding. |
| `name` | `string\|null` | `null` | Name attribute. |
| `label` | `string\|null` | `null` | Header label. |
| `button` | `string\|null` | `null` | Custom button text (e.g. `'Choose File...'`). |
| `multiple` | `string\|bool\|null`| `null` | Enable multiple file uploads. Set to `true` or `'multiple'`. |
| `dropzone` | `bool` | `false` | Enable drag-and-drop upload zone layout. |
| `help` | `string\|null` | `null` | Information text (usually displayed in dropzone or below button). |
| `required` | `bool` | `false` | Marks field as required. |
| `tooltip` | `string\|null` | `null` | Tooltip info text. |

### Dropzone Uploader
Adds a dashed drag-and-drop zone that supports drop events and file list displays.
```blade
<x-form.file
    model="attachments"
    label="Upload Gallery"
    dropzone
    multiple
    help="PNG, JPG or WEBP up to 5MB"
/>
```

---

## File URL Browser

The `x-form.file-url` component combines a standard input field with the package's Livewire File Manager. Clicking the input allows the user to browse files inside their storage disk and attaches the selected file's public URL directly back to the text input.

```blade
<x-form.file-url model="avatar_url" label="Avatar Image URL" placeholder="Browse or paste URL..." />
```

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `model` | `string\|null` | `null` | The Livewire model property to bind to. |
| `label` | `string\|null` | `null` | Text label display. |
| `placeholder`| `string\|null` | `null` | Input placeholder text. |
| `required` | `bool` | `false` | Marks field as required. |
| `tooltip` | `string\|null` | `null` | Tooltip info text. |
| `popover` | `string\|null` | `null` | Popover content. |
| `validate` | `string\|bool` | `false` | Real-time validation trigger (`'blur'`, `true`, or `false`). |
| `international` | `bool` | `false` | Format using international grouping without a leading national trunk prefix. |
| `border` | `bool` | `true` | Show input border. |

---

## Icon Helper

A lightweight, centralized Blade component that renders vector SVGs from the package's default icon directory. This avoids duplicating inline SVG codes throughout layouts.

```blade
<x-form.icon name="trash" class="text-red-500 size-6" />
```

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `name` | `string` | *(Required)* | Predefined icon name key. |
| `class` | `string` | `'size-4'` | Custom CSS classes applied to the SVG tag (defaults to `config('x-form.icon_size', 'size-4')`). |

### Predefined Icon Names
The following keys are supported out-of-the-box:

`paragraph`, `headings`, `textcase`, `fontsize`, `bold`, `italic`, `underline`, `strikethrough`, `superscript`, `subscript`, `code`, `textcolor`, `backgroundcolor`, `alignment`, `alignleft`, `aligncenter`, `alignright`, `ul`, `ol`, `letter_list`, `table`, `link`, `video`, `image`, `cleanup`, `chevron-up`, `chevron-down`, `chevron-left`, `chevron-right`, `settings`, `trash`, `copy`, `link-chain`, `email`, `phone`, `fax`, `map`, `info`, `folder`.

---

## Customization

### Publishing Component Views
If you need to tweak the HTML architecture of the inputs directly, publish the view files to your application directory:

```bash
php artisan vendor:publish --tag=x-form:views
```

The view files will be copied to `resources/views/vendor/x-form/`, allowing you to modify them without losing package update capabilities.

### Custom Styling via CSS Variables & `config/x-form.php`
All X-Form components use lightweight `.xf-*` CSS classes defined inside `@layer components` in `x-form.css`, configured via a 2-tier CSS custom property (`--xf-*`) system and short class hooks in `config/x-form.php`.

> [!TIP]
> **Two tiers, zero hassle:** Override a global **Tier 1** token (e.g. `--xf-border-color`, `--xf-radius`, `--xf-accent`) in `resources/css/app.css` to restyle every field at once, or override a **Tier 2** component token (e.g. `--xf-input-border`, `--xf-dropdown-radius`) to target a single control type. Dark mode automatically follows `.dark`, `[data-theme="dark"]`, and OS `prefers-color-scheme: dark` regardless of CSS import order.

#### 1. Override CSS Tokens in `resources/css/app.css`

```css
/* Tier 1 global overrides (light mode & layout) */
:root {
    --xf-padding-x: 0.75rem;
    --xf-padding-y: 0.5rem;
    --xf-border-width: 2px;
    --xf-radius: 0.5rem;
    --xf-border-color: rgb(0 0 0 / 0.35);
    --xf-accent: #10b981;
    --xf-accent-ring: rgb(16 185 129 / 0.3);

    /* Loading border animation & magnetic ring */
    --xf-loading-speed: 1.6s;
    --xf-loading-primary: #6366f1;
    --xf-loading-secondary: #a5b4fc;
    --xf-loading-highlight: #ffffff;
}

/* Dark mode overrides (automatically matches .dark, [data-theme="dark"], and OS preference) */
.dark {
    --xf-border-color: rgb(255 255 255 / 0.4);
    --xf-accent: #34d399;
    --xf-accent-ring: rgb(52 211 153 / 0.3);
}

/* Optional Tier 2 component-level override */
:root {
    --xf-phone-radius: 9999px;
    --xf-textarea-border: #94a3b8;
}

/* Scoped overrides (e.g. dense tables or modals) */
.compact-form {
    --xf-padding-x: 0.5rem;
    --xf-padding-y: 0.25rem;
    --xf-text-size: 0.75rem;
}
```

> [!NOTE]
> If you override color tokens such as `--xf-border-color` on `:root` in `app.css`, pair them with a `.dark { ... }` block so light-mode `:root` values do not override X-Form's built-in `.dark` tokens at equal specificity.

#### Loading Animations Config (`config/x-form.php`)

X-Form scopes its loading overlays strictly to `data-xf-loading`, so Livewire's global `data-loading` attribute on non-X-Form elements never triggers border animations.

```php
'loading' => [
    'enabled' => true,
    'style' => 'beam', // 'beam' (single comet) | 'prism' (counter-flow beams) | 'aurora' (glowing ribbon)
],
```

#### Tier 2 Component Tokens (all fall back to Tier 1)

| Component | Available Tier 2 Tokens |
| :--- | :--- |
| Input (`.xf-input`) | `--xf-input-bg`, `--xf-input-border`, `--xf-input-border-width`, `--xf-input-border-hover`, `--xf-input-radius`, `--xf-input-text`, `--xf-input-text-size`, `--xf-input-padding-x`, `--xf-input-padding-y`, `--xf-input-accent`, `--xf-input-ring` |
| Textarea (`.xf-textarea`) | `--xf-textarea-bg`, `--xf-textarea-border`, `--xf-textarea-border-width`, `--xf-textarea-border-hover`, `--xf-textarea-radius`, `--xf-textarea-text`, `--xf-textarea-text-size`, `--xf-textarea-padding-x`, `--xf-textarea-padding-y`, `--xf-textarea-accent`, `--xf-textarea-ring` |
| Dropdown / Select | `--xf-dropdown-bg`, `--xf-dropdown-surface`, `--xf-dropdown-border`, `--xf-dropdown-menu-border`, `--xf-dropdown-border-width`, `--xf-dropdown-border-hover`, `--xf-dropdown-radius`, `--xf-dropdown-text`, `--xf-dropdown-text-size`, `--xf-dropdown-padding-x`, `--xf-dropdown-padding-y`, `--xf-dropdown-accent`, `--xf-dropdown-ring`, `--xf-dropdown-item-hover`, `--xf-dropdown-item-selected` |
| Phone | `--xf-phone-bg`, `--xf-phone-border`, `--xf-phone-border-width`, `--xf-phone-border-hover`, `--xf-phone-radius`, `--xf-phone-text`, `--xf-phone-padding-x`, `--xf-phone-padding-y`, `--xf-phone-accent`, `--xf-phone-ring` |
| Code / OTP | `--xf-code-bg`, `--xf-code-border`, `--xf-code-border-width`, `--xf-code-border-hover`, `--xf-code-radius`, `--xf-code-text` |
| Checkbox & Radio | `--xf-checkbox-bg`, `--xf-checkbox-border`, `--xf-checkbox-radius`, `--xf-radio-border` |
| Upload | `--xf-upload-bg`, `--xf-upload-border`, `--xf-upload-border-width`, `--xf-upload-border-hover`, `--xf-upload-radius`, `--xf-upload-text` |
| Search | `--xf-search-badge-bg`, `--xf-search-badge-bg-hover`, `--xf-search-badge-text`, `--xf-search-badge-border`, `--xf-search-badge-border-hover`, `--xf-search-text` |

#### Complete `--xf-*` Tier 1 Token Reference

##### Sizing & Layout
| Variable | Default | Purpose |
| :--- | :--- | :--- |
| `--xf-padding-x` | `0.75rem` | Horizontal padding for inputs, selects, triggers, and disabled blocks |
| `--xf-padding-y` | `0.5rem` | Vertical padding for inputs, selects, triggers, and disabled blocks |
| `--xf-border-width` | `1px` | Border thickness across all fields and wrappers |
| `--xf-radius` | `0.5rem` | Corner radius for inputs, dropdowns, cards, and editor wrapper |
| `--xf-text-size` | `0.875rem` | Font size for labels, inputs, dropdown items, and editor body |
| `--xf-text-line-height` | `1.25rem` | Line height paired with `--xf-text-size` |
| `--xf-transition` | `all 200ms cubic-bezier(0.4, 0, 0.2, 1)` | Transition timing for borders, rings, and interactive states |

##### Colors (Light / Dark)
| Variable | Light Default | Dark Default | Purpose |
| :--- | :--- | :--- | :--- |
| `--xf-bg` | `transparent` | *(inherited)* | Field background |
| `--xf-text-color` | `rgb(0 0 0 / 0.8)` | `rgb(255 255 255 / 0.9)` | Primary text & label color |
| `--xf-text-secondary` | `rgb(0 0 0 / 0.7)` | `rgb(255 255 255 / 0.7)` | Disabled block text & upload button text |
| `--xf-text-muted` | `rgb(0 0 0 / 0.55)` | `rgb(255 255 255 / 0.55)` | Hints, empty states, separators, subtitles |
| `--xf-placeholder-color` | `rgb(0 0 0 / 0.45)` | `rgb(255 255 255 / 0.45)` | Placeholder text & subtle icon buttons |
| `--xf-border-color` | `rgb(0 0 0 / 0.3)` | `rgb(255 255 255 / 0.35)` | Default field border |
| `--xf-border-hover` | `rgb(0 0 0 / 0.5)` | `rgb(255 255 255 / 0.6)` | Hover border & checked checkbox border |
| `--xf-border-subtle` | `rgb(0 0 0 / 0.15)` | `rgb(255 255 255 / 0.2)` | Dropdown menus, upload cards, check/radio boxes |
| `--xf-divider-color` | `rgb(15 23 42 / 0.06)` | `rgb(241 245 249 / 0.07)` | Dividers, progress tracks, search footers |
| `--xf-surface` | `rgb(255 255 255 / 0.95)` | `rgb(24 24 27 / 0.95)` | Dropdown menu surface |
| `--xf-surface-subtle` | `rgb(0 0 0 / 0.02)` | `rgb(255 255 255 / 0.04)` | Dropzone, upload cards, editor toolbar |
| `--xf-surface-hover` | `rgb(0 0 0 / 0.05)` | `rgb(255 255 255 / 0.1)` | Hover background on dropdown items & buttons |
| `--xf-surface-badge` | `rgb(0 0 0 / 0.08)` | `rgb(255 255 255 / 0.12)` | Search badges & native file button background |
| `--xf-input-search-bg` | `#f4f4f5` | `rgb(39 39 42 / 0.9)` | Dropdown inner search input background |

##### Accent, Validation & State
| Variable | Light Default | Dark Default | Purpose |
| :--- | :--- | :--- | :--- |
| `--xf-accent` | `#2563eb` | `#60a5fa` | Focus border & active dropzone border |
| `--xf-accent-ring` | `rgb(37 99 235 / 0.3)` | `rgb(96 165 250 / 0.3)` | Focus ring shadow |
| `--xf-accent-soft` | `rgb(59 130 246 / 0.12)` | `rgb(96 165 250 / 0.15)` | Info trigger & dragging dropzone background |
| `--xf-accent-soft-hover` | `rgb(59 130 246 / 0.22)` | `rgb(96 165 250 / 0.25)` | Info trigger hover background |
| `--xf-accent-text` | `#2563eb` | `#60a5fa` | Info trigger & search "load more" text |
| `--xf-invalid` | `rgb(220 38 38 / 0.8)` | `rgb(248 113 113 / 0.8)` | Invalid field border |
| `--xf-invalid-hover` | `#dc2626` | `#f87171` | Invalid field hover/focus border |
| `--xf-invalid-ring` | `rgb(220 38 38 / 0.3)` | `rgb(248 113 113 / 0.3)` | Invalid field focus ring |
| `--xf-invalid-soft` | `rgb(239 68 68 / 0.1)` | `rgb(248 113 113 / 0.15)` | Upload remove button hover background |
| `--xf-required-color` | `#ef4444` | *(inherited)* | Required `*` indicator color |
| `--xf-error-color` | `#dc2626` | `#f87171` | Validation error message text |
| `--xf-dirty-border` | `rgb(245 158 11 / 0.7)` | *(inherited)* | Dirty field border (`wire:dirty.class`) |

##### Loading Animations (Counter-Flow Prism & Magnetic Ring)
| Variable | Default | Purpose |
| :--- | :--- | :--- |
| `--xf-loading-speed` | `1.6s` | Base rotation duration (`0.9s` fast, `1.6s` normal, `2.6s` slow) |
| `--xf-loading-primary` | `#6366f1` | Clockwise beam & spinner accent |
| `--xf-loading-secondary` | `#a5b4fc` | Counter-clockwise prism beam |
| `--xf-loading-highlight` | `#ffffff` | Peak flare where beams cross |
| `--xf-loading-from` | `#6366f1` | Ring gradient start stop |
| `--xf-loading-via` | `#a5b4fc` | Ring gradient second stop |
| `--xf-loading-via2` | `#c7d2fe` | Ring gradient third stop |
| `--xf-loading-to` | `#4f46e5` | Ring gradient end stop |

#### 2. Append Tailwind Utilities in `config/x-form.php`
Because `.xf-*` classes live in `@layer components`, any Tailwind utility added to `config/x-form.php` (or directly on a component via `class="..."`) overrides cleanly without `!important`:

```php
'input'        => 'xf-input border-2 rounded-none',
'textarea'     => 'xf-textarea min-h-32',
'label'        => 'xf-label tracking-normal',
'border-dirty' => 'xf-border-dirty',
```

---

## License

This package is open-sourced software licensed under the [MIT license](LICENSE).
