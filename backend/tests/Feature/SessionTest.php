<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class SessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_writes_require_a_csrf_token_outside_testing(): void
    {
        $this->app['env'] = 'local';

        try {
            $this->postJson('/api/v1/register')->assertStatus(419);
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_browser_session_lifecycle(): void
    {
        $password = 'example-password-123';

        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->get('/sanctum/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN');
        $this->postJson('/api/v1/register', [
            'name' => 'Nadia',
            'email' => ' NADIA@example.test ',
            'password' => $password,
            'role' => 'admin',
        ])->assertCreated()->assertExactJson([
            'data' => ['name' => 'Nadia', 'email' => 'nadia@example.test'],
        ]);

        $this->assertTrue(Hash::check($password, User::sole()->password));
        $this->postJson('/api/v1/login', [
            'email' => 'nadia@example.test',
            'password' => 'not-the-password',
        ])->assertUnprocessable();
        $this->postJson('/api/v1/login', [
            'email' => 'NADIA@example.test',
            'password' => $password,
        ])->assertOk();
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', 'nadia@example.test');
        $this->postJson('/api/v1/logout')->assertNoContent();
        auth()->forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }
}
