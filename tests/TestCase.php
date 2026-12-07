<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Feature tests assert Inertia responses, not compiled assets.
        $this->withoutVite();

        // PRD §13.3: any HTTP call that is not faked fails the test,
        // so CI can never reach the real LLM provider.
        Http::preventStrayRequests();
    }
}
