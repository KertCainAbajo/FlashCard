<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must never reach a real external API (e.g. Gemini): any HTTP call
        // that is not faked with Http::fake() fails the test.
        Http::preventStrayRequests();
    }
}
