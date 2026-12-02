<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health\Jobs;

use App\Modules\Health\Jobs\QueueHeartbeatJob;
use App\Modules\Health\Support\Heartbeats;
use App\Support\Queue;
use Tests\TestCase;

final class QueueHeartbeatJobTest extends TestCase
{
    public function test_a_worker_that_handles_it_records_the_heartbeat_of_its_queue(): void
    {
        $heartbeats = resolve(Heartbeats::class);
        $pdf = new QueueHeartbeatJob(Queue::PDF);

        $pdf->handle($heartbeats);

        $this->travel(9)->minutes();
        self::assertTrue($heartbeats->alive(Heartbeats::queue(Queue::PDF)));

        $this->travel(2)->minutes();
        self::assertFalse($heartbeats->alive(Heartbeats::queue(Queue::PDF)));
    }

    public function test_it_waits_on_its_own_queue_and_is_unique_per_queue(): void
    {
        $job = new QueueHeartbeatJob(Queue::PDF);

        self::assertSame(Queue::PDF, $job->heartbeatQueue);
        self::assertSame('pdf', $job->uniqueId());
        self::assertSame('default', new QueueHeartbeatJob(Queue::DEFAULT)->uniqueId());
    }
}
