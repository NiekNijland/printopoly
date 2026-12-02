<?php

declare(strict_types=1);

namespace App\Modules\Health\Services;

use App\Modules\Health\Contracts\Probe;
use App\Modules\Health\Data\HealthData;
use App\Modules\Health\Enums\HealthCheck;
use App\Modules\Health\Support\Probes\CacheProbe;
use App\Modules\Health\Support\Probes\DatabaseProbe;
use App\Modules\Health\Support\Probes\DiskProbe;
use App\Modules\Health\Support\Probes\QueueProbe;
use App\Modules\Health\Support\Probes\RedisProbe;
use App\Modules\Health\Support\Probes\SchedulerProbe;
use App\Modules\Health\Support\Probes\StorageProbe;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class HealthService
{
    public function __construct(
        private StorageProbe $storage,
        private DiskProbe $disk,
        private DatabaseProbe $database,
        private RedisProbe $redis,
        private CacheProbe $cache,
        private QueueProbe $queue,
        private SchedulerProbe $scheduler,
    ) {
    }

    public function report(): HealthData
    {
        $failing = [];

        foreach (HealthCheck::cases() as $check) {
            if ($this->passes($check, $failing)) {
                continue;
            }

            $failing[] = $check;
        }

        return HealthData::fromFailing($failing);
    }

    /**
     * @param list<HealthCheck> $failing
     */
    private function passes(HealthCheck $check, array $failing): bool
    {
        return rescue(fn (): bool => $this->run($check, $failing), false, false);
    }

    /**
     * @param list<HealthCheck> $failing
     */
    private function run(HealthCheck $check, array $failing): bool
    {
        if ($check->needsCache() && in_array(HealthCheck::REDIS, $failing, true) && $this->cacheUsesRedis()) {
            Log::error('Health check skipped, the cache server is down', ['check' => $check->value]);

            return false;
        }

        $passed = rescue(
            fn (): bool => ($this->probe($check))(),
            function (Throwable $throwable) use ($check): null {
                Log::error('Health check threw', ['check' => $check->value, 'exception' => $throwable]);

                return null;
            },
            false,
        );

        if ($passed === false) {
            Log::error('Health check failed', ['check' => $check->value]);
        }

        return $passed === true;
    }

    private function probe(HealthCheck $check): Probe
    {
        return match ($check) {
            HealthCheck::STORAGE => $this->storage,
            HealthCheck::DISK => $this->disk,
            HealthCheck::DATABASE => $this->database,
            HealthCheck::REDIS => $this->redis,
            HealthCheck::CACHE => $this->cache,
            HealthCheck::QUEUE => $this->queue,
            HealthCheck::SCHEDULER => $this->scheduler,
        };
    }

    private function cacheUsesRedis(): bool
    {
        return Config::string('cache.stores.' . Config::string('cache.default') . '.driver', '') === 'redis';
    }
}
