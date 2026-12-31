<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TenancyTestCase;

class ExampleTest extends TenancyTestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get($this->centralUrl('/'));

        $response->assertOk();
    }
}
