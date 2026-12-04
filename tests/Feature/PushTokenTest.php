<?php

namespace Tests\Feature;

use App\Models\PushToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PushTokenTest extends TestCase
{
    use RefreshDatabase;

    private function postToken(User $user, array $body)
    {
        return $this->actingAs($user, 'sanctum')->postJson('/api/push-token', $body);
    }

    public function test_token_is_saved_and_moves_with_the_install(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->postToken($a, ['token' => 'tok-1', 'platform' => 'ios', 'allowed' => false, 'locale' => 'ru', 'app_version' => '4.7.0'])->assertOk();
        $this->assertDatabaseHas('push_tokens', ['token' => 'tok-1', 'user_id' => $a->id, 'allowed' => false]);

        // The same install signs in as someone else and allows notifications.
        $this->postToken($b, ['token' => 'tok-1', 'platform' => 'ios', 'allowed' => true])->assertOk();
        $this->assertSame(1, PushToken::count());
        $this->assertDatabaseHas('push_tokens', ['token' => 'tok-1', 'user_id' => $b->id, 'allowed' => true]);
    }

    public function test_token_needs_sign_in_and_valid_fields(): void
    {
        $this->postJson('/api/push-token', ['token' => 'x', 'platform' => 'ios', 'allowed' => true])->assertUnauthorized();
        $this->postToken(User::factory()->create(), ['token' => 'x', 'platform' => 'web', 'allowed' => true])->assertUnprocessable();
    }

    public function test_send_reaches_allowed_installs_and_drops_expired_tokens(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $pem);
        $path = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($path, json_encode(['client_email' => 'x@y.iam.gserviceaccount.com', 'private_key' => $pem, 'project_id' => 'proj']));
        config(['services.fcm.service_account_path' => $path]);

        $u = User::factory()->create();
        PushToken::create(['user_id' => $u->id, 'token' => 'good', 'platform' => 'android', 'allowed' => true, 'locale' => 'ru']);
        PushToken::create(['user_id' => $u->id, 'token' => 'old', 'platform' => 'ios', 'allowed' => true, 'locale' => 'ru-RU']);
        PushToken::create(['user_id' => $u->id, 'token' => 'denied', 'platform' => 'ios', 'allowed' => false, 'locale' => 'ru']);
        PushToken::create(['user_id' => $u->id, 'token' => 'english', 'platform' => 'ios', 'allowed' => true, 'locale' => 'en']);

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'at']),
            'fcm.googleapis.com/*' => function ($request) {
                return $request['message']['token'] === 'old'
                    ? Http::response(['error' => ['status' => 'NOT_FOUND', 'message' => 'Requested entity was not found.', 'details' => [['errorCode' => 'UNREGISTERED']]]], 404)
                    : Http::response(['name' => 'projects/proj/messages/1']);
            },
        ]);

        $this->artisan('push:send', ['--lang' => 'ru', '--title' => 'T', '--body' => 'B', '--dry-run' => true])
            ->expectsOutput('2 install(s) match.')->assertSuccessful();
        Http::assertNothingSent();

        $this->artisan('push:send', ['--lang' => 'ru', '--title' => 'T', '--body' => 'B'])
            ->expectsOutput('Sent 1, removed 1 expired token(s), failed 0.')->assertSuccessful();

        $this->assertDatabaseMissing('push_tokens', ['token' => 'old']);
        $this->assertNotNull(PushToken::where('token', 'good')->value('last_sent_at'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'projects/proj/messages:send')
            && $r['message']['notification'] === ['title' => 'T', 'body' => 'B']);
        @unlink($path);
    }
}
