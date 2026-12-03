<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ContactMessage;
use App\Models\Story;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** The contact page and the home page stories, from the website and from the dashboard. */
class WebsiteContentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret-password']);
    }

    private function message(array $overrides = []): array
    {
        return [
            'locale' => 'ru',
            'name' => 'Анна',
            'email' => 'anna@example.test',
            'topic' => 'problem',
            'message' => 'Скан читается без пробелов.',
            ...$overrides,
        ];
    }

    public function test_contact_page_comes_in_every_language(): void
    {
        $this->get('/contact')->assertOk()->assertSee('<html lang="en"', false)->assertSee('name="topic"', false);
        $this->get('/ru/contact')->assertOk()->assertSee('<html lang="ru"', false)->assertSee('Связаться с нами');
    }

    public function test_footer_links_the_social_pages_and_home_lists_them_for_search(): void
    {
        $home = $this->get('/ru')->assertOk()
            ->assertSee('aria-label="Мы в соцсетях"', false)
            ->assertSee('"sameAs":'.json_encode(array_column(config('site.social'), 'url'), JSON_UNESCAPED_SLASHES), false);
        foreach (config('site.social') as $social) {
            $home->assertSee('href="'.$social['url'].'"', false);
        }
        // The contact page has them twice: its own Follow us card and the footer.
        $contact = $this->get('/contact')->getContent();
        $this->assertStringContainsString('<nav class="follow"', $contact);
        $this->assertSame(2, substr_count($contact, 'href="https://www.instagram.com/brailletranslator/"'));
    }

    public function test_a_message_is_saved_and_thanks_in_its_language(): void
    {
        $this->post('/contact', $this->message())->assertRedirect('/ru/contact#form');
        $this->get('/ru/contact')->assertSee('Спасибо, сообщение отправлено.');

        $saved = ContactMessage::sole();
        $this->assertSame(['ru', 'problem', null], [$saved->locale, $saved->topic, $saved->read_at]);
    }

    public function test_errors_come_in_the_form_language(): void
    {
        $this->from('/ru/contact')->post('/contact', $this->message(['email' => 'nope', 'message' => 'коротко']))
            ->assertSessionHasErrors(['email' => 'Введите правильный адрес эл. почты.', 'message' => 'Напишите сообщение не короче 10 символов.']);
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_bots_filling_the_hidden_field_are_not_saved(): void
    {
        $this->post('/contact', $this->message(['website' => 'http://spam.example']))->assertRedirect('/ru/contact#form');
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_one_address_can_send_five_messages_per_ten_minutes(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/contact', $this->message(['message' => "Message number {$i} here."]));
        }
        $this->assertSame(5, ContactMessage::count());
    }

    public function test_dashboard_lists_and_marks_messages(): void
    {
        $admin = $this->admin();
        $message = ContactMessage::create($this->message());

        $this->get('/admin/messages')->assertRedirect();
        $this->actingAs($admin, 'admin')->get('/admin/messages')
            ->assertInertia(fn (Assert $page) => $page->component('messages')
                ->where('counts.new', 1)
                ->where('newMessages', 1)
                ->where('messages.data.0.email', 'anna@example.test'));

        $this->actingAs($admin, 'admin')->patch("/admin/messages/{$message->id}", ['read' => true])->assertRedirect();
        $this->assertNotNull($message->fresh()->read_at);
        $this->actingAs($admin, 'admin')->get('/admin/messages?status=new')
            ->assertInertia(fn (Assert $page) => $page->where('counts.new', 0)->where('messages.data', []));

        $this->actingAs($admin, 'admin')->delete("/admin/messages/{$message->id}")->assertRedirect();
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_home_page_shows_the_newest_published_stories_in_its_language(): void
    {
        Story::query()->delete();
        foreach (range(1, 5) as $i) {
            Story::create(['title' => ['en' => "Story {$i}", 'ru' => $i === 5 ? 'История 5' : null], 'published_on' => "2025-0{$i}-01", 'is_published' => true, 'source' => "Source {$i}"]);
        }
        Story::create(['title' => ['en' => 'Hidden story'], 'published_on' => '2025-09-01', 'is_published' => false]);

        $this->get('/ru')->assertOk()
            ->assertSeeInOrder(['История 5', 'Story 4', 'Story 3', 'Story 2'])
            ->assertSee('1 мая 2025 г.')
            ->assertDontSee('Story 1')
            ->assertDontSee('Hidden story');

        Story::query()->delete();
        $this->get('/')->assertOk()->assertDontSee('id="news"', false);
    }

    public function test_dashboard_adds_edits_hides_and_deletes_a_story(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->post('/admin/stories', ['title' => ['en' => 'x'], 'published_on' => '2026-12-01'])->assertRedirect();
        $this->assertSame(4, Story::count(), 'guests cannot add');

        $this->actingAs($admin, 'admin')->from('/admin/stories')->post('/admin/stories', ['title' => ['ru' => 'Только русский'], 'published_on' => '2026-12-01'])
            ->assertSessionHasErrors('title.en');

        $this->actingAs($admin, 'admin')->post('/admin/stories', [
            'title' => ['en' => 'We won', 'de' => 'Wir haben gewonnen'],
            'url' => 'https://example.com/news',
            'source' => 'Example',
            'published_on' => '2026-12-01',
            'is_published' => '1',
            'image' => UploadedFile::fake()->image('cover.jpg', 800, 500),
        ])->assertRedirect();

        $story = Story::latest('id')->first();
        $this->assertSame('Wir haben gewonnen', $story->titleIn('de'));
        $this->assertSame('We won', $story->titleIn('fr'));
        $this->assertStringStartsWith('/storage/stories/', $story->image);
        $file = substr($story->image, strlen('/storage/'));
        Storage::disk('public')->assertExists($file);

        $this->actingAs($admin, 'admin')->post("/admin/stories/{$story->id}", [
            '_method' => 'put',
            'title' => ['en' => 'We won again'],
            'published_on' => '2026-12-02',
            'is_published' => '1',
            'remove_image' => '1',
        ])->assertRedirect();
        $story->refresh();
        $this->assertSame(['We won again', null], [$story->titleIn('en'), $story->image]);
        Storage::disk('public')->assertMissing($file);

        $this->actingAs($admin, 'admin')->patch("/admin/stories/{$story->id}/publish", ['is_published' => false])->assertRedirect();
        $this->assertFalse($story->fresh()->is_published);

        $this->actingAs($admin, 'admin')->get('/admin/stories')
            ->assertInertia(fn (Assert $page) => $page->component('stories')->has('stories', 5)->has('locales', 8));

        $this->actingAs($admin, 'admin')->delete("/admin/stories/{$story->id}")->assertRedirect();
        $this->assertSame(4, Story::count());
    }
}
