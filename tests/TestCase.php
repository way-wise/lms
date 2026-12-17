<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Render pages without needing compiled front-end assets (CI does not run `npm run build`).
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
