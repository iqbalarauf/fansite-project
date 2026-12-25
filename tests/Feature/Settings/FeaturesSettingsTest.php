<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Support\SettingBag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class FeaturesSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_features_activation_page_is_displayed(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('features.edit'));

        $response->assertOk()
            ->assertSee('Features Activation')
            ->assertSee('Sheet Integration')
            ->assertSee('Live Transcript')
            ->assertSee('Live Recording')
            ->assertDontSee('type="checkbox"', false)
            ->assertSee('data-flux-switch', false);
    }

    public function test_features_page_lists_feature_toggles_without_landing_cards(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('features.edit'))
            ->assertOk()
            ->assertSee('News')
            ->assertSee('Timeline')
            ->assertSee('Photobooth')
            ->assertDontSee('Galeri di Landing Page')
            ->assertDontSee('Konten yang ditampilkan di Landing Page');
    }

    public function test_features_are_enabled_by_default(): void
    {
        $this->assertTrue(SettingBag::featureEnabled('news'));
        $this->assertTrue(SettingBag::featureEnabled('blog'));
        $this->assertTrue(SettingBag::featureEnabled('magazines'));
    }

    public function test_features_can_be_disabled(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test('pages::features.index')
            ->set('newsEnabled', false)
            ->set('blogEnabled', false)
            ->set('magazineEnabled', false)
            ->call('save')
            ->assertHasNoErrors();

        $settings = DB::table('app_settings')->pluck('value', 'key');

        $this->assertSame('false', $settings['news_enabled']);
        $this->assertSame('false', $settings['blog_enabled']);
        $this->assertSame('false', $settings['magazines_enabled']);
        $this->assertFalse(SettingBag::featureEnabled('news'));
        $this->assertFalse(SettingBag::featureEnabled('blog'));
        $this->assertFalse(SettingBag::featureEnabled('magazines'));
    }

    public function test_features_can_be_reenabled(): void
    {
        DB::table('app_settings')->insert([
            ['key' => 'news_enabled', 'value' => 'false', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'magazines_enabled', 'value' => 'false', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs(User::factory()->create());

        Livewire::test('pages::features.index')
            ->set('newsEnabled', true)
            ->set('magazineEnabled', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(SettingBag::featureEnabled('news'));
        $this->assertTrue(SettingBag::featureEnabled('magazines'));
    }

    public function test_live_features_are_enabled_by_default_and_can_be_toggled(): void
    {
        $this->assertTrue(SettingBag::featureEnabled('live_transcript'));
        $this->assertTrue(SettingBag::featureEnabled('live_recording'));

        $this->actingAs(User::factory()->create());

        Livewire::test('pages::features.index')
            ->set('liveTranscriptEnabled', false)
            ->set('liveRecordingEnabled', false)
            ->call('save')
            ->assertHasNoErrors();

        $settings = DB::table('app_settings')->pluck('value', 'key');

        $this->assertSame('false', $settings['live_transcript_enabled']);
        $this->assertSame('false', $settings['live_recording_enabled']);
        $this->assertFalse(SettingBag::featureEnabled('live_transcript'));
        $this->assertFalse(SettingBag::featureEnabled('live_recording'));

        Livewire::test('pages::features.index')
            ->set('liveTranscriptEnabled', true)
            ->set('liveRecordingEnabled', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(SettingBag::featureEnabled('live_transcript'));
        $this->assertTrue(SettingBag::featureEnabled('live_recording'));
    }

    public function test_timeline_is_enabled_by_default_and_can_be_toggled(): void
    {
        $this->assertTrue(SettingBag::featureEnabled('timeline'));

        $this->actingAs(User::factory()->create());

        Livewire::test('pages::features.index')
            ->set('timelineEnabled', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('false', DB::table('app_settings')->where('key', 'timeline_enabled')->value('value'));
        $this->assertFalse(SettingBag::featureEnabled('timeline'));

        Livewire::test('pages::features.index')
            ->set('timelineEnabled', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(SettingBag::featureEnabled('timeline'));
    }

    public function test_sheet_integration_is_disabled_by_default_and_can_be_toggled(): void
    {
        $this->assertFalse(SettingBag::sheetIntegrationEnabled());

        $this->actingAs(User::factory()->create());

        Livewire::test('pages::features.index')
            ->set('sheetIntegrationEnabled', true)
            ->call('save')
            ->assertHasNoErrors();

        $settings = DB::table('app_settings')->pluck('value', 'key');

        $this->assertSame('true', $settings['sheet_integration_enabled']);
        $this->assertTrue(SettingBag::sheetIntegrationEnabled());

        Livewire::test('pages::features.index')
            ->set('sheetIntegrationEnabled', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse(SettingBag::sheetIntegrationEnabled());
    }
}
