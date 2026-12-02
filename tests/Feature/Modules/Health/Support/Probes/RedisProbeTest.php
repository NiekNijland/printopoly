<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health\Support\Probes;

use App\Modules\Health\Support\Probes\RedisProbe;
use RedisException;
use Tests\TestCase;

final class RedisProbeTest extends TestCase
{
    public function test_it_has_nothing_to_ping_when_neither_the_queue_nor_the_cache_uses_redis(): void
    {
        self::assertTrue(resolve(RedisProbe::class)());
    }

    public function test_it_pings_the_connections_of_the_queue_and_the_cache(): void
    {
        config(['queue.default' => 'redis', 'cache.default' => 'redis']);

        self::assertTrue(resolve(RedisProbe::class)());
    }

    public function test_it_reads_the_host_and_port_from_a_url_when_the_connection_has_one(): void
    {
        $host = config('database.redis.default.host');
        $port = config('database.redis.default.port');
        self::assertIsString($host);
        self::assertTrue(is_string($port) || is_int($port));
        config(['queue.default' => 'redis', 'queue.connections.redis.connection' => 'default', 'database.redis.default.url' => 'redis://' . $host . ':' . $port]);

        self::assertTrue(resolve(RedisProbe::class)());
    }

    public function test_it_throws_when_the_server_cannot_be_reached(): void
    {
        config(['queue.default' => 'redis', 'queue.connections.redis.connection' => 'queues', 'database.redis.queues.port' => 1, 'database.redis.queues.url' => null]);

        $this->expectException(RedisException::class);

        resolve(RedisProbe::class)();
    }

    public function test_it_sends_a_password_and_a_user_and_fails_when_the_server_refuses_them(): void
    {
        config(['queue.default' => 'redis', 'queue.connections.redis.connection' => 'default', 'database.redis.default.password' => 'wrong', 'database.redis.default.username' => 'nobody']);

        $this->expectException(RedisException::class);

        resolve(RedisProbe::class)();
    }
}
