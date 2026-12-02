<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health\Support\Probes;

use App\Modules\Health\Support\Heartbeats;
use App\Modules\Health\Support\Probes\QueueProbe;
use App\Support\Queue;
use Tests\TestCase;

final class QueueProbeTest extends TestCase
{
    public function test_it_passes_when_every_queue_has_a_fresh_heartbeat(): void
    {
        foreach (Queue::cases() as $queue) {
            resolve(Heartbeats::class)->beat(Heartbeats::queue($queue));
        }

        self::assertTrue(resolve(QueueProbe::class)());
    }

    public function test_it_fails_when_one_queue_has_gone_silent_and_still_checks_the_others(): void
    {
        foreach (Queue::cases() as $queue) {
            resolve(Heartbeats::class)->beat(Heartbeats::queue($queue));
        }

        $this->travel(11)->minutes();
        resolve(Heartbeats::class)->beat(Heartbeats::queue(Queue::DEFAULT));

        self::assertFalse(resolve(QueueProbe::class)());
    }
}
