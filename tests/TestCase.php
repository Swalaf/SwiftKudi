<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();
        // Each test starts with a fresh database, so settings remembered by a previous test must go.
        \App\Models\SystemSetting::flushMemo();
    }
}
