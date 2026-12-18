<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    public function test_redirects_back_with_error_when_google_oauth_is_not_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $response = $this->get(route('auth.google'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');
    }

    public function test_redirects_to_google_oauth_consent_screen_when_configured(): void
    {
        config([
            'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => '/auth/google/callback',
        ]);

        $response = $this->get(route('auth.google'));

        $response->assertStatus(302);
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        $this->assertStringContainsString('client_id=test-client-id.apps.googleusercontent.com', $location);
        $this->assertNotEmpty(session('google_oauth_state'));
    }

    public function test_rejects_google_callback_with_invalid_state(): void
    {
        $response = $this->withSession(['google_oauth_state' => 'valid-state'])
            ->get(route('auth.google.callback', ['state' => 'invalid-state', 'code' => 'abc']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');
    }

    public function test_google_callback_fakes_token_and_userinfo_cleanly_on_error(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400),
        ]);

        $response = $this->withSession(['google_oauth_state' => 'valid-state'])
            ->get(route('auth.google.callback', ['state' => 'valid-state', 'code' => 'bad-code']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');
    }
}
