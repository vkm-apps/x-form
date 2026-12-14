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

    public function test_config_uses_semantic_xf_classes_and_loading_options(): void
    {
        $this->assertSame('xf-input', config('x-form.input'));
        $this->assertSame('xf-textarea', config('x-form.textarea'));
        $this->assertSame('xf-label', config('x-form.label'));
        $this->assertSame('xf-invalid', config('x-form.invalid'));
        $this->assertSame('xf-error', config('x-form.error'));
        $this->assertSame('xf-border-dirty', config('x-form.border-dirty'));
        $this->assertTrue(config('x-form.loading.enabled'));
        $this->assertSame('beam', config('x-form.loading.style'));
    }

    public function test_live_input_emits_scoped_loading_attributes_and_respects_config(): void
    {
        $html = Blade::render('<x-form.input model="email" label="Email" required live />');

        $this->assertStringContainsString('xf-label', $html);
        $this->assertStringContainsString('xf-required', $html);
        $this->assertStringContainsString('xf-input', $html);
        $this->assertStringContainsString('wire:loading.attr="data-xf-loading"', $html);
        $this->assertStringContainsString('data-xf-loading-style="beam"', $html);
        $this->assertStringNotContainsString('wire:loading.attr="data-loading"', $html);
        $this->assertStringNotContainsString('--xf-loading', $html);
        $this->assertStringNotContainsString('xf-loading-beam', $html);
        $this->assertStringNotContainsString('xf-loading-ring', $html);

        config(['x-form.loading.style' => 'aurora']);
        $auroraHtml = Blade::render('<x-form.input model="city" label="City" live />');
        $this->assertStringContainsString('data-xf-loading-style="aurora"', $auroraHtml);

        config(['x-form.loading.enabled' => false]);
        $disabledHtml = Blade::render('<x-form.input model="country_code" label="Code" live />');
        $this->assertStringNotContainsString('data-xf-loading', $disabledHtml);
        $this->assertStringNotContainsString('wire:loading.attr', $disabledHtml);
    }

    public function test_live_textarea_emits_top_loading_position_without_static_spans(): void
    {
        $html = Blade::render('<x-form.textarea model="bio" label="Bio" live />');

        $this->assertStringContainsString('xf-textarea', $html);
        $this->assertStringContainsString('wire:loading.attr="data-xf-loading"', $html);
        $this->assertStringContainsString('data-xf-loading-pos="top"', $html);
        $this->assertStringNotContainsString('--xf-loading', $html);
        $this->assertStringNotContainsString('xf-loading-beam', $html);
        $this->assertStringNotContainsString('xf-loading-ring', $html);
    }

    public function test_live_code_emits_loading_target_without_static_spans(): void
    {
        $html = Blade::render('<x-form.code model="otp" label="Code" :digits="4" :split="2" live />');

        $this->assertStringContainsString('wire:loading.attr="data-xf-loading"', $html);
        $this->assertStringContainsString('data-xf-loading-target="[data-xf-code-group]"', $html);
        $this->assertStringContainsString('data-xf-code-group', $html);
        $this->assertStringNotContainsString('--xf-loading', $html);
        $this->assertStringNotContainsString('xf-loading-beam', $html);
    }

    public function test_stylesheet_supports_dark_mode_tier2_tokens_and_loading_styles(): void
    {
        $css = file_get_contents(__DIR__ . '/../resources/assets/css/x-form.css');

        $this->assertIsString($css);
        $this->assertStringNotContainsString('@variant dark', $css);
        $this->assertStringContainsString('.dark,', $css);
        $this->assertStringContainsString('[data-theme="dark"]', $css);
        $this->assertStringContainsString('prefers-color-scheme: dark', $css);
        $this->assertStringContainsString('var(--xf-input-border, var(--xf-border-color))', $css);
        $this->assertStringContainsString('[data-xf-loading]', $css);
        $this->assertStringNotContainsString('[data-loading]', $css);
        $this->assertStringContainsString('.xf-loading-beam-single', $css);
        $this->assertStringContainsString('.xf-loading-aurora', $css);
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
