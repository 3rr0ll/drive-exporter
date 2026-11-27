<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirectToRoute('login');
    }

    public function test_signed_in_users_can_open_the_dashboard_and_environment_settings(): void
    {
        $this->withSession(['authenticated' => true]);

        $this->get(route('dashboard'))->assertOk()->assertSee(route('settings.env.index'));
        $this->get(route('settings.env.index'))->assertRedirectToRoute('api.v1.environment-variables.index');
    }
}
