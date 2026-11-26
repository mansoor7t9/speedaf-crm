<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // each test builds its own throw-away schema; forget what earlier tests learned about it
        \App\Support\SchemaGuard::reset();
    }
}
