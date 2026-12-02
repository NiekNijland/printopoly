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

    public function test_it_answers_503_with_the_failing_check_and_no_cache_or_cookie(): void
    {
        $this->beatEverything();
        config(['printopoly.health.min_free_disk_megabytes' => 1_000_000_000_000]);

        $response = $this->getJson('/health');

        $response->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['disk']]);
        $this->assertStateless($response);
    }

    public function test_an_unreachable_database_and_a_dead_worker_are_both_named_in_order(): void
    {
        config(['database.connections.mongodb.dsn' => 'mongodb://127.0.0.1:1']);
        $this->getJson('/health');
        $this->travel(11)->minutes();

        $this->getJson('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'degraded', 'failing' => ['database', 'queue', 'scheduler']]);
    }

    public function test_it_answers_without_a_session_even_when_the_storage_cannot_be_written(): void
    {
        $this->beatEverything();
        $this->app->useStoragePath('/dev/null/storage');

        $this->getJson('/health')->assertServiceUnavailable()->assertJsonPath('failing.0', 'storage');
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
