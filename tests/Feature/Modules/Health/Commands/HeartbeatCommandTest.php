<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health\Commands;

use App\Modules\Health\Commands\HeartbeatCommand;
use App\Modules\Health\Jobs\QueueHeartbeatJob;
use App\Modules\Health\Support\Heartbeats;
use App\Support\Queue;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue as QueueFacade;
use Tests\TestCase;

final class HeartbeatCommandTest extends TestCase
{
    public function test_it_records_the_scheduler_and_sends_one_job_through_every_queue(): void
    {
        QueueFacade::fake([QueueHeartbeatJob::class]);

        self::assertSame(0, Artisan::call('printopoly:heartbeat'));

        self::assertTrue(resolve(Heartbeats::class)->alive(Heartbeats::scheduler()));

        foreach (Queue::cases() as $queue) {
            QueueFacade::assertPushedOn($queue->value, QueueHeartbeatJob::class, static fn (QueueHeartbeatJob $job): bool => $job->heartbeatQueue === $queue);
        }

        QueueFacade::assertPushed(QueueHeartbeatJob::class, count(Queue::cases()));
    }

    public function test_it_is_registered_under_its_signature(): void
    {
        self::assertInstanceOf(HeartbeatCommand::class, Artisan::all()['printopoly:heartbeat']);
    }

    public function test_it_is_scheduled_every_minute_on_one_server(): void
    {
        $events = array_values(array_filter(
            resolve(Schedule::class)->events(),
            static fn (Event $event): bool => str_contains($event->command ?? '', 'printopoly:heartbeat'),
        ));

        self::assertCount(1, $events);
        self::assertSame('* * * * *', $events[0]->expression);
        self::assertTrue($events[0]->onOneServer);
        self::assertTrue($events[0]->withoutOverlapping);
    }
}
