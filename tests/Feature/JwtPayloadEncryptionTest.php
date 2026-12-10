<?php

namespace Tests\Feature;

use App\Services\PayloadCipher;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JwtPayloadEncryptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_returns_a_jwt_and_encrypted_responses_decrypt(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'admin@krantierp.com',
            'password' => 'admin123',
        ]);

        $login->assertOk();
        $token = $login->json('token');
        $key = $login->json('payload_key');

        $this->assertIsString($token);
        $this->assertSame(2, substr_count($token, '.'));
        $this->assertTrue(PayloadCipher::validKey($key));
        $login->assertJsonPath('user.email', 'admin@krantierp.com');

        $encrypted = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Payload-Encryption' => '1',
            'Accept' => 'application/json',
        ])->getJson('/api/auth/me');

        $encrypted->assertOk();
        $encrypted->assertJsonPath('encrypted', true);

        $me = json_decode(PayloadCipher::decrypt($encrypted->json(), $key), true);
        $this->assertSame('admin@krantierp.com', $me['user']['email']);

        $plain = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Payload-Encryption' => '',
            'Accept' => 'application/json',
        ])->getJson('/api/auth/me');
        $plain->assertOk();
        $plain->assertJsonPath('user.email', 'admin@krantierp.com');
    }

    public function test_encrypted_request_body_is_decrypted_before_validation(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'admin@krantierp.com',
            'password' => 'admin123',
        ]);
        $token = $login->json('token');
        $key = $login->json('payload_key');

        $envelope = PayloadCipher::encrypt(json_encode([
            'name' => 'Encrypted Customer',
            'phone' => '9999900000',
        ]), $key);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Payload-Encryption' => '1',
            'Accept' => 'application/json',
        ])->postJson('/api/customers', $envelope);

        $response->assertCreated();
        $response->assertJsonPath('encrypted', true);

        $plain = json_decode(PayloadCipher::decrypt($response->json(), $key), true);
        $this->assertSame('Customer created successfully.', $plain['message']);
        $this->assertSame('Encrypted Customer', $plain['customer']['name']);
        $this->assertDatabaseHas('customers', ['name' => 'Encrypted Customer']);
    }

    public function test_encrypted_blank_optional_fields_do_not_fail_validation(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'admin@krantierp.com',
            'password' => 'admin123',
        ]);
        $token = $login->json('token');
        $key = $login->json('payload_key');

        $envelope = PayloadCipher::encrypt(json_encode([
            'name' => 'Blank Optional Customer',
            'email' => '',
            'phone' => '   ',
            'country_id' => '',
            'state_id' => '',
            'city_id' => '',
        ]), $key);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Payload-Encryption' => '1',
            'Accept' => 'application/json',
        ])->postJson('/api/customers', $envelope);

        $response->assertCreated();
        $this->assertDatabaseHas('customers', [
            'name' => 'Blank Optional Customer',
            'email' => null,
            'phone' => null,
            'country_id' => null,
        ]);
    }

    public function test_revoked_jwt_is_rejected(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'admin@krantierp.com',
            'password' => 'admin123',
        ]);
        $token = $login->json('token');

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_web_login_stores_jwt_and_payload_key_in_the_session(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $response = $this->withSession(['login_captcha' => 'AB23K'])->post('/login', [
            'email' => 'admin@krantierp.com',
            'password' => 'admin123',
            'captcha' => 'AB23K',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertIsString(session('api_token'));
        $this->assertSame(2, substr_count(session('api_token'), '.'));
        $this->assertTrue(PayloadCipher::validKey(session('payload_key')));
    }
}
