<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RevenueCat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Deleting and reinstalling the app must not hand out a fresh set of free
 * scans. The app sends a device_id that outlives it (Keychain / ANDROID_ID).
 */
class DeviceFreeScansTest extends TestCase
{
    use RefreshDatabase;

    private const DEVICE = 'a3f1c9e07b2d4e58a3f1c9e07b2d4e58a3f1c9e07b2d4e58a3f1c9e07b2d4e58';

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(RevenueCat::class)->shouldReceive('sync');
    }

    private function anonymous(string $installId, ?string $deviceId = self::DEVICE)
    {
        return $this->postJson('/api/auth/anonymous', array_filter([
            'install_id' => $installId,
            'device_id' => $deviceId,
        ]));
    }

    private function scan(User $user, int $count): void
    {
        foreach (range(1, $count) as $i) {
            $user->translations()->create(['lang' => 'EN', 'result' => "scan $i"]);
        }
    }

    public function test_reinstall_gets_the_same_anonymous_account_back(): void
    {
        $first = $this->anonymous('install-one-1111')->assertOk();
        $user = User::findOrFail($first->json('user.id'));
        $this->scan($user, 5);

        $second = $this->anonymous('install-two-2222')->assertOk();

        $this->assertSame($user->id, $second->json('user.id'));
        $this->assertSame($first->json('rc_user_id'), $second->json('rc_user_id'));
        $this->assertSame('install-two-2222', $user->fresh()->install_id);
        $this->assertSame(1, User::count());

        $this->withToken($second->json('token'))->getJson('/api/subscription')
            ->assertJsonPath('data.free_left', 0)
            ->assertJsonPath('data.can_translate', false);
    }

    public function test_device_id_is_never_sent_back(): void
    {
        $this->anonymous('install-one-1111')->assertOk()
            ->assertJsonMissingPath('user.device_id');
    }

    public function test_without_a_device_id_a_new_install_is_a_new_account(): void
    {
        $a = $this->anonymous('install-one-1111', null)->assertOk();
        $b = $this->anonymous('install-two-2222', null)->assertOk();

        $this->assertNotSame($a->json('user.id'), $b->json('user.id'));
    }

    public function test_a_different_phone_is_a_different_account(): void
    {
        $a = $this->anonymous('install-one-1111')->assertOk();
        $b = $this->anonymous('install-two-2222', str_repeat('b', 64))->assertOk();

        $this->assertNotSame($a->json('user.id'), $b->json('user.id'));
    }

    public function test_free_scans_are_shared_by_every_account_on_the_phone(): void
    {
        // Used the free scans, then signed in with Google on this phone.
        $google = User::factory()->create(['auth_provider' => 'google', 'device_id' => self::DEVICE]);
        $this->scan($google, 4);

        // Signed out, or reinstalled: no anonymous account to reuse.
        $fresh = $this->anonymous('install-two-2222')->assertOk();
        $this->assertNotSame($google->id, $fresh->json('user.id'));

        $this->withToken($fresh->json('token'))->getJson('/api/subscription')
            ->assertJsonPath('data.free_left', 1);
    }

    public function test_an_existing_install_reports_its_device_on_the_subscription_read(): void
    {
        $user = User::factory()->create(['auth_provider' => 'anonymous', 'install_id' => 'old-install-0000']);
        $this->scan($user, 5);

        $this->actingAs($user, 'sanctum')
            ->withHeader('X-Device-Id', self::DEVICE)
            ->getJson('/api/subscription')->assertOk();
        $this->assertSame(self::DEVICE, $user->fresh()->device_id);

        // Then the app is deleted and installed again.
        $again = $this->anonymous('install-new-3333')->assertOk();
        $this->assertSame($user->id, $again->json('user.id'));
    }

    public function test_a_malformed_device_header_is_ignored(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->withHeader('X-Device-Id', 'short')
            ->getJson('/api/subscription')->assertOk();

        $this->assertNull($user->fresh()->device_id);
    }

    public function test_a_signed_in_account_is_never_handed_out_anonymously(): void
    {
        $google = User::factory()->create(['auth_provider' => 'google', 'device_id' => self::DEVICE]);

        $res = $this->anonymous('install-two-2222')->assertOk();

        $this->assertNotSame($google->id, $res->json('user.id'));
        $this->assertSame('anonymous', $res->json('user.auth_provider'));
    }
}
