<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_form_and_its_session_token_are_not_cached(): void
    {
        $this->withSession(['_token' => 'current-form-token'])
            ->getJson('/auth/form-session')
            ->assertOk()
            ->assertJsonPath('token', 'current-form-token')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->get('/login')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/register')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_expired_auth_form_redirects_without_retaining_the_password(): void
    {
        // Laravel skips CSRF by default only while the application environment is "testing".
        $this->app->instance('env', 'local');
        $this->withSession(['_token' => 'current-form-token'])
            ->post('/login', ['_token' => 'stale-token', 'email' => 'demo@example.test', 'password' => 'test-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('session')
            ->assertSessionHasInput('email', 'demo@example.test');
        $this->assertNull(session()->getOldInput('password'));
        $this->assertGuest();

        $this->postJson('/login', ['_token' => 'stale-token'])->assertStatus(419);
    }
}
