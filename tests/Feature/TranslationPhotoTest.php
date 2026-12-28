<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\LabelPage;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TranslationPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_recorded_scan_keeps_its_photo_here(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $res = $this->actingAs($user, 'sanctum')->post('/api/translations', [
            'lang' => 'EN2',
            'result' => "The quick\n",
            'result_braille' => "⠠⠞⠓⠑ ⠟⠥⠊⠉⠅\n",
            'result_json' => '{"engine":"device","cells":[]}',
            'image' => UploadedFile::fake()->image('scan.jpg', 800, 600),
        ], ['Accept' => 'application/json']);

        $res->assertCreated();
        $t = Translation::findOrFail($res->json('data.id'));
        $this->assertStringStartsWith('scans/', $t->input_file);
        Storage::disk('public')->assertExists($t->input_file);
        $this->assertSame(Storage::disk('public')->url($t->input_file), $t->result_marked);
        $this->assertSame('{"engine":"device","cells":[]}', $t->result_json);

        // Removing it from history only hides it; the photo stays for
        // labeling until the account itself is deleted.
        $this->actingAs($user, 'sanctum')->deleteJson("/api/translations/{$t->id}")->assertOk();
        Storage::disk('public')->assertExists($t->input_file);
    }

    public function test_scan_can_be_reread_in_another_language(): void
    {
        $user = User::factory()->create();
        $t = $user->translations()->create(['lang' => 'EN', 'result' => 'fyf', 'result_json' => '{}']);

        $this->actingAs($user, 'sanctum')->patchJson("/api/translations/{$t->id}", [
            'lang' => 'RU',
            'result' => 'фыф',
            'result_braille' => '⠋⠽⠋',
            'result_json' => '{"lang_source":"picked"}',
        ])->assertOk();

        $t->refresh();
        $this->assertSame('RU', $t->lang);
        $this->assertSame('фыф', $t->result);
        $this->assertSame('{"lang_source":"picked"}', $t->result_json);

        $other = User::factory()->create();
        $this->actingAs($other, 'sanctum')->patchJson("/api/translations/{$t->id}", ['lang' => 'DE'])
            ->assertNotFound();
        $this->assertSame('RU', $t->refresh()->lang);
    }

    public function test_scan_turned_by_hand_gets_its_turned_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $id = $this->actingAs($user, 'sanctum')->post('/api/translations', [
            'lang' => 'EN',
            'result' => 'junk',
            'result_json' => '{"engine":"device","width":800,"height":600,"cells":[]}',
            'image' => UploadedFile::fake()->image('scan.jpg', 800, 600),
        ], ['Accept' => 'application/json'])->json('data.id');
        $before = Translation::findOrFail($id)->input_file;

        $this->actingAs($user, 'sanctum')->post("/api/translations/{$id}", [
            '_method' => 'PATCH',
            'lang' => 'RU',
            'result' => 'привет',
            'result_braille' => '⠏⠗⠊⠺⠑⠞',
            'result_json' => '{"engine":"device","width":600,"height":800,"manual_turn":90,"cells":[]}',
            'image' => UploadedFile::fake()->image('scan.jpg', 600, 800),
        ], ['Accept' => 'application/json'])->assertOk();

        $t = Translation::findOrFail($id);
        $this->assertNotSame($before, $t->input_file);
        $this->assertStringStartsWith('scans/', $t->input_file);
        Storage::disk('public')->assertExists($t->input_file);
        Storage::disk('public')->assertMissing($before);
        $this->assertSame(Storage::disk('public')->url($t->input_file), $t->result_marked);
        $this->assertSame('привет', $t->result);
        $this->assertStringContainsString('"manual_turn":90', $t->result_json);
    }

    public function test_labeled_scan_keeps_its_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $id = $this->actingAs($user, 'sanctum')->post('/api/translations', [
            'lang' => 'EN',
            'result' => 'junk',
            'result_json' => '{"engine":"device","cells":[]}',
            'image' => UploadedFile::fake()->image('scan.jpg', 800, 600),
        ], ['Accept' => 'application/json'])->json('data.id');
        LabelPage::create(['translation_id' => $id, 'split' => 'train', 'status' => 'todo']);
        $before = Translation::findOrFail($id)->input_file;

        $this->actingAs($user, 'sanctum')->post("/api/translations/{$id}", [
            '_method' => 'PATCH',
            'result' => 'turned',
            'image' => UploadedFile::fake()->image('scan.jpg', 600, 800),
        ], ['Accept' => 'application/json'])->assertStatus(409);

        $t = Translation::findOrFail($id);
        $this->assertSame($before, $t->input_file);
        $this->assertSame('junk', $t->result);
    }

    public function test_thumbs_down_is_saved(): void
    {
        $user = User::factory()->create();
        $t = $user->translations()->create(['lang' => 'EN', 'result' => 'abc']);

        $this->actingAs($user, 'sanctum')->patchJson("/api/translations/{$t->id}", ['rating' => -1])
            ->assertOk();
        $this->assertSame(-1, $t->refresh()->rating);

        $this->actingAs($user, 'sanctum')->patchJson("/api/translations/{$t->id}", ['rating' => 1])
            ->assertOk();
        $this->assertSame(1, $t->refresh()->rating);

        $this->actingAs($user, 'sanctum')->patchJson("/api/translations/{$t->id}", ['rating' => 3])
            ->assertStatus(422);
    }

    public function test_ocr_host_paths_are_kept_as_sent(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/translations', [
            'lang' => 'RU',
            'result' => 'текст',
            'input_file' => 'results/temp.labeled.jpg',
            'result_marked' => 'results/temp.marked.jpg',
        ]);

        $res->assertCreated();
        $this->assertSame('results/temp.marked.jpg', $res->json('data.result_marked'));
    }

    public function test_history_sends_ocr_host_photos_as_absolute_urls(): void
    {
        config(['braille.ocr_host_url' => 'https://example.test/ocr-archive/']);
        $user = User::factory()->create();
        $user->translations()->create(['lang' => 'RU', 'result' => 'a', 'result_marked' => 'results/temp.marked.jpg']);
        $user->translations()->create(['lang' => 'EN', 'result' => 'b', 'result_marked' => 'https://cdn.test/x.jpg']);

        $res = $this->actingAs($user, 'sanctum')->getJson('/api/translations')->assertOk();

        $marked = collect($res->json('data'))->pluck('result_marked')->sort()->values()->all();
        $this->assertSame(['https://cdn.test/x.jpg', 'https://example.test/ocr-archive/results/temp.marked.jpg'], $marked);
        $this->assertSame('results/temp.marked.jpg', $user->translations()->where('lang', 'RU')->value('result_marked'));
    }

    public function test_deleting_a_user_removes_their_photos(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $path = $this->actingAs($user, 'sanctum')->post('/api/translations', [
            'lang' => 'EN',
            'image' => UploadedFile::fake()->image('scan.jpg'),
        ], ['Accept' => 'application/json'])->json('data.input_file');

        Storage::disk('public')->assertExists($path);
        $user->delete();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_non_jpeg_upload_is_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->post('/api/translations', [
            'lang' => 'EN',
            'image' => UploadedFile::fake()->create('x.php', 10, 'text/x-php'),
        ], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_config_defaults_to_device(): void
    {
        $this->getJson('/api/config')->assertOk()
            ->assertExactJson(['ocr_engine' => 'device', 'ocr_fallback_min_cells' => 8]);

        config(['braille.ocr_engine' => 'server']);
        $this->getJson('/api/config')->assertJson(['ocr_engine' => 'server']);
    }

    public function test_admin_lists_show_a_small_copy_that_goes_with_the_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $admin = Admin::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret-pass']);
        $this->actingAs($user, 'sanctum')->post('/api/translations', [
            'lang' => 'EN2', 'result' => 'x', 'result_json' => '{"engine":"device","cells":[]}',
            'image' => UploadedFile::fake()->image('scan.jpg', 800, 600),
        ], ['Accept' => 'application/json'])->assertCreated();
        $t = Translation::firstOrFail();
        $thumb = 'scan-thumbs/'.basename($t->input_file);

        // Made on the first request, for admins only.
        $url = route('admin.translations.thumb', $t);
        $this->assertSame($url, $t->thumbUrl());
        $this->get($url)->assertRedirect(route('admin.login'));
        Storage::disk('public')->assertMissing($thumb);
        $this->actingAs($admin, 'admin')->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame([160, 120], array_slice(getimagesize(Storage::disk('public')->path($thumb)), 0, 2));

        // From then on it is a plain file.
        $this->assertSame(Storage::disk('public')->url($thumb), $t->thumbUrl());
        $this->artisan('scans:thumbs')->expectsOutput('Made 0, could not make 0.')->assertSuccessful();

        $user->delete();
        Storage::disk('public')->assertMissing([$t->input_file, $thumb]);
    }

    public function test_replacing_the_photo_removes_the_old_small_copy(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $old = UploadedFile::fake()->image('a.jpg', 800, 600)->storeAs('scans', 'old.jpg', 'public');
        $t = $user->translations()->create(['lang' => 'EN', 'input_file' => $old, 'result_json' => '{"engine":"device"}']);
        $this->assertNotNull($t->thumbFile());

        $this->actingAs($user, 'sanctum')->post("/api/translations/{$t->id}", [
            '_method' => 'PATCH', 'image' => UploadedFile::fake()->image('b.jpg', 600, 800),
        ], ['Accept' => 'application/json'])->assertOk();

        Storage::disk('public')->assertMissing(['scans/old.jpg', 'scan-thumbs/old.jpg']);
        $this->assertFalse($t->refresh()->hasThumb());
    }

    public function test_an_unreadable_photo_falls_back_to_the_photo_itself(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('scans/bad.jpg', 'not a picture');
        $t = User::factory()->create()->translations()->create([
            'lang' => 'EN', 'input_file' => 'scans/bad.jpg', 'result_marked' => 'https://example.com/bad.jpg',
        ]);
        $admin = Admin::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret-pass']);

        $this->actingAs($admin, 'admin')->get(route('admin.translations.thumb', $t))->assertRedirect('https://example.com/bad.jpg');
    }
}
