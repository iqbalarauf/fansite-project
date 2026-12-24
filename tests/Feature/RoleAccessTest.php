<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_can_access_dashboard_master_data_and_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('show-teater.index'))->assertOk();
        $this->actingAs($user)->get(route('meet-greet-events.index'))->assertOk();
        $this->actingAs($user)->get(route('concert-events.index'))->assertOk();
        $this->actingAs($user)->get(route('live-streaming.index'))->assertOk();
        $this->actingAs($user)->get(route('pages.index'))->assertOk();
    }

    public function test_bank_data_admin_can_access_dashboard_and_master_data_but_not_pages(): void
    {
        $user = User::factory()->bankDataAdmin()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('show-teater.index'))->assertOk();
        $this->actingAs($user)->get(route('meet-greet-events.index'))->assertOk();
        $this->actingAs($user)->get(route('concert-events.index'))->assertOk();
        $this->actingAs($user)->get(route('live-streaming.index'))->assertOk();

        $this->actingAs($user)->get(route('pages.index'))->assertForbidden();
    }

    public function test_content_creator_can_access_only_allowed_management_pages_and_live_views(): void
    {
        $user = User::factory()->contentCreator()->create();

        $this->actingAs($user)->get(route('pages.index'))->assertForbidden();
        $this->actingAs($user)->get(route('content.blog.index'))->assertOk();
        $this->actingAs($user)->get(route('content.blog.create'))->assertOk();
        $this->actingAs($user)->get(route('content.gallery.index'))->assertOk();
        $this->actingAs($user)->get(route('content.news.index'))->assertForbidden();
        $this->actingAs($user)->get(route('content.news.create'))->assertForbidden();
        $this->actingAs($user)->get(route('content.timeline.index'))->assertForbidden();
        $this->actingAs($user)->get(route('content.trivia.index'))->assertForbidden();
        $this->actingAs($user)->get(route('magazines.index'))->assertForbidden();

        $this->actingAs($user)
            ->get(route('live-recordings.index'))
            ->assertOk()
            ->assertSee('Rekaman Live');

        $this->actingAs($user)
            ->get(route('live-streaming.dashboard'))
            ->assertOk()
            ->assertSee('Statistik Live')
            ->assertDontSee('Statistik Oshimen');

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('show-teater.index'))->assertForbidden();
        $this->actingAs($user)->get(route('meet-greet-events.index'))->assertForbidden();
        $this->actingAs($user)->get(route('concert-events.index'))->assertForbidden();
        $this->actingAs($user)->get(route('live-streaming.index'))->assertForbidden();
    }

    public function test_content_creator_sidebar_contains_only_permitted_sections(): void
    {
        $this->actingAs(User::factory()->contentCreator()->create());

        $this->get(route('live-streaming.dashboard'))
            ->assertOk()
            ->assertSee('Statistik Live')
            ->assertSee('Rekaman Live')
            ->assertSee('Blog')
            ->assertSee('Galeri')
            ->assertDontSee('Pages')
            ->assertDontSee('News')
            ->assertDontSee('Majalah')
            ->assertDontSee('Timeline')
            ->assertDontSee('Trivia');
    }

    public function test_view_only_can_access_every_page_but_cannot_submit_mutating_requests(): void
    {
        $user = User::factory()->viewOnly()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('show-teater.index'))->assertOk();
        $this->actingAs($user)->get(route('meet-greet-events.index'))->assertOk();
        $this->actingAs($user)->get(route('concert-events.index'))->assertOk();
        $this->actingAs($user)->get(route('live-streaming.index'))->assertOk();
        $this->actingAs($user)->get(route('pages.index'))->assertOk();

        $this->actingAs($user)->post(route('show-teater.store'), [
            'show_id' => 999998,
            'show_date' => '2026-06-22',
            'setlist' => 'Pajama Drive',
            'unit_song' => 'Tenshi no Shippo',
        ])->assertForbidden();

        $this->actingAs($user)->post(route('meet-greet-events.store'), [
            'event_type' => 'meet-greet',
            'event_name' => 'Test Event',
            'event_date' => '2026-06-22',
            'location' => 'Jakarta',
        ])->assertForbidden();
    }

    public function test_view_only_cannot_access_settings_pages(): void
    {
        $user = User::factory()->viewOnly()->create();

        $this->actingAs($user)->get(route('profile.edit'))->assertForbidden();
        $this->actingAs($user)->get(route('about.edit'))->assertForbidden();
        $this->actingAs($user)->get(route('features.edit'))->assertForbidden();
        $this->actingAs($user)->get(route('appearance.edit'))->assertForbidden();
    }

    public function test_super_admin_can_access_settings_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('profile.edit'))->assertOk();
        $this->actingAs($user)->get(route('about.edit'))->assertOk();
        $this->actingAs($user)->get(route('features.edit'))->assertOk();
        $this->actingAs($user)->get(route('appearance.edit'))->assertOk();
    }

    public function test_non_super_admins_cannot_access_about_and_features_settings(): void
    {
        $bankDataAdmin = User::factory()->bankDataAdmin()->create();
        $contentCreator = User::factory()->contentCreator()->create();

        // Bank Data Admin
        $this->actingAs($bankDataAdmin)->get(route('about.edit'))->assertForbidden();
        $this->actingAs($bankDataAdmin)->get(route('features.edit'))->assertForbidden();

        // Content Creator
        $this->actingAs($contentCreator)->get(route('about.edit'))->assertForbidden();
        $this->actingAs($contentCreator)->get(route('features.edit'))->assertForbidden();
    }

    public function test_sidebar_shows_about_idol_and_fansite_for_super_admin(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Halaman "About"');
    }

    public function test_sidebar_hides_about_idol_and_fansite_for_non_super_admin(): void
    {
        $this->actingAs(User::factory()->viewOnly()->create());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Halaman "About"');
    }
}
