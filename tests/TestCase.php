<?php

namespace Tests;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Il tenant corrente è statico: va azzerato tra un test e l'altro.
     */
    protected function tearDown(): void
    {
        if ($this->app !== null) {
            Tenant::forgetCurrent();
        }

        parent::tearDown();
    }
}
