<?php

declare(strict_types=1);

namespace App\Modules\Health\Support\Probes;

use App\Modules\Health\Contracts\Probe;
use App\Modules\Health\Support\Heartbeats;
use App\Support\Queue;
use Override;

final readonly class QueueProbe implements Probe
{
    public function __construct(private Heartbeats $heartbeats)
    {
    }

    #[Override]
    public function __invoke(): bool
    {
        $alive = true;

        foreach (Queue::cases() as $queue) {
            $alive = $this->heartbeats->alive(Heartbeats::queue($queue)) && $alive;
        }

        return $alive;
    }
}
