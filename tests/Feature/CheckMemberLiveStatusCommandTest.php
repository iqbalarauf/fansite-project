<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckMemberLiveStatusCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.jkt48connect.url' => 'https://jkt48connect.test',
            'services.jkt48connect.key' => 'test-key',
        ]);
    }

    public function test_it_refreshes_live_sessions_without_storing_them(): void
    {
        $this->setShortname('Oniel');
        $this->fakeLive([
            ['name' => 'Oniel', 'type' => 'showroom', 'url_key' => 'jkt48_oniel', 'slug' => 'oniel-showroom-1', 'started_at' => '2026-09-16T22:53:50+07:00'],
            ['name' => 'Lulu', 'type' => 'idn', 'url_key' => 'jkt48_lulu', 'slug' => 'lulu-idn-1', 'started_at' => '2026-09-16T22:00:00+07:00'],
        ]);

        $this->artisan('app:check-member-live')->assertExitCode(0);

        Http::assertSentCount(1);
        $this->assertDatabaseCount('live_streaming', 0);
    }

    public function test_it_does_not_persist_the_notification_caption_to_live_streaming(): void
    {
        $this->setShortname('Oniel');
        $this->fakeLive([
            [
                'name' => 'Oniel',
                'type' => 'idn',
                'url_key' => 'jkt48_oniel',
                'slug' => 'oniel-idn-1',
                'started_at' => '2026-09-16T23:10:00+07:00',
                'notification_caption' => '🔴 Oniel — Ngobrol santai',
            ],
        ]);

        $this->artisan('app:check-member-live')->assertExitCode(0);

        $this->assertDatabaseMissing('live_streaming', ['live_id' => 'oniel-idn-1']);
        $this->assertDatabaseCount('live_streaming', 0);
    }

    public function test_it_does_not_create_rows_when_run_repeatedly(): void
    {
        $this->setShortname('Oniel');
        $this->fakeLive([
            ['name' => 'Oniel', 'type' => 'showroom', 'url_key' => 'jkt48_oniel', 'slug' => 'oniel-showroom-1', 'started_at' => '2026-09-16T22:53:50+07:00'],
        ]);

        $this->artisan('app:check-member-live')->assertExitCode(0);
        $this->artisan('app:check-member-live')->assertExitCode(0);

        $this->assertDatabaseCount('live_streaming', 0);
    }

    public function test_it_ignores_items_with_unknown_platform(): void
    {
        $this->setShortname('Oniel');
        $this->fakeLive([
            ['name' => 'Oniel', 'type' => 'unknown', 'url_key' => 'jkt48_oniel', 'slug' => 'oniel-unknown-1', 'started_at' => '2026-09-16T22:53:50+07:00'],
        ]);

        $this->artisan('app:check-member-live')->assertExitCode(0);

        $this->assertDatabaseMissing('live_streaming', ['live_id' => 'oniel-unknown-1']);
        $this->assertDatabaseCount('live_streaming', 0);
    }

    public function test_it_fails_when_idol_shortname_is_missing(): void
    {
        DB::table('about_settings')->where('key', 'idol_shortname')->delete();

        $this->artisan('app:check-member-live')->assertExitCode(1);
    }

    public function test_it_automatically_fetches_streaming_info_after_online_to_offline_transition(): void
    {
        $this->setShortname('Oniel');

        $onlineItem = [
            'name' => 'Oniel',
            'type' => 'idn',
            'url_key' => 'jkt48_oniel',
            'slug' => 'oniel-idn-1',
        ];

        $nowLiveResponses = [
            [$onlineItem],
            [$onlineItem],
            [],
            [],
        ];

        $recentItem = [
            'data_id' => 'idn-oniel-1',
            'type' => 'idn',
            'idn' => [
                'username' => 'jkt48_oniel',
                'title' => 'saya kembali',
            ],
            'member' => [
                'name' => 'Cornelia Vanisa',
                'nickname' => 'Oniel',
            ],
            'live_info' => [
                'duration' => 60000,
                'viewers' => ['num' => 100],
                'date' => [
                    'start' => '2026-09-24T11:09:57.000Z',
                    'end' => '2026-09-24T11:10:57.000Z',
                ],
            ],
            'playback' => ['youtube_url' => null],
            'youtube_replay' => ['videos' => []],
            'points' => 50,
        ];

        Http::fake([
            'https://jkt48connect.test/api/now_live*' => function () use (&$nowLiveResponses) {
                return Http::response(array_shift($nowLiveResponses) ?? [], 200);
            },
            'https://jkt48connect.test/api/recent?page=1&perpage=25' => Http::response([
                'recents' => [$recentItem],
                'page' => 1,
                'perpage' => 25,
                'total_count' => 1,
            ], 200),
            'https://jkt48connect.test/api/recent/*/gifts' => Http::response([
                'gift_summary' => ['status' => 'partial'],
                'gold_summary' => ['total_gold' => 50],
                'gifts' => [],
                'list' => [],
                'users' => [],
                'fans' => [],
                'total_count' => 0,
            ], 200),
        ]);

        // Online -> Online: tidak fetch.
        $this->artisan('app:check-member-live')->assertExitCode(0);
        $this->artisan('app:check-member-live')->assertExitCode(0);

        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), '/api/recent'));
        $this->assertDatabaseCount('live_streaming', 0);

        // Online -> Offline: fetch otomatis dijalankan.
        $this->artisan('app:check-member-live')->assertExitCode(0);

        $this->assertDatabaseHas('live_streaming', [
            'live_id' => 'idn-oniel-1',
            'platform' => 'IDN App',
        ]);

        // Offline -> Offline: tidak fetch ulang.
        $this->artisan('app:check-member-live')->assertExitCode(0);

        Http::assertSentCount(6);
        $this->assertDatabaseCount('live_streaming', 1);
    }

    public function test_it_does_not_fetch_when_the_live_status_api_fails(): void
    {
        $this->setShortname('Oniel');

        $onlineItem = [
            'name' => 'Oniel',
            'type' => 'idn',
            'url_key' => 'jkt48_oniel',
            'slug' => 'oniel-idn-1',
        ];

        $calls = 0;

        Http::fake([
            'https://jkt48connect.test/api/now_live*' => function () use (&$calls, $onlineItem) {
                $calls++;

                return $calls === 1
                    ? Http::response([$onlineItem], 200)
                    : Http::response([], 500);
            },
        ]);

        $this->artisan('app:check-member-live')->assertExitCode(0);
        $this->artisan('app:check-member-live')
            ->expectsOutputToContain('Gagal mengambil status live')
            ->assertExitCode(0);

        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), '/api/recent'));
        $this->assertDatabaseCount('live_streaming', 0);
    }

    private function setShortname(string $value): void
    {
        DB::table('about_settings')->updateOrInsert(
            ['key' => 'idol_shortname'],
            ['value' => $value, 'updated_at' => now()],
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function fakeLive(array $items): void
    {
        Http::fake([
            'https://jkt48connect.test/api/now_live*' => Http::response($items, 200),
        ]);
    }
}
