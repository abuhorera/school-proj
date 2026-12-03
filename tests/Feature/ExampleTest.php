<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_shows_public_website()
    {
        $this->get('/')->assertOk()->assertSee('Welcome to IDPS');
        $this->get('/site')->assertRedirect('/');
    }

    public function test_login_page_renders()
    {
        $this->get('/login')->assertOk();
    }
}
