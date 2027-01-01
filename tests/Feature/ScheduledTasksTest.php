<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Tests\TestCase;

class ScheduledTasksTest extends TestCase
{
    public function test_scheduled_commands_run_at_their_required_intervals(): void
    {
        $this->app->make(Kernel::class);

        $events = collect($this->app->make(Schedule::class)->events());

        $recent = $events->first(
            fn ($event): bool => str_contains((string) $event->command, 'app:fetch-streaming-info'),
        );

        // Detail live streaming hanya di-fetch saat transisi Online -> Offline
        // atau lewat aksi manual, bukan lewat scheduler berkala.
        $this->assertNull($recent);

        $nowLive = $events->first(
            fn ($event): bool => str_contains((string) $event->command, 'app:check-member-live'),
        );

        $this->assertNotNull($nowLive);
        $this->assertSame('* * * * *', $nowLive->expression);

        $theater = $events->first(
            fn ($event): bool => str_contains((string) $event->command, 'app:fetch-theater-shows'),
        );

        $this->assertNotNull($theater);
        $this->assertSame('0 0 * * *', $theater->expression);

        $record = $events->first(
            fn ($event): bool => str_contains((string) $event->command, 'app:record-member-live'),
        );

        $this->assertNotNull($record);
        $this->assertSame('*/5 * * * *', $record->expression);

        $finalize = $events->first(
            fn ($event): bool => str_contains((string) $event->command, 'app:finalize-live-recordings'),
        );

        $this->assertNotNull($finalize);
        $this->assertSame('* * * * *', $finalize->expression);

        $prune = $events->first(
            fn ($event): bool => str_contains((string) $event->command, 'app:prune-live-recordings'),
        );

        $this->assertNotNull($prune);
        $this->assertSame('15 3 * * *', $prune->expression);
    }
}
