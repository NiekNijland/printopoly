<?php

declare(strict_types=1);

namespace App\Modules\Health\Support\Probes;

use App\Modules\Health\Contracts\Probe;
use App\Modules\Health\Support\Heartbeats;
use Override;

final readonly class SchedulerProbe implements Probe
{
    public function __construct(private Heartbeats $heartbeats)
    {
    }

    #[Override]
    public function __invoke(): bool
    {
        return $this->heartbeats->alive(Heartbeats::scheduler());
    }
}
