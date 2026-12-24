<?php

namespace Tests;

use App\Models\ClinicSetting;
use App\Models\SeoRedirect;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ClinicSetting::flushCache();
        SeoRedirect::flushCache();
    }
}
