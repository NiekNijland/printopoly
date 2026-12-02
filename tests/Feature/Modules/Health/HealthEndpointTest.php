<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health;

use App\Modules\Health\Support\Heartbeats;
use App\Support\Queue;
use Illuminate\Log\Logger;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Monolog\Handler\TestHandler;
use Monolog\Logger as MonologLogger;
use Monolog\LogRecord;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class HealthEndpointTest extends TestCase
{
    public function test_it_answers_ok_when_everything_works(): void
    {
        $this->beatEverything();

        $response = $this->getJson('/health');

        $response->assertOk()->assertExactJson(['status' => 'ok']);
        $this->assertStateless($response);
    }

    public function test_it_pings_the_real_redis_of_the_queue_and_the_cache(): void
    {
        config(['queue.default' => 'redis', 'cache.default' => 'redis']);
        $this->beatEverything();

        $this->getJson('/health')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_a_fresh_deploy_without_heartbeats_is_healthy_for_a_while_and_then_is_not(): void
    {
        $this->getJson('/health')->assertOk();

        $this->travel(9)->minutes();
        $this->getJson('/health')->assertOk();

        $this->travel(2)->minutes();
        $this->getJson('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['queue', 'scheduler']]);
    }

    public function test_a_heartbeat_makes_a_silent_worker_healthy_again(): void
    {
        $this->getJson('/health')->assertOk();
        $this->travel(11)->minutes();
        $this->getJson('/health')->assertServiceUnavailable();

        $this->beatEverything();

        $this->getJson('/health')->assertOk();
    }

    public function test_a_stale_queue_heartbeat_fails_the_queue_check_only(): void
    {
        $this->beatEverything();
        $this->travel(11)->minutes();
        resolve(Heartbeats::class)->beat(Heartbeats::scheduler());

        $this->getJson('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['queue']]);
    }

    public function test_one_silent_queue_fails_the_queue_check(): void
    {
        $heartbeats = resolve(Heartbeats::class);
        $this->beatEverything();
        $this->travel(11)->minutes();
        $heartbeats->beat(Heartbeats::scheduler());
        $heartbeats->beat(Heartbeats::queue(Queue::DEFAULT));

        $this->getJson('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['queue']]);
    }

    public function test_a_stale_scheduler_heartbeat_fails_the_scheduler_check_only(): void
    {
        $this->beatEverything();
        $this->travel(11)->minutes();
        foreach (Queue::cases() as $queue) {
            resolve(Heartbeats::class)->beat(Heartbeats::queue($queue));
        }

        $this->getJson('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['scheduler']]);
    }

    public function test_an_unreachable_database_fails_the_database_check(): void
    {
        $this->beatEverything();
        config(['database.connections.mongodb.dsn' => 'mongodb://127.0.0.1:1']);

        $this->getJson('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['database']]);
    }

    public function test_an_unreachable_redis_fails_the_redis_check_and_what_needs_the_cache(): void
    {
        config([
            'queue.default' => 'redis',
            'queue.connections.redis.connection' => 'queues',
            'database.redis.queues.host' => '127.0.0.1',
            'database.redis.queues.port' => 1,
            'database.redis.queues.url' => null,
        ]);
        $this->beatEverything();

        $this->getJson('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['redis']]);
    }

    public function test_an_unreachable_redis_behind_the_cache_also_fails_the_cache_queue_and_scheduler(): void
    {
        config([
            'cache.default' => 'redis',
            'cache.stores.redis.connection' => 'cache',
            'database.redis.cache.host' => '127.0.0.1',
            'database.redis.cache.port' => 1,
            'database.redis.cache.url' => null,
        ]);

        $this->getJson('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['redis', 'cache', 'queue', 'scheduler']]);
    }

    public function test_a_cache_that_forgets_what_it_stores_fails_the_cache_check(): void
    {
        config(['cache.default' => 'null', 'cache.stores.null' => ['driver' => 'null']]);

        $this->getJson('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['cache', 'queue', 'scheduler']]);
    }

    public function test_a_storage_folder_that_cannot_be_written_fails_the_storage_check_even_when_logging_fails_too(): void
    {
        $this->beatEverything();
        $this->app->useStoragePath('/dev/null/storage');

        $this->getJson('/health')->assertServiceUnavailable()->assertJsonPath('status', 'degraded')->assertJsonPath('failing.0', 'storage');
    }

    public function test_too_little_free_disk_fails_the_disk_check(): void
    {
        $this->beatEverything();
        config(['printopoly.health.min_free_disk_megabytes' => 1_000_000_000_000]);

        $this->getJson('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['disk']]);
    }

    public function test_several_failing_checks_are_all_named_in_order_and_one_failure_does_not_stop_the_others(): void
    {
        $this->beatEverything();
        config(['database.connections.mongodb.dsn' => 'mongodb://127.0.0.1:1', 'printopoly.health.min_free_disk_megabytes' => 1_000_000_000_000]);

        $this->getJson('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['disk', 'database']]);
    }

    public function test_the_answer_never_leaks_a_host_a_credential_or_an_error_and_the_log_keeps_them(): void
    {
        $this->beatEverything();
        config([
            'logging.default' => 'capture',
            'logging.channels.capture' => ['driver' => 'monolog', 'handler' => TestHandler::class],
            'database.connections.mongodb.dsn' => 'mongodb://db-secret-host.internal:1',
            'database.connections.mongodb.username' => 'secret-user',
            'database.connections.mongodb.password' => 'secret-password',
            'queue.default' => 'redis',
            'queue.connections.redis.connection' => 'queues',
            'database.redis.queues.host' => '127.0.0.1',
            'database.redis.queues.port' => 1,
            'database.redis.queues.password' => 'redis-secret-password',
            'database.redis.queues.url' => null,
        ]);

        $response = $this->getJson('/health');
        $body = $response->getContent();

        $response->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['database', 'redis']]);
        self::assertIsString($body);

        foreach (['db-secret-host', 'secret-user', 'secret-password', 'redis-secret-password', '127.0.0.1', 'mongodb', 'Exception', 'Redis', 'trace'] as $secret) {
            self::assertStringNotContainsString($secret, $body);
        }

        $channel = Log::channel('capture');
        self::assertInstanceOf(Logger::class, $channel);
        $monolog = $channel->getLogger();
        self::assertInstanceOf(MonologLogger::class, $monolog);
        $handler = $monolog->getHandlers()[0];
        self::assertInstanceOf(TestHandler::class, $handler);
        self::assertTrue($handler->hasErrorThatContains('Health check threw'));
        self::assertSame(['database', 'redis'], array_map(static fn (LogRecord $record): mixed => $record->context['check'] ?? null, $handler->getRecords()));
    }

    private function beatEverything(): void
    {
        $heartbeats = resolve(Heartbeats::class);
        $heartbeats->beat(Heartbeats::scheduler());

        foreach (Queue::cases() as $queue) {
            $heartbeats->beat(Heartbeats::queue($queue));
        }
    }

    /**
     * @param TestResponse<Response> $response
     */
    private function assertStateless(TestResponse $response): void
    {
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertSame([], $response->headers->getCookies());
        self::assertFalse($response->headers->has('Set-Cookie'));
    }
}
