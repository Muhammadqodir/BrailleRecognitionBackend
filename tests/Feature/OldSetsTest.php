<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\LabelPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OldSetsTest extends TestCase
{
    use RefreshDatabase;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/old-sets-'.uniqid();
        // Old photos are copied under storage/app: keep them out of the real one.
        $this->app->useStoragePath("{$this->tmp}/storage");
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    /** An import folder: one old train page (2025 app scan) and one benchmark page with an awkward name. */
    private function folder(): string
    {
        $dir = "{$this->tmp}/in";
        File::ensureDirectoryExists("{$dir}/images");
        foreach (['a' => [400, 300], 'b' => [200, 100]] as $name => [$w, $h]) {
            imagejpeg(imagecreatetruecolor($w, $h), "{$dir}/images/{$name}.jpg");
        }
        $rows = [
            ['stem' => 'temp01_02_2025_10_00_00', 'source' => 'app_2025', 'origin' => 'old_train', 'split' => 'train', 'file' => 'images/a.jpg',
                'width' => 400, 'height' => 300, 'cells' => [[10, 10, 30, 40, 1], [40, 10, 60, 40, 63]]],
            ['stem' => 'uploaded test+1 (x)', 'source' => 'angelina', 'origin' => 'angelina_uploaded_test', 'split' => 'test', 'file' => 'images/b.jpg',
                'width' => 200, 'height' => 100, 'cells' => [[5, 5, 25, 35, 7]]],
        ];
        File::put("{$dir}/manifest.jsonl", implode("\n", array_map('json_encode', $rows))."\n");

        return $dir;
    }

    public function test_old_sets_are_imported_shown_editable_and_exported(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $dir = $this->folder();

        $this->artisan('labels:import-old', ['dir' => $dir, '--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, LabelPage::count());
        $this->artisan('labels:import-old', ['dir' => $dir])->expectsOutputToContain('"added":2')->assertSuccessful();
        $train = LabelPage::where('stem', 'temp01_02_2025_10_00_00')->firstOrFail();
        $bench = LabelPage::where('source', 'angelina')->firstOrFail();
        $this->assertNull($train->translation_id);
        // The app scan's cells were never checked: it is to label until someone saves it.
        $this->assertSame('todo', $train->status);
        $this->assertSame('done', $bench->status);
        $this->assertCount(2, $train->cellList());
        $this->assertFileExists(storage_path('app/'.$bench->image_path));
        $this->assertStringNotContainsString(' ', $bench->image_path);

        // On the Dataset page, with the summary of what training uses; the source filter finds them.
        $this->actingAs($admin, 'admin')->get(route('admin.dataset', ['source' => ['angelina']]))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('dataset')
                ->has('pages.data', 1)
                ->where('pages.data.0.source', 'angelina')
                ->where('pages.data.0.origin', 'angelina_uploaded_test')
                ->where('pages.data.0.translation_id', null)
                ->where('pages.data.0.cells', 1)
                ->where('sourceCounts.app_2025', 1)
                ->has('training', 1));

        // The editor opens them; the photo is served to admins only.
        $this->actingAs($admin, 'admin')->getJson(route('admin.labeling.show', $train))
            ->assertOk()
            ->assertJsonPath('data.translation_id', null)
            ->assertJsonPath('data.source', 'app_2025')
            ->assertJsonPath('data.width', 400)
            ->assertJsonPath('data.cells.1.4', 63)
            ->assertJsonPath('data.photo_url', route('admin.labeling.photo', $train));
        $this->actingAs($admin, 'admin')->get(route('admin.labeling.photo', $train))->assertOk();
        auth('admin')->logout();
        $this->get(route('admin.labeling.photo', $train))->assertRedirect();

        // A fix saved there stays when the sets are imported again; it goes to the same set's next page.
        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.labeling.save', $train), ['cells' => [[10, 10, 30, 40, 3]], 'seconds' => 5])
            ->assertOk()
            ->assertJsonPath('next_id', null);
        $this->artisan('labels:import-old', ['dir' => $dir])->expectsOutputToContain('"updated":1,"kept":1')->assertSuccessful();
        $this->assertSame([[10, 10, 30, 40, 3]], $train->refresh()->cellList());

        // The daily queue job runs past them.
        $this->artisan('labels:queue')->expectsOutputToContain('Added 0 pages, re-scored 0.')->assertSuccessful();

        // The queue's progress and labeled cells are the phone scans' only...
        $this->actingAs($admin, 'admin')->get(route('admin.labeling'))
            ->assertInertia(fn (Assert $p) => $p->where('stats.train.done', 0)->where('stats.cells', 0)->where('startId', null)
                // ...but reviewing them is work: its time and the page checked today count.
                ->where('stats.seconds', 5)->where('stats.today', 1));

        // The usual export leaves them out; --old writes them under their own names, benchmarks by name.
        $this->artisan('labels:export', ['dir' => "{$this->tmp}/hl"])->expectsOutputToContain('"train":0,"val":0,"test":0')->assertSuccessful();
        $this->artisan('labels:export', ['dir' => "{$this->tmp}/old", '--old' => true])->assertSuccessful();
        $this->assertFileExists("{$this->tmp}/old/det/images/train/temp01_02_2025_10_00_00.jpg");
        $this->assertSame("0 0.05 0.083333 0.05 0.1\n", File::get("{$this->tmp}/old/det/labels/train/temp01_02_2025_10_00_00.txt"));
        $patterns = json_decode(File::get("{$this->tmp}/old/bench/angelina_uploaded_test/patterns/uploaded test+1 (x).patterns.json"), true);
        $this->assertSame([200, 100], $patterns['image_size']);
        $this->assertSame(7, $patterns['cells'][0]['pattern']);
        $this->assertFileExists("{$this->tmp}/old/bench/angelina_uploaded_test/images/uploaded test+1 (x).jpg");
    }

    public function test_review_walks_the_pages_the_dataset_filters_pick_in_their_order(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $this->artisan('labels:import-old', ['dir' => $this->folder()])->assertSuccessful();
        $train = LabelPage::where('origin', 'old_train')->firstOrFail();
        $bench = LabelPage::where('origin', 'angelina_uploaded_test')->firstOrFail();

        // Same filters and order as the table: by id, oldest first.
        $this->actingAs($admin, 'admin')
            ->get(route('admin.labeling', ['review' => 1, 'source' => ['app_2025', 'angelina'], 'sort' => 'id', 'direction' => 'asc']))
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('labeling')
                ->where('review.ids', [$train->id, $bench->id])
                ->where('startId', $train->id)
                ->where('returnUrl', null)
                ->where('review.returnUrl', route('admin.dataset', ['source' => ['app_2025', 'angelina'], 'sort' => 'id', 'direction' => 'asc'])));

        // A reload keeps its place; a page outside the filters starts from the first.
        $this->actingAs($admin, 'admin')
            ->get(route('admin.labeling', ['review' => 1, 'source' => ['angelina', 'app_2025'], 'sort' => 'id', 'direction' => 'asc', 'page' => $bench->id]))
            ->assertInertia(fn (Assert $p) => $p->where('startId', $bench->id)->where('review.query', 'source%5B0%5D=angelina&source%5B1%5D=app_2025&sort=id&direction=asc&review=1'));
        $this->actingAs($admin, 'admin')
            ->get(route('admin.labeling', ['review' => 1, 'origin' => ['old_train'], 'page' => $bench->id]))
            ->assertInertia(fn (Assert $p) => $p->where('review.ids', [$train->id])->where('startId', $train->id));

        // Nothing picked: no page.
        $this->actingAs($admin, 'admin')
            ->get(route('admin.labeling', ['review' => 1, 'source' => ['dsbi']]))
            ->assertInertia(fn (Assert $p) => $p->where('review.ids', [])->where('startId', null));

        // Without review, the labeling page is the queue as before.
        $this->actingAs($admin, 'admin')->get(route('admin.labeling'))->assertInertia(fn (Assert $p) => $p->where('review', null));

        // Once a page is checked, a new review starts at the first one not checked yet...
        $this->actingAs($admin, 'admin')->putJson(route('admin.labeling.save', $train), ['cells' => [[5, 5, 25, 35, 7]]])->assertOk();
        $all = ['review' => 1, 'source' => ['app_2025', 'angelina'], 'sort' => 'id', 'direction' => 'asc'];
        $this->actingAs($admin, 'admin')->get(route('admin.labeling', $all))
            ->assertInertia(fn (Assert $p) => $p->where('review.ids', [$train->id, $bench->id])->where('review.checked', [$train->id])->where('startId', $bench->id));
        // ...and the Checked filter leaves checked pages out, on the table and in the review.
        $this->actingAs($admin, 'admin')->get(route('admin.labeling', [...$all, 'checked' => ['no']]))
            ->assertInertia(fn (Assert $p) => $p->where('review.ids', [$bench->id])->where('review.checked', []));
        $this->actingAs($admin, 'admin')->get(route('admin.dataset', ['source' => ['app_2025', 'angelina'], 'checked' => ['yes']]))
            ->assertInertia(fn (Assert $p) => $p->has('pages.data', 1)->where('pages.data.0.id', $train->id)
                ->where('checkedCounts', ['yes' => 1, 'no' => 1])->where('filters.checked', ['yes']));
        // All checked: it starts from the top.
        $this->actingAs($admin, 'admin')->putJson(route('admin.labeling.save', $bench), ['cells' => [[5, 5, 25, 35, 7]]])->assertOk();
        $this->actingAs($admin, 'admin')->get(route('admin.labeling', $all))->assertInertia(fn (Assert $p) => $p->where('startId', $train->id));
    }

    public function test_skipped_pages_are_out_of_the_dataset_until_asked_for(): void
    {
        $this->artisan('labels:import-old', ['dir' => $this->folder()])->assertSuccessful();
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $train = LabelPage::query()->where('origin', 'old_train')->firstOrFail();
        $bench = LabelPage::query()->where('origin', '!=', 'old_train')->firstOrFail();
        $this->actingAs($admin, 'admin')->postJson(route('admin.labeling.skip', $train), ['reason' => 'not_braille'])->assertOk();

        // Gone from the table, its counts and the review...
        $this->actingAs($admin, 'admin')->get(route('admin.dataset'))
            ->assertInertia(fn (Assert $p) => $p->has('pages.data', 1)->where('pages.data.0.id', $bench->id)
                ->where('sourceCounts', [$bench->source => 1])->where('splitCounts', [$bench->split => 1])
                ->where('checkedCounts', ['yes' => 0, 'no' => 1])->where('statusCounts', ['done' => 1, 'skipped' => 1])
                ->has('training', 1));
        $this->actingAs($admin, 'admin')->get(route('admin.labeling', ['review' => 1]))
            ->assertInertia(fn (Assert $p) => $p->where('review.ids', [$bench->id]));

        // ...but still there under the Skipped status and by its number, to undo a wrong skip.
        foreach ([['status' => ['skipped']], ['search' => $train->id]] as $query) {
            $this->actingAs($admin, 'admin')->get(route('admin.dataset', $query))
                ->assertInertia(fn (Assert $p) => $p->has('pages.data', 1)->where('pages.data.0.id', $train->id));
        }
        $this->actingAs($admin, 'admin')->putJson(route('admin.labeling.save', $train), ['cells' => [[5, 5, 25, 35, 7]]])->assertOk();
        $this->actingAs($admin, 'admin')->get(route('admin.dataset'))->assertInertia(fn (Assert $p) => $p->has('pages.data', 2));
    }

    public function test_the_grid_shows_turned_and_cropped_pictures_to_admins(): void
    {
        $this->artisan('labels:import-old', ['dir' => $this->folder()])->assertSuccessful();
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $page = LabelPage::where('origin', 'old_train')->firstOrFail();
        $size = fn () => array_slice(getimagesize($page->refresh()->thumbFile()), 0, 2);

        $this->get($page->thumbUrl())->assertRedirect();
        $this->actingAs($admin, 'admin')->get($page->thumbUrl())->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame([400, 300], $size());
        $before = $page->thumbUrl();
        $page->update(['rotation' => 90]);
        $this->assertSame([300, 400], $size());
        $page->update(['crop' => [10, 20, 210, 120]]);
        $this->assertSame([200, 100], $size());
        $this->assertNotSame($before, $page->thumbUrl());

        // A large photo is made smaller; a crop of it keeps the detail it can.
        imagejpeg(imagecreatetruecolor(4000, 3000), $page->photoFile());
        $page->update(['rotation' => 270, 'crop' => null]);
        $this->assertSame([960, 1280], $size());
        $page->update(['crop' => [500, 1000, 2500, 2000]]);
        $this->assertSame([1280, 640], $size());

        // A tag no longer in use is not shown, nor sent back by the editor.
        $page->update(['tags' => ['side_light', 'plate']]);
        $this->actingAs($admin, 'admin')->getJson(route('admin.labeling.show', $page))->assertJsonPath('data.tags', ['plate']);

        // The view picked last stays.
        $this->actingAs($admin, 'admin')->get(route('admin.dataset', ['view' => 'grid']))
            ->assertInertia(fn (Assert $p) => $p->where('filters.view', 'grid')->where('pages.data.0.thumb_url', fn ($url) => str_contains($url, '/thumb?v=')));
        $this->actingAs($admin, 'admin')->get(route('admin.dataset'))->assertInertia(fn (Assert $p) => $p->where('filters.view', 'grid'));
    }

    public function test_a_skip_can_be_taken_back_without_counting_as_checked(): void
    {
        $this->artisan('labels:import-old', ['dir' => $this->folder()])->assertSuccessful();
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $page = LabelPage::where('origin', 'old_train')->firstOrFail();
        $this->actingAs($admin, 'admin');

        $this->postJson(route('admin.labeling.unskip', $page))->assertStatus(409);
        $this->postJson(route('admin.labeling.skip', $page), ['reason' => 'other'])->assertOk();
        $this->postJson(route('admin.labeling.unskip', $page), ['labeled_at' => null])->assertOk()->assertJsonPath('data.status', 'todo');
        $page->refresh();
        $this->assertNull($page->labeled_at);
        $this->assertNull($page->admin_id);
        $this->assertCount(2, $page->cellList());

        // Checked before the skip: it keeps that time.
        $this->postJson(route('admin.labeling.skip', $page), ['reason' => 'other'])->assertOk();
        $this->postJson(route('admin.labeling.unskip', $page), ['labeled_at' => '2026-12-21T10:00:00.000000Z'])->assertOk()->assertJsonPath('data.status', 'done');
        $this->assertSame('2026-12-21T10:00:00+00:00', $page->refresh()->labeled_at->utc()->toIso8601String());
        $this->assertSame($admin->id, $page->admin_id);
    }

    public function test_next_page_does_not_jump_over_pages_when_tagged_ones_leave_the_filter(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $ids = collect(range(1, 25))->map(fn ($i) => LabelPage::create([
            'source' => 'dsbi', 'origin' => 'old_train', 'stem' => "p{$i}", 'image_path' => 'x.jpg', 'width' => 10, 'height' => 10,
            'split' => 'train', 'status' => 'done', 'cells' => '[]',
        ])->id);
        $this->actingAs($admin, 'admin');
        $list = ['tag' => ['none'], 'sort' => 'id', 'direction' => 'asc', 'per_page' => 10];

        // Three of the first ten get a tag, so they are no longer "no tags".
        $this->patchJson(route('admin.dataset.tags'), ['ids' => $ids->take(3)->all(), 'tag' => 'two_sided', 'on' => true])->assertOk();
        $this->get(route('admin.dataset', [...$list, 'page' => 2, 'shift' => 3]))
            ->assertInertia(fn (Assert $p) => $p->where('pages.data.0.id', $ids[10])->has('pages.data', 10)
                ->where('pages.total', 22)->where('pages.last_page', 3)
                ->where('pages.next_page_url', fn ($url) => str_contains($url, 'shift=3') && str_contains($url, 'page=3')));
        $this->get(route('admin.dataset', [...$list, 'page' => 3, 'shift' => 3]))
            ->assertInertia(fn (Assert $p) => $p->where('pages.data.0.id', $ids[20])->has('pages.data', 5)->where('pages.next_page_url', null));
    }

    public function test_ready_shows_only_the_pages_training_and_testing_use(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
        $page = fn (string $stem, string $source, ?string $origin, string $split, string $status, bool $checked) => LabelPage::create([
            'source' => $source, 'origin' => $origin, 'stem' => $stem, 'image_path' => 'x.jpg', 'width' => 10, 'height' => 10,
            'split' => $split, 'status' => $status, 'cells' => '[]', 'labeled_at' => $checked ? now() : null,
        ])->id;
        $ready = [
            $page('a', 'app_2025', 'old_train', 'train', 'done', true),
            $page('b', 'app_2025', 'old_val', 'val', 'done', true),
            $page('c', 'angelina', 'old_train', 'train', 'done', false),
            $page('d', 'dsbi', 'dsbi_scans', 'test', 'done', false),
            $page('e', 'phone', null, 'train', 'done', true),
            $page('f', 'phone', null, 'test', 'done', true),
        ];
        $page('g', 'app_2025', 'old_train', 'train', 'done', false);
        $page('h', 'app_2025', 'old_train', 'train', 'skipped', true);
        $page('i', 'angelina', 'old_val', 'val', 'done', false);
        $page('j', 'phone', null, 'train', 'todo', false);
        $this->actingAs($admin, 'admin');

        $list = ['ready' => 1, 'sort' => 'id', 'direction' => 'asc'];
        $this->get(route('admin.dataset', $list))->assertInertia(fn (Assert $p) => $p
            ->where('pages.data', fn ($rows) => collect($rows)->pluck('id')->all() === $ready)
            ->where('readyCount', 6)->where('filters.ready', true));
        $this->get(route('admin.dataset', [...$list, 'split' => ['test']]))->assertInertia(fn (Assert $p) => $p->has('pages.data', 2));
        $this->get(route('admin.labeling', [...$list, 'review' => 1]))->assertInertia(fn (Assert $p) => $p
            ->where('review.ids', $ready)->where('review.query', fn ($q) => str_contains($q, 'ready=1')));
        $this->get(route('admin.dataset'))->assertInertia(fn (Assert $p) => $p->where('filters.ready', null)->where('pages.total', 9));
    }

    public function test_a_bad_manifest_line_is_reported_and_not_imported(): void
    {
        $dir = $this->folder();
        File::append("{$dir}/manifest.jsonl", json_encode(['stem' => 'x', 'source' => 'phone', 'origin' => 'old_train', 'split' => 'train', 'file' => 'images/a.jpg', 'width' => 1, 'height' => 1, 'cells' => []])."\n");
        File::append("{$dir}/manifest.jsonl", json_encode(['stem' => 'y', 'source' => 'dsbi', 'origin' => 'old_train', 'split' => 'train', 'file' => '../a.jpg', 'width' => 1, 'height' => 1, 'cells' => []])."\n");

        $this->artisan('labels:import-old', ['dir' => $dir])->expectsOutputToContain('"bad":2')->assertFailed();
        $this->assertSame(2, LabelPage::count());
    }
}
