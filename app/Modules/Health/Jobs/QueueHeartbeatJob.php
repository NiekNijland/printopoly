<?php

declare(strict_types=1);

namespace App\Modules\Health\Jobs;

use App\Modules\Health\Support\Heartbeats;
use App\Support\Queue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\UniqueFor;
use Illuminate\Queue\InteractsWithQueue;

#[Timeout(30)]
#[Tries(1)]
#[UniqueFor(600)]
final class QueueHeartbeatJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(public readonly Queue $heartbeatQueue)
    {
        $this->onQueue($heartbeatQueue);
    }

    public function uniqueId(): string
    {
        return $this->heartbeatQueue->value;
    }

    public function handle(Heartbeats $heartbeats): void
    {
        $heartbeats->beat(Heartbeats::queue($this->heartbeatQueue));
    }
}
