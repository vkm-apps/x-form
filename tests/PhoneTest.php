<?php

namespace VkmApps\XForm\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use VkmApps\XForm\Casts\PhoneCast;
use VkmApps\XForm\Enums\Country;
use VkmApps\XForm\Support\Phone;
use VkmApps\XForm\Support\PhoneNumber;

class PhoneTest extends TestCase
{
    public function test_phone_helpers_validate_normalize_format_and_resolve_country(): void
    {
        $this->assertTrue(Phone::isValid('+1 212-555-0199'));
        $this->assertTrue(Phone::isValid('0033 2 10 41 44 54'));
        $this->assertFalse(Phone::isValid('+33210414454😀'));
        $this->assertFalse(Phone::isValid('+33<script>'));
        $this->assertFalse(Phone::isValid('not-a-phone'));

        $this->assertSame('+33210414454', Phone::normalize('0033 2 10 41 44 54'));
        $this->assertSame('+1 212-555-0199', Phone::format('+12125550199'));
        $this->assertSame('(212) 555-0199', Phone::format('+12125550199', 'national'));
        $this->assertSame('+1 212-555-0199', Phone::format('2125550199', 'international', 'US'));

        $this->assertSame(Country::CA, Phone::country('+1 416-555-0199'));
        $this->assertSame(Country::JE, Phone::country('+44 1534 555123'));
        $this->assertSame('mobile', Phone::type('+306912345678'));
    }

    public function test_phone_suggest_pipeline_detects_single_match_and_ambiguous(): void
    {
        $match = Phone::suggest('33210414454', 'GR');
        $this->assertIsArray($match);
        $this->assertSame('match', $match['status']);
        $this->assertSame('FR', $match['region']);
        $this->assertSame('+33 2 10 41 44 54', $match['number']);

        $ambiguous = Phone::suggest('18005550199', 'GR');
        $this->assertIsArray($ambiguous);
        $this->assertSame('ambiguous', $ambiguous['status']);

        $this->assertNull(Phone::suggest('+33210414454', 'GR'));
        $this->assertNull(Phone::suggest('2104144454', 'GR'));
    }

    public function test_phone_cast_stores_e164_and_returns_phone_number_object(): void
    {
        $model = new class extends Model {
            protected $guarded = [];

            protected function casts(): array
            {
                return [
                    'phone' => PhoneCast::class,
                ];
            }
        };

        $model->phone = '00 1 212 555 0199';

        $this->assertSame('+12125550199', $model->getAttributes()['phone']);
        $this->assertInstanceOf(PhoneNumber::class, $model->phone);
        $this->assertSame('+1 212-555-0199', (string) $model->phone);
        $this->assertSame(Country::US, $model->phone->country());
    }

    public function test_phone_validation_rule_modes_and_messages(): void
    {
        $this->assertTrue(Validator::make(['p' => '+1 212-555-0199'], ['p' => 'phone'])->passes());
        $this->assertTrue(Validator::make(['p' => '0033 2 10 41 44 54'], ['p' => 'phone'])->passes());
        $this->assertTrue(Validator::make(['p' => '2125550199'], ['p' => 'phone:US'])->passes());
        $this->assertTrue(Validator::make(['p' => '+1 416-555-0199'], ['p' => 'phone:CA'])->passes());
        $this->assertFalse(Validator::make(['p' => '+1 416-555-0199'], ['p' => 'phone:US'])->passes());
        $this->assertTrue(Validator::make(['p' => '+306912345678'], ['p' => 'phone:GR,FR,mobile'])->passes());
        $this->assertFalse(Validator::make(['p' => '+302104144454'], ['p' => 'phone:GR,mobile'])->passes());

        // Block premium-rate numbers (UK 0909 / DE 0900)
        $this->assertTrue(Validator::make(['p' => '+44 909 879 0123'], ['p' => 'phone:no_premium'])->fails());
        $this->assertTrue(Validator::make(['p' => '+44 20 7946 0192'], ['p' => 'phone:no_premium'])->passes());

        // Rescue suggestion in error message
        $suggestValidator = Validator::make(['p' => '33210414454'], ['p' => 'phone:GR']);
        $this->assertTrue($suggestValidator->fails());
        $this->assertStringContainsString('Did you mean +33 2 10 41 44 54?', $suggestValidator->errors()->first('p'));

        // Ambiguous rescue error message
        $ambiguousValidator = Validator::make(['p' => '18005550199'], ['p' => 'phone:GR']);
        $this->assertTrue($ambiguousValidator->fails());
        $this->assertStringContainsString('Check the p number or add a country code', $ambiguousValidator->errors()->first('p'));
    }

    public function test_multiple_phone_instances_and_array_models_render_unique_ids_and_instance_validation(): void
    {
        View::share('errors', new ViewErrorBag());

        $html = Blade::render('
            <x-form.phone model="contacts.0.phone" label="Primary" validate live />
            <x-form.phone model="contacts.1.phone" label="Secondary" validate="blur" live />
            <x-form.phone name="phones[]" label="Extra 1" validate />
            <x-form.phone name="phones[]" label="Extra 2" validate />
        ');

        preg_match_all('/id="([^"]+)_input"/', $html, $inputIds);
        $this->assertCount(4, $inputIds[1]);
        $this->assertCount(4, array_unique($inputIds[1]));

        preg_match_all('/wire:key="([^"]+_container)"/', $html, $containerKeys);
        $this->assertCount(4, $containerKeys[1]);
        $this->assertCount(4, array_unique($containerKeys[1]));

        $this->assertStringContainsString('@keyup="validate($event)"', $html);
        $this->assertStringContainsString('onBlur(); validate($event)', $html);
        $this->assertStringContainsString('x-teleport="body"', $html);
        $this->assertStringContainsString('commonCountries:', $html);
    }
}
