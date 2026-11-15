<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_dashboard()
    {
        $this->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_login_page_renders()
    {
        $this->get('/login')->assertOk();
    }
}
