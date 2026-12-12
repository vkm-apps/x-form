<?php

namespace VkmApps\XForm\Tests;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use VkmApps\XForm\Enums\Country;
use VkmApps\XForm\Rules\CountryRule;

class CountryRuleTest extends TestCase
{
    public function test_country_iso_validation_and_enum_support(): void
    {
        $this->assertTrue(Validator::make(['c' => 'GR'], ['c' => 'country'])->passes());
        $this->assertTrue(Validator::make(['c' => 'xk'], ['c' => 'country'])->passes());
        $this->assertTrue(Validator::make(['c' => Country::GR], ['c' => new CountryRule()])->passes());
        $this->assertTrue(Validator::make(['c' => 'XK'], ['c' => [Rule::enum(Country::class)]])->passes());

        $v = Validator::make(['c' => 'ZZ'], ['c' => 'country']);
        $this->assertTrue($v->fails());
        $this->assertSame('The c field must be a valid country ISO code.', $v->errors()->first('c'));
    }

    public function test_country_tel_validation(): void
    {
        $this->assertTrue(Validator::make(['d' => '+33'], ['d' => 'country:tel'])->passes());
        $this->assertTrue(Validator::make(['d' => '33'], ['d' => 'country:tel'])->passes());
        $this->assertTrue(Validator::make(['d' => '+1684'], ['d' => 'country:tel'])->passes());
        $this->assertTrue(Validator::make(['d' => '+383'], ['d' => 'country:tel'])->passes());

        $v = Validator::make(['d' => '+999'], ['d' => 'country:tel']);
        $this->assertTrue($v->fails());
        $this->assertSame('The d field must be a valid country dialing code.', $v->errors()->first('d'));
    }

    public function test_country_language_validation(): void
    {
        $this->assertTrue(Validator::make(['l' => 'en'], ['l' => 'country:language'])->passes());
        $this->assertTrue(Validator::make(['l' => 'fil'], ['l' => 'country:language'])->passes());
        $this->assertTrue(Validator::make(['l' => 'pap'], ['l' => 'country:language'])->passes());
        $this->assertTrue(Validator::make(['l' => 'zz'], ['l' => 'country:language'])->fails());
    }

    public function test_country_locale_validation_is_loosely_coupled(): void
    {
        $this->assertTrue(Validator::make(['loc' => 'fr_CH'], ['loc' => 'country:locale'])->passes());
        $this->assertTrue(Validator::make(['loc' => 'en_GR'], ['loc' => 'country:locale'])->passes());
        $this->assertTrue(Validator::make(['loc' => 'de-CH'], ['loc' => 'country:locale'])->passes());
        $this->assertTrue(Validator::make(['loc' => 'fil_PH'], ['loc' => 'country:locale'])->passes());
        $this->assertTrue(Validator::make(['loc' => 'sq_XK'], ['loc' => 'country:locale'])->passes());

        $this->assertTrue(Validator::make(['loc' => 'xx_ZZ'], ['loc' => 'country:locale'])->fails());
        $this->assertTrue(Validator::make(['loc' => 'en_ZZ'], ['loc' => 'country:locale'])->fails());
        $this->assertTrue(Validator::make(['loc' => 'invalid'], ['loc' => 'country:locale'])->fails());
    }
}
