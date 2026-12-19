<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StoreRanksTest extends TestCase
{
    use RefreshDatabase;

    private function day(string $date, ?int $appStore, ?int $play): array
    {
        return [
            'date' => $date,
            'checked_at' => $date.'T10:00:00+00:00',
            'rows' => [
                ['store' => 'app_store', 'country' => 'us', 'keyword' => 'Braille Translator', 'rank' => $appStore, 'source' => 'web',
                    'top' => [['id' => '1517369095', 'name' => 'Braille Scanner'], ['id' => '1669110413', 'name' => 'Us']]],
                ['store' => 'google_play', 'country' => 'us', 'keyword' => 'braille translator', 'rank' => $play, 'source' => 'web', 'top' => []],
                ['store' => 'google_play', 'country' => 'us', 'keyword' => 'braille', 'rank' => null, 'source' => 'error', 'top' => []],
            ],
        ];
    }

    public function test_the_checker_needs_the_token(): void
    {
        config(['services.rank_tracker.token' => 'secret']);

        $this->postJson('/api/internal/store-ranks', $this->day('2026-12-18', 3, 2))->assertUnauthorized();
        $this->postJson('/api/internal/store-ranks', $this->day('2026-12-18', 3, 2), ['Authorization' => 'Bearer nope'])->assertUnauthorized();

        config(['services.rank_tracker.token' => '']);
        $this->postJson('/api/internal/store-ranks', $this->day('2026-12-18', 3, 2), ['Authorization' => 'Bearer '])->assertUnauthorized();
        $this->assertSame(0, DB::table('store_ranks')->count());
    }

    public function test_a_day_is_saved_and_a_repost_replaces_it(): void
    {
        config(['services.rank_tracker.token' => 'secret']);
        $auth = ['Authorization' => 'Bearer secret'];

        $this->postJson('/api/internal/store-ranks', $this->day('2026-12-18', 4, 2), $auth)->assertOk()->assertJson(['saved' => 2]);
        $this->postJson('/api/internal/store-ranks', $this->day('2026-12-18', 3, null), $auth)->assertOk();

        // The failed lookup is not stored; keywords are lower-cased.
        $this->assertSame(2, DB::table('store_ranks')->count());
        $this->assertDatabaseHas('store_ranks', ['store' => 'app_store', 'keyword' => 'braille translator', 'rank' => 3]);
        $this->assertDatabaseHas('store_ranks', ['store' => 'google_play', 'keyword' => 'braille translator', 'rank' => null]);
    }

    public function test_dashboard_shows_the_change_over_the_period(): void
    {
        config(['services.rank_tracker.token' => 'secret']);
        $auth = ['Authorization' => 'Bearer secret'];
        $today = now()->toDateString();
        $weekAgo = now()->subDays(6)->toDateString();

        $this->postJson('/api/internal/store-ranks', $this->day($weekAgo, 1, 2), $auth)->assertOk();
        $this->postJson('/api/internal/store-ranks', $this->day($today, 3, 2), $auth)->assertOk();

        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $this->actingAs($admin, 'admin')->get(route('admin.dashboard', ['range' => '7d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('storeRanks.countries', ['us'])
                ->where('storeRanks.keywords.0.keyword', 'braille translator')
                ->where('storeRanks.keywords.0.app_store.rank', 3)
                ->where('storeRanks.keywords.0.app_store.firstRank', 1)
                ->where('storeRanks.keywords.0.app_store.best', 1)
                ->where('storeRanks.keywords.0.app_store.leader', 'Braille Scanner')
                ->where('storeRanks.keywords.0.google_play.rank', 2)
                ->has('storeRanks.keywords.0.app_store.series', 2)
            );
    }
}
