# VKM APPS | X-Form

[![Latest Version on Packagist](https://img.shields.io/packagist/v/vkm-apps/x-form.svg?style=flat-square)](https://packagist.org/packages/vkm-apps/x-form)
[![Total Downloads](https://img.shields.io/packagist/dt/vkm-apps/x-form.svg?style=flat-square)](https://packagist.org/packages/vkm-apps/x-form)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)


#### ✨ Supercharge your Laravel form building!

Create beautiful, fully interactive forms in a single line of Blade code. No more repeating boilerplate layouts, validation classes, error handlers, and input styles! 🚀💻

**X-Form** is a highly polished collection of Blade components for **Laravel 11, 12, and 13+**, built on top of **Livewire 3**, **Tailwind CSS 4**, and **AlpineJS 3**. It makes form creation lightning-fast and fully interactive while ensuring complete customization via published configurations.

To enjoy full compatibility, please install the VKM JS plugins bundle:
👉 [https://github.com/vkm-apps/vkm-js](https://github.com/vkm-apps/vkm-js)

---

## Requirements

- **PHP**: `^8.1`
- **Laravel / Support**: `^11.0 | ^12.0 | ^13.0`
- **Livewire**: `^3.0`
- **AlpineJS**: `^3.0`
- **Tailwind CSS**: `^4.0`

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
> The install command automatically publishes the package configuration file to `config/x-form.php`. You can customize styles, Tailwind classes, default icons, and other behavioral settings.

### 1. Tailwind CSS & Asset Imports (`resources/css/app.css`)

Add the `@source` directives so Tailwind CSS 4 scans the package views and your published config, and import the CSS for the `vkm-js` plugins and flag sprites you use:

```css
/* Scan X-Form Blade views and published config */
@source '../../vendor/vkm-apps/x-form/resources/views/components/form/*.blade.php';
@source '../../config/x-form.php';

/* Required vkm-js styles (include the ones your forms use) */
@import '../../node_modules/@vkm-js/tooltip/src/tooltip.css';       /* tooltip="..." */
@import '../../node_modules/@vkm-js/datepicker/src/datepicker.css'; /* <x-form.date> */
@import '../../node_modules/@vkm-js/modal/src/modal.css';           /* <x-form.editor>, <x-form.file-url> */

/* Optional: country & phone flag sprites (needed when using the `flags` prop) */
@import '../../vendor/vkm-apps/x-form/resources/assets/flags/flags.css';
/* Or import only the style you need: flags-default.css, flags-rounded.css, or flags-circular.css */
```

### 2. JavaScript & `vkm-js` Plugins (`resources/js/app.js`)

Register the required `vkm-js` AlpineJS plugins on `alpine:init`:

```js
import tooltip from '@vkm-js/tooltip';
import datepicker from '@vkm-js/datepicker';
import editor from '@vkm-js/editor';
import modal from '@vkm-js/modal';

document.addEventListener('alpine:init', () => {
    Alpine.plugin(tooltip);    // Required for `tooltip="..."` on all components
    Alpine.plugin(datepicker); // Required for <x-form.date>
    Alpine.plugin(editor);     // Required for <x-form.editor> & <x-form.editor-modal>
    Alpine.plugin(modal);      // Required for <x-form.editor> & <x-form.file-url>
});
```

| `vkm-js` Plugin | Required By |
|---|---|
| `tooltip` | `tooltip="..."` attribute on labels, inputs, checkboxes, selects, etc. |
| `datepicker` | `<x-form.date>` (single & range date pickers) |
| `editor` | `<x-form.editor>` and `<x-form.editor-modal>` |
| `modal` | `<x-form.editor>` table modal and `<x-form.file-url>` file manager |

> [!TIP]
> Components like `<x-form.input>`, `<x-form.textarea>`, `<x-form.password>`, `<x-form.code>`, `<x-form.select>`, `<x-form.country>`, `<x-form.phone>`, `<x-form.money>`, `<x-form.checkbox>`, `<x-form.radio>`, and `<x-form.disabled>` work with standard AlpineJS 3 (bundled with Livewire) and only need `tooltip` if you use the `tooltip` prop.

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
| [`<x-form.country>`](#country-selector) | Country selector | Built-in country list, searchable by name/ISO, optional flag styles |
| [`<x-form.phone>`](#phone-input) | International phone input | Searchable dial-code picker, optional flags, combined `+code number` binding |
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

### 1. Tooltips & Help Popovers
Add quick informational tips next to your labels automatically.
- `tooltip="Your message"`: Shows a small info icon next to the label that displays a tooltip on hover.
- `help="Your rich HTML message"`: Shows an info icon that opens an AlpineJS popover dialog on click.

```blade
<x-form.input model="title" label="Title" tooltip="This is a short tooltip." />
<x-form.input model="slug" label="Slug" help="<strong>URL friendly</strong> slug. Only letters, numbers, and dashes are allowed." />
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

```blade
<x-form.input model="price" label="Price" type="number">
    <x-slot:prepend><span class="px-2 text-gray-500">$</span></x-slot:prepend>
    <x-slot:append><span class="px-2 text-gray-500">USD</span></x-slot:append>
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
| `help` | `string\|null` | `null` | Rich HTML help popover content. |
| `group` | `string\|bool` | `false` | Flex sizing wrapper. Values: `'sm'`, `'lg'`, `'xl'`, or `false`. |
| `validate` | `string\|bool` | `false` | Client-side validation trigger. Values: `'blur'`, `true` (keyup), or `false`. |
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
| `help` | `string\|null` | `null` | Help popover content. |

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
| `help` | `string\|null` | `null` | Help popover content. |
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
| `help` | `string\|null` | `null` | Help popover content. |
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
| `dropdown` | `bool` | `true` | Renders a styled custom dropdown. Set to `false` to fallback to native `<select>`. |
| `minWidth` | `string` | `'revert-layer'` | Set dropdown container minimum width (e.g. `'250px'`). |
| `maxHeight` | `string` | `'400px'` | Set dropdown container maximum height (e.g. `'300px'`). |
| `required` | `bool` | `false` | Marks the field as required. |
| `tooltip` | `string\|null` | `null` | Tooltip text. |
| `help` | `string\|null` | `null` | Help popover content. |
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
    :dropdown="false"
/>
```

---

## Country Selector

A dedicated country dropdown built on top of `<x-form.select>`, preloaded with countries (ISO codes, names, and SVG/icon flags) and searchable by default.

```blade
<x-form.country model="country" label="Country" />
```

### Component Properties

Inherits all `<x-form.select>` properties (with `searchable` defaulting to `true`), plus:

| Attribute | Type | Default | Description |
|---|---|---|---|
| `flags` | `string\|bool\|null` | `false` | Show country flags. Accepts `true` / `'default'`, `'rounded'`, `'circular'`, or `false`. |
| `searchable` | `bool` | `true` | Filter countries by name or ISO code. |
| `list` | `array\|null` | `null` | Optional custom country list override (defaults to all countries). |

```blade
{{-- With rounded flags and native live updates --}}
<x-form.country model="billing_country" label="Billing Country" flags="rounded" live />

{{-- With circular flags and inline search --}}
<x-form.country model="shipping_country" label="Shipping Country" flags="circular" inline />
```

---

## Phone Input

An international phone number field combining a searchable country dial-code picker with a numeric phone input. Automatically binds and submits the full international number (e.g. `+30 6912345678`) and parses existing international values on initialization.

```blade
<x-form.phone model="phone" label="Phone Number" default-country="GR" flags />
```

### Component Properties

| Attribute | Type | Default | Description |
|---|---|---|---|
| `model` | `string\|null` | `null` | The Livewire model property to bind to. |
| `label` | `string\|null` | `null` | Text label display. |
| `defaultCountry` | `string\|null` | `config('x-form.phone.default_country', 'GR')` | Default ISO country code for the dial-code picker (e.g. `'GR'`, `'US'`, `'DE'`). |
| `flags` | `string\|bool\|null` | `false` | Show country flags in the picker (`true`/`'default'`, `'rounded'`, `'circular'`, or `false`). |
| `value` | `string\|null` | `null` | Initial phone value for plain HTML forms. |
| `placeholder` | `string\|null` | `null` | Placeholder text for the phone number input. |
| `icon` | `string\|null` | `null` | Icon classes next to the label. |
| `required` | `bool` | `false` | Marks the field as required. |
| `tooltip` | `string\|null` | `null` | Tooltip text. |
| `help` | `string\|null` | `null` | Help popover content. |
| `group` | `string\|bool\|null` | `false` | Sizing wrapper (`'sm'`, `'lg'`, `'xl'`, or `false`). |
| `validate` | `string\|bool` | `false` | Client-side validation trigger (`'blur'`, `true`, or `false`). |
| `border` | `bool` | `true` | Show input border. |
| `invalid` | `bool` | `false` | Manually force validation error styling. |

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
| `help` | `string\|null` | `null` | Help popover icon and HTML content. |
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
| `locale` | `string` | `'en'` | Locale language code (e.g. `'el'`, `'es'`, `'de'`). |
| `required` | `bool` | `false` | Marks field as required. |
| `icon` | `string\|null` | `null` | Custom icon beside label. |
| `tooltip` | `string\|null` | `null` | Tooltip info text. |
| `help` | `string\|null` | `null` | Help popover content. |

### Single Date Picker
```blade
<x-form.date model="appointment_date" label="Appointment Date" />
```

### Date Range Picker
When `range` is enabled, the component displays two side-by-side inputs for selecting start and end boundaries.
```blade
<x-form.date model="travel_dates" range label="Travel Duration" />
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
| `help` | `string\|null` | `null` | Rich HTML help popover content.                                                                                                 |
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
<x-form.editor model="html_content" label="Rich Text Content" with-filemanager />
```

### Component Properties

| Attribute         | Type | Default | Description                                                                          |
|-------------------|---|---|--------------------------------------------------------------------------------------|
| `model`           | `string\|null` | `null` | Livewire model property to bind to.                                                  |
| `label`           | `string\|null` | `null` | Text label display.                                                                  |
| `content`         | `string\|null` | `null` | Initial HTML content.                                                                |
| `watch-for`       | `string\|null` | `null` | Tracked variable (e.g. language) to force reactive HTML updates when records switch. |
| `withFilemanager` | `bool` | `false` | Enable Livewire File Manager button for inserting media URLs.                        |

> [!IMPORTANT]
> **Singleton Table Editor Requirement**
> To use the rich text editor's custom table builder, you must render the shared editor modal singleton once in your application's layout file (usually right before the closing `</body>` tag):
> ```blade
> <x-form.editor-modal />
> ```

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
| `help` | `string\|null` | `null` | Help popover content. |
| `validate` | `string\|bool` | `false` | Real-time validation trigger (`'blur'`, `true`, or `false`). |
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
| `class` | `string` | `'size-5'` | Custom CSS classes applied to the SVG tag. |

### Predefined Icon Names
The following keys are supported out-of-the-box:

`paragraph`, `headings`, `textcase`, `fontsize`, `bold`, `italic`, `underline`, `strikethrough`, `superscript`, `subscript`, `code`, `textcolor`, `backgroundcolor`, `alignment`, `alignleft`, `aligncenter`, `alignright`, `ul`, `ol`, `letter_list`, `table`, `link`, `video`, `image`, `cleanup`, `chevron-up`, `chevron-down`, `chevron-left`, `chevron-right`, `settings`, `trash`.

---

## Customization

### Publishing Component Views
If you need to tweak the HTML architecture of the inputs directly, publish the view files to your application directory:

```bash
php artisan vendor:publish --tag=x-form:views
```

The view files will be copied to `resources/views/vendor/x-form/`, allowing you to modify them without losing package update capabilities.

### Custom Styling in `config/x-form.php`
The styling is completely driven by configuration values. You can change global background behaviors, focus states, sizes, and borders:

```php
'inputs' => [
    'bg'      => 'bg-black/5 dark:bg-white/5 backdrop-blur-md shadow-xs',
    'border'  => 'border border-black/5 dark:border-white/10',
    'focus'   => 'focus:ring-2 focus:ring-blue-500/50 dark:focus:ring-blue-400/50 focus:shadow-md outline-none',
],
```

---

## License

This package is open-sourced software licensed under the [MIT license](LICENSE).
