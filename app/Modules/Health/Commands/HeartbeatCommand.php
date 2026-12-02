<?php

declare(strict_types=1);

namespace App\Modules\Health\Commands;

use App\Modules\Health\Jobs\QueueHeartbeatJob;
use App\Modules\Health\Support\Heartbeats;
use App\Support\Queue;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Record that the scheduler runs and send a heartbeat job through every queue, for the health check')]
#[Signature('printopoly:heartbeat')]
final class HeartbeatCommand extends Command
{
    public function handle(Heartbeats $heartbeats): int
    {
        $heartbeats->beat(Heartbeats::scheduler());

        foreach (Queue::cases() as $queue) {
            dispatch(new QueueHeartbeatJob($queue));
        }

        return self::SUCCESS;
    }
}
