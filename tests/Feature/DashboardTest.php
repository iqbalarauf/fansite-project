<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ShowTeaterInsights;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_dashboard_passes_required_view_data(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertViewHasAll([
            'idolName',
            'birthdayCountdown',
            'birthdayReminderActive',
            'stats',
            'period',
            'showComparison',
            'eventCategoryStats',
            'eventDisplayLimit',
            'chartDates',
            'chartShowTeater',
            'chartKonser',
            'chartMeetGreet',
            'chartLiveStreaming',
            'totalShows',
            'nextMilestone',
            'milestoneProgress',
            'milestoneRemaining',
            'liveStreamingEvents',
            'pastEvents',
            'upcomingEvents',
            'upcomingShows',
            'showTeaterInsights',
        ]);
    }

    public function test_show_teater_insights_summarize_show_history(): void
    {
        $rows = [
            [1, '2026-08-01'],
            [2, '2026-08-02'],
            [3, '2026-08-02'],
            [4, '2026-08-03'],
            [5, '2026-08-20'],
            [6, '2026-08-21'],
            [7, '2026-09-10'],
            [8, '2026-09-18'],
            [9, '2026-09-19'],
            [10, '2026-09-20'],
            [11, '2026-09-25'],
        ];

        DB::table('show_teater')->insert(array_map(
            fn (array $row): array => [
                'show_id' => $row[0],
                'show_date' => $row[1],
                'setlist' => 'Show '.$row[0],
            ],
            $rows,
        ));

        $insights = (new ShowTeaterInsights)->summarize('2026-09-20');

        $this->assertSame(10, $insights['total_shows']);
        $this->assertSame('2026-08-01', $insights['first_show']);
        $this->assertSame('2026-09-20', $insights['last_show']);
        $this->assertSame(['count' => 4, 'start_date' => '2026-08-01', 'end_date' => '2026-08-03'], $insights['long_streak']);
        $this->assertSame(['days' => 20, 'from' => '2026-08-21', 'to' => '2026-09-10'], $insights['longest_gap']);
        $this->assertSame(['month' => '2026-08', 'label' => 'Agustus 2026', 'count' => 6], $insights['busiest_month']);
        $this->assertSame(['day' => 'Minggu', 'count' => 3], $insights['most_common_day']);
        $this->assertSame(['count' => 4, 'from' => '2026-08-22', 'to' => '2026-09-20'], $insights['last_30_days']);
    }

    public function test_dashboard_show_teater_card_is_clickable_and_renders_insights_modal(): void
    {
        $this->travelTo(Carbon::parse('2026-09-20 12:00:00', 'Asia/Jakarta'));

        DB::table('show_teater')->insert([
            ['show_id' => 1, 'show_date' => '2026-08-02', 'setlist' => 'Show A'],
            ['show_id' => 2, 'show_date' => '2026-09-19', 'setlist' => 'Show B'],
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('openShowTeaterDetailModal()', false)
            ->assertSee('show-teater-detail-modal', false)
            ->assertSee('Long Streak')
            ->assertSee('Jeda Terlama')
            ->assertSee('Bulan Tersibuk')
            ->assertSee('Hari Tersering')
            ->assertSee('Show 30 Hari Terakhir')
            ->assertSee('Pertama Tampil')
            ->assertSee('Show Terakhir')
            ->assertViewHas('showTeaterInsights');
    }

    public function test_dashboard_period_filter_works(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach (['all', '7days', 'monthly', 'quarter', '6months', 'yearly'] as $period) {
            $response = $this->get(route('dashboard', ['period' => $period]));
            $response->assertOk();
            $response->assertViewHas('period', $period);
        }

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertViewHas('period', 'yearly');
        $response->assertSee('1 Tahun', false);
        $response->assertDontSee('Mode Event', false);

        $invalid = $this->get(route('dashboard', ['period' => 'bogus']));
        $invalid->assertOk();
        $invalid->assertViewHas('period', 'yearly');
    }

    public function test_dashboard_comparison_toggle_passes_data(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard', ['comparison' => '1']));
        $response->assertOk();
        $response->assertViewHas('showComparison', true);
        $response->assertViewHas('prevStats');
    }

    public function test_dashboard_caches_results(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Ensure cache is clear before the test
        Cache::flush();

        // Visit the dashboard
        $response = $this->get(route('dashboard'));
        $response->assertOk();

        // Assert that settings and stats are cached
        $this->assertTrue(Cache::has('about_settings'));
        $this->assertTrue(Cache::has('total_shows_count'));
    }

    public function test_default_dashboard_timelines_include_all_event_sources_before_and_after_today(): void
    {
        $base = Carbon::parse(Timezone::today());

        DB::table('show_teater')->insert([
            ['show_id' => 1, 'show_date' => $base->copy()->subDay()->toDateString(), 'setlist' => 'Past Show'],
            ['show_id' => 2, 'show_date' => $base->copy()->addDay()->toDateString(), 'setlist' => 'Upcoming Show'],
            ['show_id' => 3, 'show_date' => $base->toDateString(), 'setlist' => 'Today Show'],
        ]);
        DB::table('concert_events')->insert([
            ['event_name' => 'Past Concert', 'event_date' => $base->copy()->subDays(2)->toDateString(), 'location' => 'Jakarta', 'status' => 'on-air', 'created_at' => now(), 'updated_at' => now()],
            ['event_name' => 'Upcoming Concert', 'event_date' => $base->copy()->addDays(2)->toDateString(), 'location' => 'Jakarta', 'status' => 'on-air', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('meet_greet_events')->insert([
            ['event_name' => 'Past Meet', 'event_date' => $base->copy()->subDays(3)->toDateString(), 'event_type' => 'meet-greet', 'created_at' => now(), 'updated_at' => now()],
            ['event_name' => 'Upcoming Meet', 'event_date' => $base->copy()->addDays(3)->toDateString(), 'event_type' => 'meet-greet', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard', [
            'period' => 'all',
        ]));

        $response->assertOk()->assertViewHas('period', 'all');
        $this->assertSame(['Past Show', 'Past Concert', 'Past Meet'], $response->viewData('pastEvents')->pluck('name')->all());
        $this->assertSame(['Today Show', 'Upcoming Show', 'Upcoming Concert', 'Upcoming Meet'], $response->viewData('upcomingEvents')->pluck('name')->all());
    }

    public function test_meet_and_greet_video_call_with_two_dates_appears_twice_in_timelines(): void
    {
        DB::table('meet_greet_events')->insert([
            'event_name' => 'Video Call Meet',
            'event_type' => 'video-call',
            'event_date' => now()->subDays(2)->toDateString(),
            'event_date_2' => now()->addDays(2)->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $response->assertOk();
        $this->assertSame(['Video Call Meet'], $response->viewData('pastEvents')->pluck('name')->all());
        $this->assertSame(['Video Call Meet'], $response->viewData('upcomingEvents')->pluck('name')->all());
    }

    public function test_meet_and_greet_video_call_with_two_dates_counts_twice_on_the_chart(): void
    {
        DB::table('meet_greet_events')->insert([
            'event_name' => 'Video Call Meet',
            'event_type' => 'video-call',
            'event_date' => now()->subDay()->toDateString(),
            'event_date_2' => now()->addDay()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $response->assertOk();
        $this->assertSame(2, array_sum($response->viewData('chartMeetGreet')));
    }

    public function test_live_streaming_uses_the_dashboard_period_and_event_display_limit(): void
    {
        foreach (range(1, 6) as $index) {
            DB::table('live_streaming')->insert([
                'platform' => 'Showroom',
                'live_date' => now()->subDays($index)->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        DB::table('live_streaming')->insert([
            'platform' => 'IDN App',
            'live_date' => now()->subMonths(2)->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard', [
            'period' => '7days',
            'event_display_limit' => 5,
        ]));

        $response->assertOk();
        $liveStreamingEvents = $response->viewData('liveStreamingEvents');
        $this->assertCount(5, $liveStreamingEvents);
        $this->assertTrue($liveStreamingEvents->every(fn (object $event): bool => Carbon::parse($event->live_date)->greaterThanOrEqualTo(now()->subDays(6)->startOfDay())));
    }

    public function test_live_streaming_totals_follow_the_selected_period(): void
    {
        DB::table('live_streaming')->insert([
            ['platform' => 'Showroom', 'live_date' => now()->subDays(1)->toDateString(), 'duration' => 60, 'created_at' => now(), 'updated_at' => now()],
            ['platform' => 'IDN App', 'live_date' => now()->subDays(2)->toDateString(), 'duration' => 30, 'created_at' => now(), 'updated_at' => now()],
            ['platform' => 'IDN App', 'live_date' => now()->subMonths(2)->toDateString(), 'duration' => 90, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = User::factory()->create();

        $all = $this->actingAs($user)->get(route('dashboard', ['period' => 'all']));
        $all->assertOk();
        $this->assertSame(3, $all->viewData('liveStreamingCount'));
        $this->assertSame(180, $all->viewData('liveStreamingDuration'));

        $week = $this->actingAs($user)->get(route('dashboard', ['period' => '7days']));
        $week->assertOk();
        $this->assertSame(2, $week->viewData('liveStreamingCount'));
        $this->assertSame(90, $week->viewData('liveStreamingDuration'));
        $week->assertSee('2 live');
        $week->assertSee('1 jam 30 menit');
    }

    public function test_dashboard_capture_area_excludes_controls_and_shows_period_summary(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard', ['period' => 'monthly']));

        $response->assertOk();

        // Controls stay outside the capture area.
        $html = $response->getContent();
        $captureStart = strpos($html, 'id="dashboard-capture-area"');
        $this->assertNotFalse($captureStart);

        $periodFiltersPos = strpos($html, 'id="period-form"');
        $this->assertNotFalse($periodFiltersPos);
        $this->assertLessThan($captureStart, $periodFiltersPos, 'Period filter must be outside the capture area.');

        // Period summary row is rendered inside the capture area.
        $summaryPos = strpos($html, 'Periode:');
        $this->assertNotFalse($summaryPos);
        $this->assertGreaterThan($captureStart, $summaryPos);
        $response->assertSee('Bulanan');
    }

    public function test_dashboard_period_summary_shows_custom_date_range_only_when_filled(): void
    {
        $user = User::factory()->create();

        $withRange = $this->actingAs($user)->get(route('dashboard', [
            'period' => 'custom',
            'date_from' => '2026-01-01',
            'date_to' => '2026-01-31',
        ]));
        $withRange->assertOk()->assertSee('1 Januari 2026 – 31 Januari 2026');
        $this->assertSame('1 Januari 2026 – 31 Januari 2026', $withRange->viewData('customRangeLabel'));

        $withoutRange = $this->actingAs($user)->get(route('dashboard', ['period' => 'monthly']));
        $withoutRange->assertOk();
        $this->assertNull($withoutRange->viewData('customRangeLabel'));
    }

    public function test_dashboard_live_streaming_rows_are_clickable_with_detail_payload(): void
    {
        DB::table('live_streaming')->insert([
            'platform' => 'IDN App',
            'live_date' => now()->subDay()->toDateString(),
            'duration' => 45,
            'max_viewers' => 999,
            'gifts' => json_encode([['name' => 'Angklung', 'image_url' => 'https://cdn.test/a.png', 'gold_per_unit' => 29, 'count' => 3, 'total_gold' => 87]]),
            'top_senders' => json_encode([['name' => 'Wetee', 'avatar' => null, 'total_gold' => 120]]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('openLiveStreamDetailModal', false)
            ->assertSee('live-stream-detail-modal', false)
            ->assertSee('Angklung', false)
            ->assertSee('data-detail=', false);
    }

    public function test_dashboard_exposes_upcoming_show_count(): void
    {
        $today = Timezone::today();

        DB::table('show_teater')->insert([
            ['show_id' => 1, 'show_date' => Carbon::parse($today)->subDay()->toDateString(), 'setlist' => 'Past Show'],
            ['show_id' => 2, 'show_date' => Carbon::parse($today)->addDay()->toDateString(), 'setlist' => 'Upcoming Show A'],
            ['show_id' => 3, 'show_date' => Carbon::parse($today)->addDay()->toDateString(), 'setlist' => 'Upcoming Show B'],
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $response->assertOk();
        $this->assertSame(2, $response->viewData('upcomingShows'));
        $response->assertSee('Upcoming Show');
    }

    public function test_dashboard_hides_upcoming_show_count_when_there_are_no_future_shows(): void
    {
        DB::table('show_teater')->insert([
            ['show_id' => 1, 'show_date' => now()->subDay()->toDateString(), 'setlist' => 'Past Show'],
            ['show_id' => 2, 'show_date' => now()->toDateString(), 'setlist' => 'Today Show'],
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $response->assertOk();
        $this->assertSame(0, $response->viewData('upcomingShows'));
        $response->assertDontSee('Upcoming Show');
    }

    public function test_dashboard_classifies_events_using_the_jakarta_calendar_date(): void
    {
        $this->travelTo(Carbon::parse('2026-09-02 18:00:00', 'UTC'));

        DB::table('show_teater')->insert([
            ['show_id' => 1, 'show_date' => '2026-09-02', 'setlist' => 'Yesterday Show'],
            ['show_id' => 2, 'show_date' => '2026-09-03', 'setlist' => 'Today Show'],
            ['show_id' => 3, 'show_date' => '2026-09-04', 'setlist' => 'Tomorrow Show'],
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $response->assertOk();
        $this->assertSame(['Yesterday Show'], $response->viewData('pastEvents')->pluck('name')->all());
        $this->assertSame(['Today Show', 'Tomorrow Show'], $response->viewData('upcomingEvents')->pluck('name')->all());
    }

    public function test_dashboard_labels_todays_event_as_hari_ini(): void
    {
        DB::table('concert_events')->insert([
            'event_name' => 'Konser Hari Ini',
            'event_date' => now('Asia/Jakarta')->toDateString(),
            'location' => 'Jakarta',
            'status' => 'on-air',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Konser Hari Ini')
            ->assertSee('Hari Ini');
    }

    public function test_dashboard_normalizes_slash_formatted_show_dates_for_period_filters(): void
    {
        $this->travelTo(Carbon::parse('2026-09-02 12:00:00', 'Asia/Jakarta'));

        DB::table('show_teater')->insert([
            ['show_id' => 1, 'show_date' => '2026/08/25', 'setlist' => 'Outside Range', 'unit_song' => null, 'is_us_center' => null, 'is_global_center' => null],
            ['show_id' => 2, 'show_date' => '2026/08/28', 'setlist' => 'Past In Range', 'unit_song' => 'Song A', 'is_us_center' => 1, 'is_global_center' => 1],
            ['show_id' => 3, 'show_date' => '2026/09/03', 'setlist' => 'Upcoming In Range', 'unit_song' => 'Song B', 'is_us_center' => null, 'is_global_center' => null],
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard', ['period' => '7days']));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('stats')['total_shows']);
        $this->assertSame(1, $response->viewData('stats')['global_center']);
        $this->assertSame(1, array_sum($response->viewData('chartShowTeater')));
        $this->assertSame(['Past In Range'], $response->viewData('pastEvents')->pluck('name')->all());
        $this->assertSame([], $response->viewData('upcomingEvents')->pluck('name')->all());
    }

    public function test_dashboard_sorts_past_events_by_date_across_slash_and_dash_formats(): void
    {
        $this->travelTo(Carbon::parse('2026-09-08 12:00:00', 'Asia/Jakarta'));

        DB::table('show_teater')->insert([
            ['show_id' => 1, 'show_date' => '2026/09/05', 'setlist' => 'Slash Show', 'unit_song' => null, 'is_us_center' => null, 'is_global_center' => null],
            ['show_id' => 2, 'show_date' => '2026/08/01', 'setlist' => 'Older Slash Show', 'unit_song' => null, 'is_us_center' => null, 'is_global_center' => null],
        ]);
        DB::table('concert_events')->insert([
            ['event_name' => 'Recent Concert', 'event_date' => '2026-09-07', 'location' => 'Jakarta', 'status' => 'on-air', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('meet_greet_events')->insert([
            ['event_name' => 'Recent Meet', 'event_date' => '2026-09-06', 'event_type' => 'meet-greet', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $response->assertOk();
        $this->assertSame(
            ['Recent Concert', 'Recent Meet', 'Slash Show', 'Older Slash Show'],
            $response->viewData('pastEvents')->pluck('name')->all()
        );
    }

    public function test_dashboard_shows_event_category_counts_combining_ofc_and_jkt48(): void
    {
        $today = now()->toDateString();

        DB::table('concert_events')->insert([
            ['event_name' => 'Off A', 'event_date' => $today, 'location' => 'Jakarta', 'status' => 'off-air', 'created_at' => now(), 'updated_at' => now()],
            ['event_name' => 'Off B', 'event_date' => $today, 'location' => 'Jakarta', 'status' => 'off-air', 'created_at' => now(), 'updated_at' => now()],
            ['event_name' => 'On', 'event_date' => $today, 'location' => 'Jakarta', 'status' => 'on-air', 'created_at' => now(), 'updated_at' => now()],
            ['event_name' => 'Brand', 'event_date' => $today, 'location' => 'Jakarta', 'status' => 'brand', 'created_at' => now(), 'updated_at' => now()],
            ['event_name' => 'Media', 'event_date' => $today, 'location' => 'Jakarta', 'status' => 'media', 'created_at' => now(), 'updated_at' => now()],
            ['event_name' => 'OFC', 'event_date' => $today, 'location' => 'Jakarta', 'status' => 'ofc-event', 'created_at' => now(), 'updated_at' => now()],
            ['event_name' => 'JKT48', 'event_date' => $today, 'location' => 'Jakarta', 'status' => 'jkt48-event', 'created_at' => now(), 'updated_at' => now()],
            ['event_name' => 'JKT48 Special', 'event_date' => $today, 'location' => 'Jakarta', 'status' => 'jkt48-special-show', 'created_at' => now(), 'updated_at' => now()],
            ['event_name' => 'JKT48 Ramadhan', 'event_date' => $today, 'location' => 'Jakarta', 'status' => 'jkt48-ramadhan-show', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('concert_events')->insert([
            'event_name' => 'Deleted Off', 'event_date' => $today, 'location' => 'Jakarta', 'status' => 'off-air',
            'created_at' => now(), 'updated_at' => now(), 'deleted_at' => now(),
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('eventCategoryStats', [
            'off_air' => 2,
            'on_air' => 1,
            'brand' => 1,
            'media' => 1,
            'concert' => 4,
        ]);
        $response->assertSee('OFC/JKT48 Concert');
    }

    public function test_event_category_counts_follow_the_selected_period(): void
    {
        DB::table('concert_events')->insert([
            ['event_name' => 'Recent', 'event_date' => now()->subDay()->toDateString(), 'location' => 'Jakarta', 'status' => 'on-air', 'created_at' => now(), 'updated_at' => now()],
            ['event_name' => 'Old', 'event_date' => now()->subMonths(2)->toDateString(), 'location' => 'Jakarta', 'status' => 'on-air', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard', ['period' => '7days']));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('eventCategoryStats')['on_air']);
    }
}
