<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\StoreRankKeyword;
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

        StoreRankKeyword::query()->where('keyword', '!=', 'braille translator')->orWhere('country', '!=', 'us')->delete();

        $this->postJson('/api/internal/store-ranks', $this->day($weekAgo, 1, 2), $auth)->assertOk();
        $this->postJson('/api/internal/store-ranks', $this->day($today, 3, 2), $auth)->assertOk();

        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $this->actingAs($admin, 'admin')->get(route('admin.dashboard', ['range' => '7d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('storeRanks.countries', StoreRankKeyword::COUNTRIES)
                ->has('storeRanks.keywords', 1)
                ->where('storeRanks.keywords.0.keyword', 'braille translator')
                ->where('storeRanks.keywords.0.app_store.rank', 3)
                ->where('storeRanks.keywords.0.app_store.firstRank', 1)
                ->where('storeRanks.keywords.0.app_store.best', 1)
                ->where('storeRanks.keywords.0.app_store.leader', 'Braille Scanner')
                ->where('storeRanks.keywords.0.google_play.rank', 2)
                ->has('storeRanks.keywords.0.app_store.series', 2)
            );
    }

    private function admin(): Admin
    {
        return Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
    }

    public function test_average_covers_found_keywords_and_skips_partial_days(): void
    {
        StoreRankKeyword::query()->delete();
        foreach (['a', 'b', 'c'] as $keyword) {
            StoreRankKeyword::create(['country' => 'us', 'keyword' => $keyword]);
        }
        // On the list for five days; 'new' joined today, so its older check does not count.
        StoreRankKeyword::query()->update(['created_at' => now()->subDays(5)]);
        StoreRankKeyword::create(['country' => 'us', 'keyword' => 'new']);
        StoreRankKeyword::create(['country' => 'us', 'keyword' => 'side', 'in_average' => false]);
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $twoDaysAgo = now()->subDays(2)->toDateString();
        $row = fn ($date, $keyword, $rank) => ['date' => $date, 'store' => 'app_store', 'country' => 'us', 'keyword' => $keyword, 'rank' => $rank, 'source' => 'web'];
        DB::table('store_ranks')->insert([
            $row($twoDaysAgo, 'a', 9),
            $row($yesterday, 'a', 4),
            $row($yesterday, 'b', 6),
            $row($yesterday, 'new', 80),
            $row($today, 'a', 2),
            $row($today, 'b', 5),
            $row($today, 'c', null),
            // Tracked only, and not on the list: neither is in the average.
            $row($today, 'side', 70),
            $row($today, 'removed', 90),
        ]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.dashboard', ['range' => '7d']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('storeRanks.averages.us', 2)
                ->where('storeRanks.averages.us.0.date', $yesterday)
                ->where('storeRanks.averages.us.0.app_store', ['average' => 5, 'found' => 2, 'checked' => 2])
                ->where('storeRanks.averages.us.1.date', $today)
                ->where('storeRanks.averages.us.1.app_store', ['average' => 3.5, 'found' => 2, 'checked' => 3])
                ->where('storeRanks.averages.us.1.google_play', null)
                ->where('storeRanks.keywords.4.inAverage', false)
                ->where('storeRanks.keywords.4.app_store.rank', 70)
            );
    }

    public function test_admin_adds_and_removes_keywords_and_the_checker_reads_the_list(): void
    {
        config(['services.rank_tracker.token' => 'secret']);
        StoreRankKeyword::query()->delete();
        $url = route('admin.store-ranks.keywords');

        $this->post($url, ['country' => 'us', 'keyword' => 'x'])->assertRedirect(route('admin.login'));
        $this->assertSame(0, StoreRankKeyword::count());

        $this->actingAs($this->admin(), 'admin');
        $this->post($url, ['country' => 'us', 'keyword' => '  Braille   Photo '])->assertSessionHasNoErrors();
        $this->post($url, ['country' => 'us', 'keyword' => 'braille photo'])->assertSessionHasErrors('keyword');
        $this->post($url, ['country' => 'us', 'keyword' => '  '])->assertSessionHasErrors('keyword');
        $this->post($url, ['country' => 'zz', 'keyword' => 'braille'])->assertSessionHasErrors('country');
        $this->post($url, ['country' => 'gb', 'keyword' => 'braille photo'])->assertSessionHasNoErrors();

        $this->getJson('/api/internal/store-ranks/keywords')->assertUnauthorized();
        $this->getJson('/api/internal/store-ranks/keywords', ['Authorization' => 'Bearer secret'])->assertOk()->assertExactJson(['keywords' => [
            ['country' => 'us', 'keyword' => 'braille photo'],
            ['country' => 'gb', 'keyword' => 'braille photo'],
        ]]);

        $us = StoreRankKeyword::where('country', 'us')->first();
        $this->assertTrue($us->in_average);
        $this->patch($url.'/'.$us->id, ['in_average' => false])->assertSessionHasNoErrors();
        $this->assertFalse($us->fresh()->in_average);
        $this->patch($url.'/'.$us->id, [])->assertSessionHasErrors('in_average');
        // Still on the checker's list.
        $this->getJson('/api/internal/store-ranks/keywords', ['Authorization' => 'Bearer secret'])->assertJsonCount(2, 'keywords');

        DB::table('store_ranks')->insert(['date' => '2026-12-20', 'store' => 'app_store', 'country' => 'us', 'keyword' => 'braille photo', 'rank' => 4, 'source' => 'web']);
        $this->delete($url.'/'.StoreRankKeyword::where('country', 'us')->value('id'))->assertRedirect();
        $this->assertSame(['gb'], StoreRankKeyword::pluck('country')->all());
        $this->assertSame(1, DB::table('store_ranks')->count());
    }
}
