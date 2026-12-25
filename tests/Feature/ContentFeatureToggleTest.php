<?php

namespace Tests\Feature;

use App\Models\LiveRecording;
use App\Models\LiveStreaming;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContentFeatureToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_news_and_blog_are_enabled_by_default(): void
    {
        $this->get(route('news.index'))->assertOk();
        $this->get(route('blog.index'))->assertOk();
    }

    public function test_disabling_news_hides_its_public_page_and_navigation(): void
    {
        $this->setFeature('news', false);

        $this->get(route('news.index'))->assertNotFound();
        $this->get(route('blog.index'))->assertOk();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('news.index'), false)
            ->assertSee(route('blog.index'), false);
    }

    public function test_disabling_blog_rejects_admin_and_public_routes(): void
    {
        $this->setFeature('blog', false);

        $this->actingAs(User::factory()->create());

        $this->get(route('content.blog.index'))->assertNotFound();
        $this->get(route('content.news.index'))->assertOk();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('content.blog.index'), false)
            ->assertSee(route('content.news.index'), false);
    }

    public function test_categories_are_available_until_both_features_are_disabled(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('content.categories.index'))->assertOk();

        $this->setFeature('news', false);
        $this->setFeature('blog', false);

        $this->get(route('content.categories.index'))->assertNotFound();
    }

    public function test_disabling_magazines_hides_its_pages_and_menus(): void
    {
        $this->setFeature('magazines', false);

        $this->get(route('magazine.index'))->assertNotFound();

        $this->actingAs(User::factory()->create());

        $this->get(route('magazines.index'))->assertNotFound();
        $this->get(route('dashboard'))->assertOk()->assertDontSee(route('magazines.index'), false);
        $this->get(route('home'))->assertOk()->assertDontSee(route('magazine.index'), false);
    }

    public function test_disabling_live_transcript_hides_pages_and_actions(): void
    {
        $this->setFeature('live_transcript', false);

        $stream = LiveStreaming::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('live-transcript.index'))->assertNotFound();
        $this->actingAs($user)->get(route('live-streaming.transcript.show', $stream))->assertNotFound();
        $this->actingAs($user)->get(route('live-streaming.index'))
            ->assertOk()
            ->assertDontSee('Live Transcript')
            ->assertDontSee('openTranscriptModal', false)
            ->assertDontSee('modal-live-transcript', false);
    }

    public function test_disabling_live_recording_hides_pages_and_actions(): void
    {
        $this->setFeature('live_recording', false);

        $recording = LiveRecording::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('live-recordings.index'))->assertNotFound();
        $this->actingAs($user)->get(route('live-recordings.download', $recording))->assertNotFound();
        $this->actingAs($user)->get(route('live-recordings.preview', $recording))->assertNotFound();
        $this->actingAs($user)->get(route('live-streaming.index'))
            ->assertOk()
            ->assertDontSee('Rekaman Live');
    }

    public function test_disabling_photobooth_hides_sidebar_menu_and_admin_page(): void
    {
        $this->setFeature('photobooth', false);

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('photobooth.edit'))->assertNotFound();
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('photobooth.edit'), false);
        $this->actingAs($user)->getJson(route('admin.search', ['q' => 'Photobooth']))
            ->assertOk()
            ->assertJsonMissing(['label' => 'Photobooth']);
    }

    public function test_disabling_timeline_hides_pages_and_menus(): void
    {
        $this->setFeature('timeline', false);

        $this->get(route('timeline.index'))->assertNotFound();

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('content.timeline.index'))->assertNotFound();
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('content.timeline.index'), false);
        $this->get(route('about.show'))
            ->assertOk()
            ->assertDontSee('Lihat Timeline');
        $this->actingAs($user)->getJson(route('admin.search', ['q' => 'Timeline']))
            ->assertOk()
            ->assertJsonMissing(['label' => 'Timeline']);
    }

    private function setFeature(string $feature, bool $enabled): void
    {
        DB::table('app_settings')->updateOrInsert(
            ['key' => $feature.'_enabled'],
            ['value' => $enabled ? 'true' : 'false', 'updated_at' => now()],
        );

        Cache::forget('app_settings');
    }
}
