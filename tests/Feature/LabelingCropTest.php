<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\LabelPage;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LabelingCropTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_cropped_page_keeps_only_its_cells_and_exports_the_kept_part(): void
    {
        Storage::fake('public');
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);

        $image = imagecreatetruecolor(400, 300);
        ob_start();
        imagejpeg($image);
        Storage::disk('public')->put('scans/crop.jpg', (string) ob_get_clean());
        Translation::create([
            'user_id' => User::factory()->create()->id,
            'lang' => 'EN',
            'input_file' => 'scans/crop.jpg',
            'result_marked' => 'https://example.test/storage/scans/crop.jpg',
            'result_json' => json_encode(['engine' => 'device', 'width' => 400, 'height' => 300, 'cells' => [[10, 10, 24, 30, 1, 0.9, 4]]]),
        ]);
        $this->artisan('labels:queue');
        $page = LabelPage::first();

        // Crop 50..350 x 40..240: the first cell is inside, the second (centre x 375) is background.
        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.labeling.save', $page), [
                'cells' => [[100, 100, 120, 130, 5], [365, 100, 385, 130, 3]],
                'crop' => [50, 40, 350, 240],
            ])
            ->assertOk();
        $page->refresh();
        $this->assertSame([50, 40, 350, 240], $page->crop);
        $this->assertCount(1, $page->cellList());
        $this->actingAs($admin, 'admin')->getJson(route('admin.labeling.show', $page))->assertJsonPath('data.crop', [50, 40, 350, 240]);

        // A crop past the photo, or inside out, is refused.
        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.labeling.save', $page), ['cells' => [], 'crop' => [50, 40, 450, 240]])
            ->assertUnprocessable();
        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.labeling.save', $page), ['cells' => [], 'crop' => [300, 40, 50, 240]])
            ->assertUnprocessable();

        $dir = sys_get_temp_dir().'/labels-'.uniqid();
        $this->artisan('labels:export', ['dir' => $dir])->assertSuccessful();
        $images = array_values(array_filter(File::allFiles($dir), fn ($f) => $f->getExtension() === 'jpg'));
        $patterns = array_values(array_filter(File::allFiles($dir), fn ($f) => str_ends_with($f->getFilename(), '.patterns.json')));
        $this->assertSame([300, 200], array_slice(getimagesize($images[0]->getPathname()), 0, 2));
        $json = json_decode(File::get($patterns[0]->getPathname()), true);
        $this->assertSame([300, 200], $json['image_size']);
        $this->assertCount(1, $json['cells']);
        // Centre (110, 115) of the photo is (60, 75) of the kept part.
        $this->assertEqualsWithDelta(60 / 300, $json['cells'][0]['box'][0], 1e-6);
        $this->assertEqualsWithDelta(75 / 200, $json['cells'][0]['box'][1], 1e-6);
        File::deleteDirectory($dir);

        // Cropping the whole photo is no crop.
        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.labeling.save', $page), ['cells' => [[100, 100, 120, 130, 5]], 'crop' => [0, 0, 400, 300]])
            ->assertOk();
        $this->assertNull($page->fresh()->crop);
    }
}
