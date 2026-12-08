<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The backend suite must not depend on a front-end build: page tests
        // assert on the Inertia payload, not on hashed Vite assets.
        $this->withoutVite();
    }
}
