<?php

namespace VkmApps\XForm\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

class OptimizationAndStylingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        View::share('errors', new ViewErrorBag());
    }

    public function test_config_uses_semantic_xf_classes_and_removes_loading_array(): void
    {
        $this->assertSame('xf-input', config('x-form.input'));
        $this->assertSame('xf-textarea', config('x-form.textarea'));
        $this->assertSame('xf-label', config('x-form.label'));
        $this->assertSame('xf-invalid', config('x-form.invalid'));
        $this->assertSame('xf-error', config('x-form.error'));
        $this->assertSame('xf-border-dirty', config('x-form.border-dirty'));
        $this->assertNull(config('x-form.loading'));
    }

    public function test_live_input_omits_inline_loading_style_and_static_loading_spans(): void
    {
        $html = Blade::render('<x-form.input model="email" label="Email" required live />');

        $this->assertStringContainsString('xf-label', $html);
        $this->assertStringContainsString('xf-required', $html);
        $this->assertStringContainsString('xf-input', $html);
        $this->assertStringContainsString('wire:loading.attr="data-loading"', $html);
        $this->assertStringNotContainsString('--xf-loading', $html);
        $this->assertStringNotContainsString('xf-loading-beam', $html);
        $this->assertStringNotContainsString('xf-loading-ring', $html);
    }

    public function test_live_textarea_emits_top_loading_position_without_static_spans(): void
    {
        $html = Blade::render('<x-form.textarea model="bio" label="Bio" live />');

        $this->assertStringContainsString('xf-textarea', $html);
        $this->assertStringContainsString('data-loading-pos="top"', $html);
        $this->assertStringNotContainsString('--xf-loading', $html);
        $this->assertStringNotContainsString('xf-loading-beam', $html);
        $this->assertStringNotContainsString('xf-loading-ring', $html);
    }

    public function test_live_code_emits_loading_target_without_static_spans(): void
    {
        $html = Blade::render('<x-form.code model="otp" label="Code" :digits="4" :split="2" live />');

        $this->assertStringContainsString('data-loading-target="[data-xf-code-group]"', $html);
        $this->assertStringContainsString('data-xf-code-group', $html);
        $this->assertStringNotContainsString('--xf-loading', $html);
        $this->assertStringNotContainsString('xf-loading-beam', $html);
    }

    public function test_country_and_dropdown_do_not_leak_button_icon_into_label(): void
    {
        $countryHtml = Blade::render('<x-form.country model="country" label="Country" icon="fa fa-globe" />');
        $dropdownHtml = Blade::render('<x-form.select model="role" label="Role" icon="fa fa-user" :list="[\'admin\' => \'Admin\']" />');

        // Icon appears once (inside the trigger button), not duplicated inside <label>
        $this->assertSame(1, substr_count($countryHtml, 'fa fa-globe'));
        $this->assertSame(1, substr_count($dropdownHtml, 'fa fa-user'));
    }

    public function test_standalone_label_component_still_renders_with_custom_attributes(): void
    {
        $html = Blade::render('<x-form.label for="custom_id" label="Custom Label" class="custom-class" required />');

        $this->assertStringContainsString('for="custom_id"', $html);
        $this->assertStringContainsString('Custom Label', $html);
        $this->assertStringContainsString('xf-label', $html);
        $this->assertStringContainsString('custom-class', $html);
        $this->assertStringContainsString('xf-required', $html);
    }
}
