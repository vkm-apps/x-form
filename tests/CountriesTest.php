<?php

namespace VkmApps\XForm\Tests;

use Illuminate\Support\Facades\Blade;
use VkmApps\XForm\Enums\Country;
use VkmApps\XForm\Support\Countries;
use VkmApps\XForm\Support\Languages;

class CountriesTest extends TestCase
{
    public function test_dataset_has_250_entries_including_kosovo(): void
    {
        $all = Countries::all();

        $this->assertCount(250, $all);

        $isos = array_column($all, 'iso');
        $this->assertCount(250, array_unique($isos));

        foreach ($all as $country) {
            $this->assertMatchesRegularExpression('/^[A-Z]{2}$/', $country['iso']);
            $this->assertNotEmpty($country['name']);
            $this->assertNotEmpty($country['dial']);
            $this->assertStringStartsWith('+', $country['dial']);
        }

        $xk = Countries::findByIso('xk');
        $this->assertNotNull($xk);
        $this->assertSame('Kosovo', $xk['name']);
        $this->assertSame('+383', $xk['dial']);
    }

    public function test_languages_includes_non_country_iso_639_codes(): void
    {
        $this->assertTrue(Languages::exists('cy'));
        $this->assertTrue(Languages::exists('eu'));
        $this->assertTrue(Languages::exists('fil'));
        $this->assertFalse(Languages::exists('zz'));
    }

    public function test_country_enum_matches_countries_dataset(): void
    {
        $all = Countries::all();
        $cases = Country::cases();

        $this->assertCount(250, $cases);
        $this->assertSame(array_column($all, 'iso'), array_map(static fn (Country $c): string => $c->value, $cases));
        $this->assertCount(250, Country::options());

        $this->assertSame('Greece', Country::GR->title());
        $this->assertSame('Greece', Country::GR->label());
        $this->assertSame('+30', Country::GR->dial());
        $this->assertSame('Kosovo', Country::XK->title());
        $this->assertSame(Country::FR, Country::tryFromDial('+33'));
    }

    public function test_find_by_dial_respects_longest_prefix_preference_and_anchor(): void
    {
        $this->assertSame('AS', Countries::findByDial('+16845550100')['iso'] ?? null);
        $this->assertSame('US', Countries::findByDial('+1 212 555 0199')['iso'] ?? null);
        $this->assertSame('CA', Countries::findByDial('+1 212 555 0199', 'CA')['iso'] ?? null);
        $this->assertSame('GB', Countries::findByDial('+44 20 7946 0192')['iso'] ?? null);
    }

    public function test_js_file_and_flag_assets_match_dataset_and_stay_within_budget(): void
    {
        $jsPath = __DIR__ . '/../resources/assets/js/x-form-countries.js';
        $js = file_get_contents($jsPath);
        $this->assertNotFalse($js);

        $this->assertSame(1, preg_match('/window\.__xFormCountries\s*=\s*window\.__xFormCountries\s*\|\|\s*(\[.*?\]);/s', $js, $m));
        $decoded = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertCount(250, $decoded);
        $this->assertSame(Countries::isoCodes(), array_column($decoded, 'iso'));
        $this->assertSame(['iso', 'name', 'dial'], array_keys($decoded[0]));

        $cssPath = __DIR__ . '/../resources/assets/flags/flags.css';
        $webpPath = __DIR__ . '/../resources/assets/flags/flags.webp';

        $this->assertFileExists($cssPath);
        $this->assertFileExists($webpPath);
        $this->assertLessThanOrEqual(102400, filesize($webpPath));

        $css = file_get_contents($cssPath);
        $this->assertNotFalse($css);
        foreach (Countries::isoCodes() as $iso) {
            $this->assertStringContainsString('.xf-flag-' . strtolower($iso) . ' {', $css);
        }
    }

    public function test_flag_and_phone_text_blade_components_render(): void
    {
        $flagHtml = Blade::render('<x-flag iso-code="GR" square class="size-6 rounded-full" />');
        $this->assertStringContainsString('xf-flag', $flagHtml);
        $this->assertStringContainsString('xf-flag--square', $flagHtml);
        $this->assertStringContainsString('xf-flag-gr', $flagHtml);
        $this->assertStringContainsString('size-6 rounded-full', $flagHtml);

        $emptyFlagHtml = Blade::render('<x-flag iso-code="ZZ" />');
        $this->assertStringContainsString('xf-flag--empty', $emptyFlagHtml);

        $phoneTextHtml = Blade::render('<x-form.phone-text value="+12125550199" flag />');
        $this->assertStringContainsString('+1 212-555-0199', $phoneTextHtml);
        $this->assertStringContainsString('xf-flag-us', $phoneTextHtml);
    }
}
