<?php

namespace Tests\Feature;

use Tests\TestCase;

class GoogleRateLimitTest extends TestCase
{
    public function test_browsers_on_the_same_ip_have_independent_oauth_allowances(): void
    {
        config(['services.google.client_id' => null]);
        $cookie = config('session.cookie');
        $firstBrowser = $this->get('/login')->getCookie($cookie)->getValue();
        $secondBrowser = $this->get('/login')->getCookie($cookie)->getValue();
        $this->assertNotSame($firstBrowser, $secondBrowser);
        $this->withCredentials()->withCookie($cookie, $firstBrowser);

        // With Google disabled, reaching the controller returns 503 without an external call.
        for ($i = 0; $i < 8; $i++) {
            $this->postJson('/auth/google/start')->assertStatus(503);
        }
        $this->postJson('/auth/google/start')->assertTooManyRequests();
        $this->getJson('/auth/google/callback')->assertTooManyRequests();

        $this->withCookie($cookie, $secondBrowser)->postJson('/auth/google/start')->assertStatus(503);
        $this->withCookie($cookie, $firstBrowser)->postJson('/auth/google/start')->assertTooManyRequests();
    }
}
