<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health\Services;

use App\Modules\Health\Enums\HealthStatus;
use App\Modules\Health\Services\HealthService;
use App\Modules\Health\Support\Heartbeats;
use App\Support\Queue;
use Spatie\LaravelData\Optional;
use Tests\TestCase;

final class HealthServiceTest extends TestCase
{
    public function test_it_reports_ok_without_a_failing_list(): void
    {
        $this->beatEverything();

        $report = resolve(HealthService::class)->report();

        self::assertSame(HealthStatus::OK, $report->status);
        self::assertInstanceOf(Optional::class, $report->failing);
    }

    public function test_a_fresh_deploy_without_heartbeats_is_healthy_for_ten_minutes_and_then_is_not(): void
    {
        $service = resolve(HealthService::class);

        self::assertSame(HealthStatus::OK, resolve(HealthService::class)->report()->status);

        $this->travel(9)->minutes();
        self::assertSame(HealthStatus::OK, resolve(HealthService::class)->report()->status);

        $this->travel(2)->minutes();
        self::assertSame(['queue', 'scheduler'], $service->report()->failing);
    }

    public function test_a_heartbeat_makes_a_silent_worker_healthy_again(): void
    {
        $service = resolve(HealthService::class);
        $service->report();
        $this->travel(11)->minutes();
        self::assertSame(HealthStatus::DEGRADED, resolve(HealthService::class)->report()->status);

        $this->beatEverything();

        self::assertSame(HealthStatus::OK, resolve(HealthService::class)->report()->status);
    }

    public function test_a_silent_scheduler_fails_only_the_scheduler(): void
    {
        $this->beatEverything();
        $this->travel(11)->minutes();
        $this->beatQueues();

        self::assertSame(['scheduler'], resolve(HealthService::class)->report()->failing);
    }

    public function test_one_silent_queue_fails_the_queue_check(): void
    {
        $this->beatEverything();
        $this->travel(11)->minutes();
        resolve(Heartbeats::class)->beat(Heartbeats::scheduler());
        resolve(Heartbeats::class)->beat(Heartbeats::queue(Queue::DEFAULT));

        self::assertSame(['queue'], resolve(HealthService::class)->report()->failing);
    }

    public function test_a_cache_that_forgets_what_it_stores_fails_the_cache_and_what_reads_through_it(): void
    {
        config(['cache.default' => 'null', 'cache.stores.null' => ['driver' => 'null']]);

        self::assertSame(['cache', 'queue', 'scheduler'], resolve(HealthService::class)->report()->failing);
    }

    public function test_a_redis_that_is_down_also_fails_the_cache_queue_and_scheduler_without_asking_them(): void
    {
        config([
            'cache.default' => 'redis',
            'cache.stores.redis.connection' => 'cache',
            'database.redis.cache.host' => '127.0.0.1',
            'database.redis.cache.port' => 1,
            'database.redis.cache.url' => null,
        ]);

        self::assertSame(['redis', 'cache', 'queue', 'scheduler'], resolve(HealthService::class)->report()->failing);
    }

    public function test_a_redis_that_is_down_behind_the_queue_only_fails_redis(): void
    {
        config([
            'queue.default' => 'redis',
            'queue.connections.redis.connection' => 'queues',
            'database.redis.queues.host' => '127.0.0.1',
            'database.redis.queues.port' => 1,
            'database.redis.queues.url' => null,
        ]);
        $this->beatEverything();

        self::assertSame(['redis'], resolve(HealthService::class)->report()->failing);
    }

    public function test_one_failing_check_does_not_stop_the_others_and_a_broken_log_does_not_crash_it(): void
    {
        $this->beatEverything();
        $this->app->useStoragePath('/dev/null/storage');
        config(['database.connections.mongodb.dsn' => 'mongodb://127.0.0.1:1', 'printopoly.health.min_free_disk_megabytes' => 1_000_000_000_000]);

        self::assertSame(['storage', 'disk', 'database'], resolve(HealthService::class)->report()->failing);
    }

    public function healthStatus(): HealthStatus
    {
        return resolve(HealthService::class)->report()->status;
    }

    private function beatEverything(): void
    {
        resolve(Heartbeats::class)->beat(Heartbeats::scheduler());
        $this->beatQueues();
    }

    private function beatQueues(): void
    {
        foreach (Queue::cases() as $queue) {
            resolve(Heartbeats::class)->beat(Heartbeats::queue($queue));
        }
    }
}
