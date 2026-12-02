<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health\Support\Probes;

use App\Modules\Health\Support\Heartbeats;
use App\Modules\Health\Support\Probes\SchedulerProbe;
use Tests\TestCase;

final class SchedulerProbeTest extends TestCase
{
    public function test_it_passes_with_a_fresh_heartbeat(): void
    {
        resolve(Heartbeats::class)->beat(Heartbeats::scheduler());

        self::assertTrue(resolve(SchedulerProbe::class)());
    }

    public function test_it_fails_with_a_stale_heartbeat(): void
    {
        resolve(Heartbeats::class)->beat(Heartbeats::scheduler());
        $this->travel(11)->minutes();

        self::assertFalse(resolve(SchedulerProbe::class)());
    }
}
