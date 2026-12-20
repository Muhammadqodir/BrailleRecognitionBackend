<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RevenueCat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FreeScansTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // GET /api/subscription re-checks a non-subscriber with RevenueCat.
        $this->mock(RevenueCat::class)->shouldReceive('sync');
    }

    public function test_new_user_gets_five_free_scans(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->getJson('/api/subscription')
            ->assertOk()
            ->assertJsonPath('data.can_translate', true)
            ->assertJsonPath('data.free_limit', 5)
            ->assertJsonPath('data.free_left', 5);
    }

    public function test_only_scans_that_found_braille_use_one(): void
    {
        $user = User::factory()->create();
        foreach (['a', 'b', 'c', '', '  '] as $text) {
            $user->translations()->create(['lang' => 'EN', 'result' => $text]);
        }
        $user->translations()->create(['lang' => 'EN']);

        $this->actingAs($user, 'sanctum')->getJson('/api/subscription')
            ->assertJsonPath('data.free_left', 2)
            ->assertJsonPath('data.can_translate', true);
    }

    public function test_paywall_after_the_fifth(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 5) as $i) {
            $user->translations()->create(['lang' => 'EN', 'result' => "scan $i"]);
        }

        $this->actingAs($user, 'sanctum')->getJson('/api/subscription')
            ->assertJsonPath('data.free_left', 0)
            ->assertJsonPath('data.can_translate', false);
    }

    public function test_braille_day_window_raises_the_limit_and_then_closes(): void
    {
        config([
            'services.revenuecat.free_scans' => 3,
            'services.revenuecat.free_scans_promo' => [
                'count' => 10,
                'from' => '2027-01-03T11:00:00Z',
                'to' => '2027-01-12T10:00:00Z',
            ],
        ]);
        $user = User::factory()->create();
        foreach (['a', 'b', 'c', 'd'] as $text) {
            $user->translations()->create(['lang' => 'EN', 'result' => $text]);
        }

        $this->travelTo('2027-01-02T12:00:00Z');
        $this->actingAs($user, 'sanctum')->getJson('/api/subscription')
            ->assertJsonPath('data.free_limit', 3)
            ->assertJsonPath('data.free_left', 0)
            ->assertJsonPath('data.can_translate', false);

        $this->travelTo('2027-01-04T05:00:00Z');
        $this->actingAs($user, 'sanctum')->getJson('/api/subscription')
            ->assertJsonPath('data.free_limit', 10)
            ->assertJsonPath('data.free_left', 6)
            ->assertJsonPath('data.can_translate', true);

        // Afterwards the scans used in the window still count.
        $this->travelTo('2027-01-12T10:00:01Z');
        $this->actingAs($user, 'sanctum')->getJson('/api/subscription')
            ->assertJsonPath('data.free_limit', 3)
            ->assertJsonPath('data.free_left', 0);
    }

    public function test_the_onboarding_scan_is_free_once_per_phone(): void
    {
        $user = User::factory()->create(['device_id' => 'phone-1']);
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/translations', ['lang' => 'EN', 'result' => 'first', 'onboarding' => true])
            ->assertCreated()->assertJsonPath('data.onboarding', true);
        $this->getJson('/api/subscription')->assertJsonPath('data.free_left', 5);

        // Sending the flag again does not make a second one free.
        $this->postJson('/api/translations', ['lang' => 'EN', 'result' => 'second', 'onboarding' => true])
            ->assertJsonPath('data.onboarding', false);
        $this->getJson('/api/subscription')->assertJsonPath('data.free_left', 4);

        // Nor does a reinstall on the same phone (a new anonymous account).
        $again = User::factory()->create(['device_id' => 'phone-1']);
        $this->actingAs($again, 'sanctum')
            ->postJson('/api/translations', ['lang' => 'EN', 'result' => 'third', 'onboarding' => true])
            ->assertJsonPath('data.onboarding', false);
        $this->getJson('/api/subscription')->assertJsonPath('data.free_left', 3);
    }

    public function test_an_onboarding_scan_that_read_nothing_leaves_the_free_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/translations', ['lang' => 'EN', 'result' => '', 'onboarding' => true]);
        $this->postJson('/api/translations', ['lang' => 'EN', 'result' => 'read', 'onboarding' => true])
            ->assertJsonPath('data.onboarding', true);
        $this->getJson('/api/subscription')->assertJsonPath('data.free_left', 5);
    }
}
