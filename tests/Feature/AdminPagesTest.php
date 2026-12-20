<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
    }

    /** Like the app, which sends events before it has an account: tied by install, user_id left empty. */
    private function event(User $user, string $name, array $props = [], string $locale = 'pt-BR', string $platform = 'android', ?Carbon $at = null): void
    {
        if ($user->install_id === null) {
            $user->forceFill(['install_id' => 'install-'.$user->id])->save();
        }

        DB::table('analytics_events')->insert([
            'event_uid' => (string) Str::uuid(),
            'install_id' => $user->install_id,
            'user_id' => null,
            'name' => $name,
            'props' => json_encode($props),
            'platform' => $platform,
            'locale' => $locale,
            'created_at' => $at ?? now(),
            'updated_at' => $at ?? now(),
        ]);
    }

    /** A RevenueCat webhook event as we store it. */
    private function storeEvent(string $type, string $store, array $payload, Carbon $at, string $environment = 'PRODUCTION', string $product = 'braille_premium_monthly'): void
    {
        DB::table('subscription_events')->insert([
            'event_id' => (string) Str::uuid(),
            'rc_user_id' => $payload['original_app_user_id'],
            'type' => $type,
            'product_id' => $product,
            'store' => $store,
            'environment' => $environment,
            'payload' => json_encode(['type' => $type, 'store' => $store, 'environment' => $environment, ...$payload]),
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    private function subscribe(User $user, string $periodType, array $attributes = []): Subscription
    {
        return Subscription::create([
            'user_id' => $user->id,
            'rc_user_id' => 'rc-'.$user->id,
            'store' => 'play_store',
            'period_type' => $periodType,
            'status' => 'active',
            'is_active' => true,
            'environment' => 'PRODUCTION',
            'expires_at' => now()->addMonth(),
            ...$attributes,
        ]);
    }

    public function test_dashboard_reports_the_period_against_the_one_before(): void
    {
        $this->travelTo(Carbon::parse('2026-11-19 12:00:00'));

        $paying = User::factory()->create(['auth_provider' => 'google', 'role' => 'Teacher']);
        $anonymous = User::factory()->create(['auth_provider' => 'anonymous']);
        $iphone = User::factory()->create(['role' => 'Teacher']);
        $nowhere = User::factory()->create(['role' => 'Parent']);
        $lastMonth = User::factory()->create();
        $this->subscribe($paying, 'normal');
        $this->subscribe($anonymous, 'trial');
        // Neither a sandbox purchase nor an expired one is a paying subscriber.
        $this->subscribe(User::factory()->create(), 'normal', ['environment' => 'SANDBOX']);
        $this->subscribe(User::factory()->create(), 'normal', ['expires_at' => now()->subDays(2)]);

        $paying->translations()->create(['lang' => 'EN', 'result' => 'Hello', 'result_json' => json_encode(['engine' => 'device']), 'rating' => 1]);
        $paying->translations()->create(['lang' => 'EN', 'result' => '', 'rating' => -1]);
        $anonymous->translations()->create(['lang' => 'DE', 'result' => 'Hallo']);

        // Four new installs in the 30 days (three today), one in the 30 before.
        $this->event($paying, 'app_opened', ['is_first_open' => true]);
        $this->event($paying, 'scan_completed');
        $this->event($anonymous, 'app_opened', ['is_first_open' => true]);
        $this->event($nowhere, 'app_opened', ['is_first_open' => true], 'en');
        $this->event($iphone, 'app_opened', ['is_first_open' => true], 'de-DE', 'ios', now()->subDays(5));
        $this->event($lastMonth, 'app_opened', ['is_first_open' => true], 'pt-BR', 'android', now()->subDays(40));
        // How they heard: a changed answer counts once, as the last one; an
        // install from before the period does not count at all.
        $this->event($paying, 'onboarding_answered', ['question' => 'role', 'answer' => 'Teacher']);
        $this->event($paying, 'onboarding_answered', ['question' => 'heard_from', 'answer' => 'YouTube']);
        $this->event($paying, 'onboarding_answered', ['question' => 'heard_from', 'answer' => 'Store search']);
        $this->event($anonymous, 'onboarding_answered', ['question' => 'heard_from', 'answer' => 'YouTube']);
        $this->event($nowhere, 'onboarding_answered', ['question' => 'heard_from', 'answer' => 'YouTube'], 'en');
        $this->event($lastMonth, 'onboarding_answered', ['question' => 'heard_from', 'answer' => 'TikTok'], 'pt-BR', 'android', now()->subDays(40));

        // RevenueCat: a trial today, a converted trial, a lifetime buy, a refund
        // today, a purchase last month, and a sandbox one that must not count.
        $this->storeEvent('INITIAL_PURCHASE', 'PLAY_STORE', ['original_app_user_id' => 'rc-a', 'period_type' => 'TRIAL', 'price' => 0, 'country_code' => 'BR'], now());
        $this->storeEvent('RENEWAL', 'APP_STORE', ['original_app_user_id' => 'rc-b', 'period_type' => 'NORMAL', 'price' => 29.99, 'is_trial_conversion' => true, 'takehome_percentage' => 0.7, 'country_code' => 'US'], now()->subDays(3));
        $this->storeEvent('NON_RENEWING_PURCHASE', 'APP_STORE', ['original_app_user_id' => 'rc-c', 'price' => 49.99, 'takehome_percentage' => 0.85, 'country_code' => 'DE'], now()->subDays(2));
        $this->storeEvent('CANCELLATION', 'APP_STORE', ['original_app_user_id' => 'rc-b', 'price' => -29.99, 'takehome_percentage' => 0.7, 'cancel_reason' => 'CUSTOMER_SUPPORT'], now());
        $this->storeEvent('INITIAL_PURCHASE', 'PLAY_STORE', ['original_app_user_id' => 'rc-d', 'period_type' => 'NORMAL', 'price' => 4.99, 'country_code' => 'BR'], now()->subDays(40));
        $this->storeEvent('INITIAL_PURCHASE', 'APP_STORE', ['original_app_user_id' => 'rc-e', 'period_type' => 'NORMAL', 'price' => 4.99], now(), 'SANDBOX');

        // The App Store has reported up to two days ago; Google Play not at all.
        foreach (['2026-11-16', '2026-11-17'] as $day) {
            foreach (['impressions' => 100, 'page_views' => 40, 'downloads' => 10] as $metric => $value) {
                DB::table('store_stats')->insert(['source' => 'asc:test', 'date' => $day, 'platform' => 'ios', 'metric' => $metric, 'country' => 'US', 'value' => $value, 'updated_at' => now()]);
            }
        }

        $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('period.key', '30d')
                ->where('period.from', '2026-10-21')
                ->where('period.previousFrom', '2026-09-21')
                ->where('period.previousTo', '2026-10-20')
                // active
                ->where('kpis.0.value', 4)->where('kpis.0.previous', 1)->where('kpis.0.today', 3)
                ->has('kpis.0.series', 30)
                // new users
                ->where('kpis.1.value', 4)->where('kpis.1.previous', 1)->where('kpis.1.today', 3)
                // paid: the converted trial and the lifetime buy, once each
                ->where('kpis.2.key', 'paid')
                ->where('kpis.2.value', 2)->where('kpis.2.previous', 1)->where('kpis.2.today', 0)
                ->where('kpis.2.now', 1)
                // trials
                ->where('kpis.3.value', 1)->where('kpis.3.today', 1)->where('kpis.3.now', 1)
                // translations
                ->where('kpis.4.value', 3)->where('kpis.4.previous', 0)->where('kpis.4.today', 3)
                // earnings: 29.99 + 49.99 - 29.99 refunded; after the store's cut 42.49
                ->where('kpis.5.key', 'earnings')
                ->where('kpis.5.value', 49.99)->where('kpis.5.previous', 4.99)->where('kpis.5.today', -29.99)
                ->where('kpis.5.proceeds', 42.49)
                ->has('growth', 30)
                ->where('growth.29', ['date' => '2026-11-19', 'installsIos' => 0, 'installsAndroid' => 3, 'trialsIos' => 0, 'trialsAndroid' => 1])
                ->where('growth.24.installsIos', 1)
                ->where('translationVolume.total', 3)
                ->where('translationVolume.found', 2)
                ->where('translationVolume.points.29', ['date' => '2026-11-19', 'found' => 2, 'empty' => 1])
                ->where('countries.rows.0', ['code' => 'BR', 'installs' => 2, 'ios' => 0, 'android' => 2, 'previous' => 1, 'trials' => 1])
                ->where('countries.rows.1.code', 'DE')
                ->where('countries.unplaced', 1)
                ->where('countries.total', 4)
                ->where('newUsersBy.platform', [['key' => 'ios', 'count' => 1, 'previous' => 0], ['key' => 'android', 'count' => 3, 'previous' => 1]])
                ->where('newUsersBy.role', [['key' => 'Teacher', 'count' => 2], ['key' => 'Parent', 'count' => 1], ['key' => null, 'count' => 1]])
                ->where('newUsersBy.heardFrom', [['key' => 'YouTube', 'count' => 2], ['key' => 'Store search', 'count' => 1], ['key' => null, 'count' => 1]])
                ->where('newUsersBy.language.0', ['key' => 'pt', 'count' => 2])
                // iOS stops on the store's last day; Android has no store data yet
                ->where('funnel.platforms.0.platform', 'ios')
                ->where('funnel.platforms.0.to', '2026-11-17')
                ->where('funnel.platforms.0.steps', [
                    ['key' => 'impressions', 'count' => 200],
                    ['key' => 'page_views', 'count' => 80],
                    ['key' => 'downloads', 'count' => 20],
                    ['key' => 'first_opens', 'count' => 1],
                    ['key' => 'trials', 'count' => 0],
                    ['key' => 'paid', 'count' => 2],
                ])
                ->where('funnel.platforms.1.hasStoreData', false)
                ->where('funnel.platforms.1.to', '2026-11-19')
                ->where('funnel.platforms.1.steps.1.count', null)
                ->where('funnel.platforms.1.steps.3.count', 3)
                ->where('funnel.platforms.1.steps.4.count', 1)
                ->where('brailleLanguages.0.lang', 'EN')
                ->has('subscriptionEvents', 6)
            );
    }

    public function test_dashboard_draws_a_portrait_of_who_pays(): void
    {
        $this->travelTo(Carbon::parse('2026-11-19 12:00:00'));

        $teacher = User::factory()->create(['rc_user_id' => 'rc-t', 'auth_provider' => 'google', 'role' => 'Teacher', 'use_case' => 'Teaching']);
        $buyer = User::factory()->create(['rc_user_id' => 'rc-b', 'auth_provider' => 'anonymous']);

        // The teacher installs, answers, scans twice, starts a trial a day
        // later from onboarding, scans three more times, and converts.
        $this->event($teacher, 'app_opened', ['is_first_open' => true], 'en-US', 'ios', now()->subDays(10));
        $this->event($teacher, 'onboarding_answered', ['question' => 'heard_from', 'answer' => 'YouTube'], 'en-US', 'ios', now()->subDays(10));
        $this->event($teacher, 'trial_started', ['placement' => 'onboarding'], 'en-US', 'ios', now()->subDays(9));
        foreach ([10, 10, 5, 4, 1] as $daysAgo) {
            $scan = $teacher->translations()->create(['lang' => 'EN2', 'result' => 'Hi']);
            DB::table('translations')->where('id', $scan->id)->update(['created_at' => now()->subDays($daysAgo)->addHour()]);
        }
        $this->storeEvent('INITIAL_PURCHASE', 'APP_STORE', ['original_app_user_id' => 'rc-t', 'period_type' => 'TRIAL', 'price' => 0, 'country_code' => 'US'], now()->subDays(9), product: 'braille_premium_yearly');
        $this->storeEvent('RENEWAL', 'APP_STORE', ['original_app_user_id' => 'rc-t', 'period_type' => 'NORMAL', 'price' => 29.99, 'is_trial_conversion' => true, 'country_code' => 'US'], now()->subDays(2), product: 'braille_premium_yearly');

        // Someone in Germany buys lifetime right away when out of free scans.
        $this->event($buyer, 'app_opened', ['is_first_open' => true], 'de-DE', 'android', now()->subDays(3));
        $this->event($buyer, 'purchase_completed', ['placement' => 'scan_gate'], 'de-DE', 'android', now()->subDays(1));
        $this->storeEvent('NON_RENEWING_PURCHASE', 'PLAY_STORE', ['original_app_user_id' => 'rc-b', 'price' => 49.99, 'country_code' => 'DE'], now()->subDays(1), product: 'braille_premium_lifetime');

        // A payer with no account here, and one from before the period.
        $this->storeEvent('INITIAL_PURCHASE', 'PLAY_STORE', ['original_app_user_id' => 'rc-x', 'period_type' => 'NORMAL', 'price' => 4.99, 'country_code' => 'BR'], now());
        $this->storeEvent('INITIAL_PURCHASE', 'PLAY_STORE', ['original_app_user_id' => 'rc-old', 'period_type' => 'NORMAL', 'price' => 4.99, 'country_code' => 'BR'], now()->subDays(40));

        $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.paid.summary.people', 3)
                ->where('customers.paid.summary.revenue', 84.97)
                ->where('customers.paid.summary.linked', 2)
                ->where('customers.paid.summary.signedIn', 1)
                // the teacher saw 2 scans before buying, the buyer none
                ->where('customers.paid.summary.medianScansBefore', 1)
                ->where('customers.paid.by.country', [['key' => 'BR', 'count' => 1], ['key' => 'DE', 'count' => 1], ['key' => 'US', 'count' => 1]])
                ->where('customers.paid.by.heardFrom', [['key' => 'YouTube', 'count' => 1], ['key' => null, 'count' => 2]])
                ->where('customers.paid.by.paywall', [['key' => 'onboarding', 'count' => 1], ['key' => 'scan_gate', 'count' => 1], ['key' => null, 'count' => 1]])
                // newest first: the unmatched payer today, then the buyer, then the teacher
                ->where('customers.paid.people.0.userId', null)
                ->where('customers.paid.people.1.plan', 'Lifetime')
                ->where('customers.paid.people.1.path', 'Paid straight away')
                ->where('customers.paid.people.1.daysToBuy', 2)
                ->where('customers.paid.people.2', fn ($teacherRow) => $teacherRow['userId'] === $teacher->id
                    && $teacherRow['country'] === 'US'
                    && $teacherRow['plan'] === 'Yearly'
                    && $teacherRow['price'] === 29.99
                    && $teacherRow['path'] === 'After a free trial'
                    && $teacherRow['role'] === 'Teacher'
                    && $teacherRow['useCase'] === 'Teaching'
                    && $teacherRow['heardFrom'] === 'YouTube'
                    && $teacherRow['paywall'] === 'onboarding'
                    && $teacherRow['language'] === 'en'
                    && $teacherRow['account'] === 'google'
                    && $teacherRow['daysToBuy'] === 1
                    && $teacherRow['scansBefore'] === 2
                    && $teacherRow['scansAfter'] === 3
                    && $teacherRow['brailleLanguage'] === 'EN2')
                // the teacher's trial started in the period and converted
                ->where('customers.trial.summary.people', 1)
                ->where('customers.trial.summary.converted', 1)
                ->where('customers.trial.people.0.converted', true)
            );
    }

    public function test_dashboard_follows_the_paywall_to_the_store_sheet(): void
    {
        $this->travelTo(Carbon::parse('2026-11-19 12:00:00'));
        [$a, $b, $c, $d, $e] = User::factory()->count(5)->create()->all();
        $tap = ['placement' => 'onboarding', 'currency' => 'USD', 'trial_days' => 7, 'intro_eligibility' => 'eligible'];

        // Android: one cancels then starts a trial, one gets a store error,
        // one taps and never hears back, one only looks (plans failed).
        $this->event($a, 'paywall_viewed', ['placement' => 'onboarding', 'has_error' => false], 'en-US', 'android', now()->subDays(2));
        $this->event($a, 'paywall_cta_tapped', $tap, 'en-US', 'android', now()->subDays(2));
        $this->event($a, 'purchase_cancelled', $tap, 'en-US', 'android', now()->subDays(2));
        $this->event($a, 'trial_started', $tap, 'en-US', 'android', now()->subDays(1));
        $this->event($b, 'paywall_viewed', ['placement' => 'scan_gate', 'has_error' => false], 'pt-BR', 'android', now()->subDays(2));
        $this->event($b, 'paywall_cta_tapped', ['placement' => 'scan_gate', 'currency' => 'BRL'], 'pt-BR', 'android', now()->subDays(2));
        $this->event($b, 'purchase_failed', ['placement' => 'scan_gate', 'message' => 'Payment declined'], 'pt-BR', 'android', now()->subDays(2));
        $this->event($c, 'paywall_viewed', ['placement' => 'onboarding', 'has_error' => false], 'en-US', 'android', now()->subDays(1));
        $this->event($c, 'paywall_cta_tapped', [...$tap, 'trial_days' => 0], 'en-US', 'android', now()->subDays(1));
        $this->event($d, 'paywall_viewed', ['placement' => 'onboarding', 'has_error' => true], 'en-US', 'android', now()->subDays(1));
        // iPhone: one look, no tap. Old events fall outside the period.
        $this->event($e, 'paywall_viewed', ['placement' => 'onboarding', 'has_error' => false], 'en-US', 'ios', now()->subDays(1));
        $this->event($e, 'paywall_cta_tapped', $tap, 'en-US', 'ios', now()->subDays(60));

        $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['range' => '30d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('paywall.0.platform', 'ios')
                ->where('paywall.0.viewed', 1)
                ->where('paywall.0.tapped', 0)
                ->where('paywall.1.platform', 'android')
                ->where('paywall.1.viewed', 4)
                ->where('paywall.1.loadErrors', 1)
                ->where('paywall.1.tapped', 3)
                ->where('paywall.1.outcomes', [
                    ['key' => 'trial', 'count' => 1], ['key' => 'bought', 'count' => 0], ['key' => 'failed', 'count' => 1],
                    ['key' => 'cancelled', 'count' => 0], ['key' => 'none', 'count' => 1],
                ])
                ->where('paywall.1.failures', [['key' => 'Payment declined', 'count' => 1]])
                ->where('paywall.1.trialShown', [['key' => 'not_shown', 'count' => 1], ['key' => 'shown', 'count' => 1], ['key' => null, 'count' => 1]])
                ->where('paywall.1.placements.0', ['key' => 'onboarding', 'viewed' => 3, 'tapped' => 2, 'started' => 1])
                ->where('paywall.1.currencies.0', ['key' => 'USD', 'viewed' => 0, 'tapped' => 2, 'started' => 1])
            );
    }

    public function test_dashboard_follows_the_whats_new_stories(): void
    {
        [$a, $b, $c, $d] = User::factory()->count(4)->create()->all();
        $id = '2026-12-documents';
        $shown = ['id' => $id, 'stories' => 6];

        // Watched to the end and rated; the store page opened.
        $this->event($a, 'whats_new_shown', $shown, 'en-US', 'ios', now()->subDays(2));
        $this->event($a, 'whats_new_closed', ['id' => $id, 'how' => 'rate', 'story' => 'rate', 'seen' => 6], 'en-US', 'ios', now()->subDays(2));
        $this->event($a, 'rate_app_opened', ['source' => 'whats_new'], 'en-US', 'ios', now()->subDays(2));
        // Closed on the third story.
        $this->event($b, 'whats_new_shown', $shown, 'pt-BR', 'android', now()->subDays(1));
        $this->event($b, 'whats_new_closed', ['id' => $id, 'how' => 'close', 'story' => 'pdf', 'seen' => 3], 'pt-BR', 'android', now()->subDays(1));
        // Said not now at the end.
        $this->event($c, 'whats_new_shown', $shown, 'en-US', 'android', now()->subDays(1));
        $this->event($c, 'whats_new_closed', ['id' => $id, 'how' => 'later', 'story' => 'rate', 'seen' => 6], 'en-US', 'android', now()->subDays(1));
        // Left the app with them open; and a rating from the profile, not counted.
        $this->event($d, 'whats_new_shown', $shown, 'en-US', 'android', now()->subDays(1));
        $this->event($d, 'rate_app_opened', ['source' => 'profile'], 'en-US', 'android', now()->subDays(1));

        $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['range' => '30d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('whatsNew', 1)
                ->where('whatsNew.0.id', $id)
                ->where('whatsNew.0.shown', 4)
                ->where('whatsNew.0.platforms', [['key' => 'ios', 'count' => 1], ['key' => 'android', 'count' => 3]])
                ->where('whatsNew.0.reached.0', ['key' => 'A big update is here', 'count' => 4])
                ->where('whatsNew.0.reached.2', ['key' => 'Share as a PDF', 'count' => 3])
                ->where('whatsNew.0.reached.3', ['key' => 'Crop and straighten', 'count' => 2])
                ->where('whatsNew.0.reached.5.count', 2)
                ->where('whatsNew.0.how', [
                    ['key' => 'rate', 'count' => 1], ['key' => 'later', 'count' => 1], ['key' => 'close', 'count' => 1],
                    ['key' => 'swipe', 'count' => 0], ['key' => 'back', 'count' => 0], ['key' => 'none', 'count' => 1],
                ])
                ->where('whatsNew.0.rated', 1)
                ->where('whatsNew.0.storeOpened', 1)
                ->where('whatsNew.0.leftAt', [['key' => 'pdf', 'count' => 1]])
            );
    }

    public function test_dashboard_counts_taps_on_the_brailloo_cards(): void
    {
        [$a, $b, $c] = User::factory()->count(3)->create()->all();

        // Saw the home card and tapped it twice; then once more from Profile.
        $this->event($a, 'brailloo_offered', ['placement' => 'home'], 'en-US', 'ios', now()->subDays(2));
        $this->event($a, 'brailloo_opened', ['placement' => 'home'], 'en-US', 'ios', now()->subDays(2));
        $this->event($a, 'brailloo_opened', ['placement' => 'home'], 'en-US', 'ios', now()->subDays(2));
        $this->event($a, 'brailloo_opened', ['placement' => 'profile'], 'en-US', 'ios', now()->subDays(1));
        // Saw the home card and closed it.
        $this->event($b, 'brailloo_offered', ['placement' => 'home'], 'en-GB', 'android', now()->subDays(1));
        $this->event($b, 'brailloo_dismissed', ['placement' => 'home'], 'en-GB', 'android', now()->subDays(1));
        // Only from Profile.
        $this->event($c, 'brailloo_opened', ['placement' => 'profile'], 'de-DE', 'android', now()->subDays(1));

        $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['range' => '30d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('brailloo.taps', 4)
                ->where('brailloo.people', 2)
                ->where('brailloo.placements', [
                    ['key' => 'home', 'offered' => 2, 'dismissed' => 1, 'taps' => 2, 'people' => 1],
                    ['key' => 'profile', 'offered' => null, 'dismissed' => null, 'taps' => 2, 'people' => 2],
                ])
                ->where('brailloo.platforms', [['key' => 'ios', 'count' => 3], ['key' => 'android', 'count' => 1]])
                ->where('brailloo.bucket', 'day')
                ->where('brailloo.days', fn ($days) => collect($days)->sum('count') === 4 && count($days) === 30)
            );
    }

    public function test_dashboard_says_why_the_paywall_plans_did_not_load(): void
    {
        $this->travelTo(Carbon::parse('2026-11-19 12:00:00'));
        [$old, $failed, $recovered, $buyer] = User::factory()->count(4)->create()->all();
        $why = ['error_code' => 'storeProblemError', 'error_detail' => 'BILLING_UNAVAILABLE'];

        // An app from before 4.8 says only that it failed; 4.8 says why, also
        // after "Try again"; a retry that loads the plans is not a failure.
        $this->event($old, 'paywall_viewed', ['placement' => 'onboarding', 'has_error' => true], 'ru-RU', 'android', now()->subDays(1));
        $this->event($failed, 'paywall_viewed', ['placement' => 'onboarding', 'has_error' => true, 'error_code' => 'empty'], 'ru-RU', 'android', now()->subDays(1));
        $this->event($failed, 'paywall_plans_retried', ['placement' => 'onboarding', 'plans_loaded' => false, ...$why], 'ru-RU', 'android', now()->subDays(1));
        $this->event($recovered, 'paywall_viewed', ['placement' => 'onboarding', 'has_error' => true, ...$why], 'en-US', 'android', now()->subDays(1));
        $this->event($recovered, 'paywall_plans_retried', ['placement' => 'onboarding', 'plans_loaded' => true], 'en-US', 'android', now()->subDays(1));
        // A store failure from 4.8 is grouped by code, not by translated text.
        $this->event($buyer, 'paywall_viewed', ['placement' => 'onboarding', 'has_error' => false], 'de-DE', 'android', now()->subDays(1));
        $this->event($buyer, 'paywall_cta_tapped', ['placement' => 'onboarding', 'currency' => 'EUR', 'payment_note' => true], 'de-DE', 'android', now()->subDays(1));
        $this->event($buyer, 'purchase_failed', ['placement' => 'onboarding', 'message' => 'Kauf nicht erlaubt', 'error_code' => 'purchaseNotAllowedError'], 'de-DE', 'android', now()->subDays(1));

        $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['range' => '30d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('paywall.1.viewed', 4)
                ->where('paywall.1.loadErrors', 2)
                ->where('paywall.1.loadReasons', [['key' => 'storeProblemError — BILLING_UNAVAILABLE', 'count' => 1], ['key' => null, 'count' => 1]])
                ->where('paywall.1.failures', [['key' => 'purchaseNotAllowedError', 'count' => 1]])
            );
    }

    public function test_dashboard_period_can_be_a_preset_or_custom_dates(): void
    {
        $this->travelTo(Carbon::parse('2026-11-19 12:00:00'));
        $this->actingAs($this->admin, 'admin');

        $this->get(route('admin.dashboard', ['range' => '7d']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('period.key', '7d')
                ->where('period.from', '2026-11-13')
                ->where('period.previousTo', '2026-11-12')
                ->has('growth', 7)
            );

        // Reversed dates are swapped and a range past today stops today.
        $this->get(route('admin.dashboard', ['from' => '2026-12-31', 'to' => '2026-11-01']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('period.key', 'custom')
                ->where('period.from', '2026-11-01')
                ->where('period.to', '2026-11-19')
                ->where('period.days', 19)
                ->where('period.previousFrom', '2026-10-13')
                ->where('period.includesToday', true)
            );

        // A year is charted by week: the first bucket starts on the period's
        // first day, the rest on Mondays.
        $this->get(route('admin.dashboard', ['range' => '12m']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('period.bucket', 'week')
                ->where('growth.0.date', '2025-11-20')
                ->where('growth.1.date', '2025-11-24')
            );

        $this->get(route('admin.dashboard', ['range' => 'nonsense']))
            ->assertInertia(fn (Assert $page) => $page->where('period.key', '30d'));
    }

    public function test_users_can_be_filtered_by_plan_role_and_search(): void
    {
        // Fixed names and emails: a random one could contain the ID searched for below.
        $paying = User::factory()->create(['name' => 'Paying Person', 'email' => 'paying@example.com', 'role' => 'Teacher']);
        $trial = User::factory()->create(['name' => 'Trial Person', 'email' => 'trial@example.com', 'role' => null]);
        User::factory()->create(['name' => 'Free Person', 'email' => 'free@example.com', 'role' => 'Parent']);
        $this->subscribe($paying, 'normal');
        $this->subscribe($trial, 'trial');

        $total = fn (array $query) => $this->actingAs($this->admin, 'admin')
            ->get(route('admin.users', $query))
            ->assertOk()
            ->viewData('page')['props']['users']['total'];

        $this->assertSame(1, $total(['plan' => ['paid']]));
        $this->assertSame(1, $total(['plan' => ['trial']]));
        $this->assertSame(1, $total(['plan' => ['free']]));
        $this->assertSame(1, $total(['role' => ['unknown']]));
        $this->assertSame(2, $total(['role' => ['Teacher', 'Parent']]));
        $this->assertSame(1, $total(['search' => 'Paying']));
        $this->assertSame(1, $total(['search' => (string) $trial->id]));
    }

    public function test_users_and_subscriptions_show_and_filter_by_country(): void
    {
        $brazil = User::factory()->create();
        $nowhere = User::factory()->create();
        User::factory()->create();
        $this->event($brazil, 'app_opened');
        $this->event($nowhere, 'app_opened', [], 'en');
        $this->subscribe($brazil, 'trial');

        $props = fn (string $route, array $query) => $this->actingAs($this->admin, 'admin')
            ->get(route($route, $query))
            ->assertOk()
            ->viewData('page')['props'];

        $users = $props('admin.users', ['country' => ['BR']]);
        $this->assertSame(1, $users['users']['total']);
        $this->assertSame('BR', $users['users']['data'][0]['country']);
        $this->assertSame(['BR' => 1], $users['countryCounts']);
        $this->assertSame(2, $props('admin.users', ['country' => ['unknown']])['users']['total']);

        $subscriptions = $props('admin.subscriptions', ['country' => ['BR']]);
        $this->assertSame(1, $subscriptions['subscriptions']['total']);
        $this->assertSame('BR', $subscriptions['subscriptions']['data'][0]['country']);
        $this->assertSame(0, $props('admin.subscriptions', ['country' => ['US']])['subscriptions']['total']);
    }

    public function test_user_detail_returns_profile_and_recent_translations(): void
    {
        $user = User::factory()->create();
        $this->event($user, 'app_opened');
        $user->translations()->create(['lang' => 'EN', 'result' => 'Hi', 'result_marked' => 'results/a.marked.jpg']);

        $this->actingAs($this->admin, 'admin')->getJson(route('admin.users.show', $user))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.plan', 'free')
            ->assertJsonPath('data.country', 'BR')
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.events_count', 1)
            ->assertJsonPath('data.translations.0.engine', 'server')
            ->assertJsonPath('data.translations.0.image_url', 'http://109.123.251.227:8000/results/a.marked.jpg');
    }

    public function test_translations_can_be_filtered_by_engine_result_and_rating(): void
    {
        $user = User::factory()->create();
        $user->translations()->create(['lang' => 'EN', 'result' => 'Read', 'result_json' => json_encode(['engine' => 'device']), 'rating' => 1]);
        $user->translations()->create(['lang' => 'EN', 'result' => '']);
        $user->translations()->create(['lang' => 'DE', 'result' => 'Gelesen', 'rating' => -1]);

        $total = fn (array $query) => $this->actingAs($this->admin, 'admin')
            ->get(route('admin.translations', $query))
            ->assertOk()
            ->viewData('page')['props']['translations']['total'];

        $this->assertSame(1, $total(['engine' => ['device']]));
        $this->assertSame(2, $total(['engine' => ['server']]));
        $this->assertSame(1, $total(['result' => ['empty']]));
        $this->assertSame(2, $total(['result' => ['read']]));
        $this->assertSame(1, $total(['rating' => ['down']]));
        $this->assertSame(1, $total(['lang' => ['DE']]));
        $this->assertSame(1, $total(['search' => 'Gelesen']));
        $this->assertSame(3, $total(['user_id' => $user->id]));
    }

    public function test_translation_detail_reports_the_recogniser(): void
    {
        $translation = User::factory()->create()->translations()->create([
            'lang' => 'EN',
            'result' => 'Hi',
            'result_json' => json_encode(['engine' => 'device', 'backend' => 'coreml', 'width' => 10, 'height' => 20, 'timings' => ['detect_ms' => 5],
                'cells' => [[1, 2, 3, 4, 7, 0.9, 0.5]]]),
            'result_marked' => 'https://braillerecognition.alfocus.uz/storage/scans/a.jpg',
        ]);

        $this->actingAs($this->admin, 'admin')->getJson(route('admin.translations.show', $translation))
            ->assertOk()
            ->assertJsonPath('data.engine', 'device')
            ->assertJsonPath('data.backend', 'coreml')
            ->assertJsonPath('data.size', '10×20')
            ->assertJsonPath('data.timings.detect_ms', 5)
            ->assertJsonPath('data.photo_url', 'https://braillerecognition.alfocus.uz/storage/scans/a.jpg')
            ->assertJsonPath('data.marked_url', null)
            ->assertJsonPath('data.cells.0', [1, 2, 3, 4, 7]);
    }

    public function test_a_phone_scan_can_be_read_in_another_language_without_saving_it(): void
    {
        $reader = tempnam(sys_get_temp_dir(), 'reader');
        chmod($reader, 0755);
        config(['braille.reader.bin' => $reader]);
        Process::fake(['*' => Process::result(json_encode(['RU' => ['text' => 'привет', 'braille' => '⠏⠗']]))]);

        $translation = User::factory()->create()->translations()->create([
            'lang' => 'EN',
            'result' => 'hello',
            'result_json' => json_encode(['engine' => 'device', 'width' => 10, 'height' => 20, 'cells' => [[1, 2, 3, 4, 7]],
                'lang_guess' => ['best' => 'EN', 'margin' => 2.5, 'scores' => ['RU' => -5.0, 'EN' => -3.9]]]),
        ]);

        $this->actingAs($this->admin, 'admin')->getJson(route('admin.translations.show', $translation))
            ->assertJsonPath('data.lang_scores.0.lang', 'EN')
            ->assertJsonPath('data.detect_margin', 2.5)
            ->assertJsonPath('data.readable_langs.0', 'EN');

        $this->actingAs($this->admin, 'admin')->getJson(route('admin.translations.read', [$translation, 'lang' => 'RU']))
            ->assertOk()
            ->assertJsonPath('data.text', 'привет');

        Process::assertRan(fn ($process) => $process->command[0] === $reader
            && json_decode($process->input, true)['langs'] === ['RU']
            && json_decode($process->input, true)['cells'] === [[1, 2, 3, 4, 7]]);
        $this->assertSame('hello', $translation->fresh()->result);

        $this->actingAs($this->admin, 'admin')->getJson(route('admin.translations.read', [$translation, 'lang' => 'XX']))
            ->assertUnprocessable();
        unlink($reader);
    }

    public function test_scans_without_cells_cannot_be_read_again(): void
    {
        $translation = User::factory()->create()->translations()->create(['lang' => 'EN', 'result' => 'hello', 'result_marked' => 'results/a.jpg']);

        $this->actingAs($this->admin, 'admin')->getJson(route('admin.translations.show', $translation))
            ->assertJsonPath('data.readable_langs', []);
        $this->actingAs($this->admin, 'admin')->getJson(route('admin.translations.read', [$translation, 'lang' => 'RU']))
            ->assertUnprocessable();
    }

    public function test_subscriptions_leave_out_rows_with_no_purchase(): void
    {
        $this->subscribe(User::factory()->create(), 'trial');
        Subscription::create(['user_id' => User::factory()->create()->id, 'rc_user_id' => 'rc-x', 'status' => 'inactive']);

        $this->actingAs($this->admin, 'admin')->get(route('admin.subscriptions', ['period_type' => ['trial']]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('subscriptions')
                ->where('subscriptions.total', 1)
                ->where('facetCounts.status.active', 1)
            );
    }

    public function test_every_page_needs_an_admin(): void
    {
        foreach (['admin.dashboard', 'admin.users', 'admin.translations', 'admin.subscriptions', 'admin.settings.password'] as $route) {
            $this->get(route($route))->assertRedirect(route('admin.login'));
        }
    }
}
