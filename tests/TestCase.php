<?php

namespace VkmApps\XForm\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use VkmApps\XForm\XFormServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            XFormServiceProvider::class,
        ];
    }
}
