<?php

namespace VkmApps\XForm\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use VkmApps\XForm\View\Components\Form\FormElement;
use VkmApps\XForm\XFormServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        FormElement::resetUsedUuids();
    }

    protected function getPackageProviders($app): array
    {
        return [
            XFormServiceProvider::class,
        ];
    }
}
