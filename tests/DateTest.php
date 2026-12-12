<?php

namespace VkmApps\XForm\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

class DateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        View::share('errors', new ViewErrorBag());
    }

    public function test_date_component_renders_without_month_by_default(): void
    {
        $html = Blade::render('<x-form.date model="appointment_date" label="Appointment Date" />');

        $this->assertStringContainsString('x-datepicker', $html);
        $this->assertStringNotContainsString('.month', $html);
    }

    public function test_single_livewire_date_component_renders_month_modifier(): void
    {
        $html = Blade::render('<x-form.date model="billing_month" month label="Billing Month" />');

        $this->assertStringContainsString('x-datepicker.month', $html);
        $this->assertStringContainsString('data-model="billing_month"', $html);
    }

    public function test_single_plain_form_date_component_renders_month_modifier(): void
    {
        $html = Blade::render('<x-form.date :month="true" label="Billing Month" />');

        $this->assertStringContainsString('x-datepicker.month', $html);
        $this->assertStringContainsString('<input type="hidden"', $html);
    }

    public function test_range_livewire_date_component_renders_month_modifier_on_both_inputs(): void
    {
        $html = Blade::render('<x-form.date model="period" range month live locale="el" />');

        $this->assertStringContainsString('x-datepicker.range.start.month.live.el', $html);
        $this->assertStringContainsString('x-datepicker.range.end.month.live.el', $html);
    }

    public function test_range_plain_form_date_component_renders_month_modifier_on_both_inputs(): void
    {
        $html = Blade::render('<x-form.date name="period" range month />');

        $this->assertStringContainsString('x-datepicker.range.start.month', $html);
        $this->assertStringContainsString('x-datepicker.range.end.month', $html);
    }

    public function test_date_component_combines_month_with_time_modifier(): void
    {
        $html = Blade::render('<x-form.date model="billing_month" month time />');

        $this->assertStringContainsString('x-datepicker.month.time', $html);
    }
}
