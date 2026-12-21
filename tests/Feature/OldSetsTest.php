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
        $this->assertSame('done', $train->status);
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
                ->has('training', 2));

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

        // Once a page is checked (saved or skipped), a new review starts at the first one not checked yet...
        $this->actingAs($admin, 'admin')->postJson(route('admin.labeling.skip', $train), ['reason' => 'not_braille'])->assertOk();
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

    public function test_a_bad_manifest_line_is_reported_and_not_imported(): void
    {
        $dir = $this->folder();
        File::append("{$dir}/manifest.jsonl", json_encode(['stem' => 'x', 'source' => 'phone', 'origin' => 'old_train', 'split' => 'train', 'file' => 'images/a.jpg', 'width' => 1, 'height' => 1, 'cells' => []])."\n");
        File::append("{$dir}/manifest.jsonl", json_encode(['stem' => 'y', 'source' => 'dsbi', 'origin' => 'old_train', 'split' => 'train', 'file' => '../a.jpg', 'width' => 1, 'height' => 1, 'cells' => []])."\n");

        $this->artisan('labels:import-old', ['dir' => $dir])->expectsOutputToContain('"bad":2')->assertFailed();
        $this->assertSame(2, LabelPage::count());
    }
}
