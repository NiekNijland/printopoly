<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health\Support;

use App\Modules\Health\Support\Heartbeats;
use App\Support\Queue;
use Tests\TestCase;

final class HeartbeatsTest extends TestCase
{
    public function test_a_beat_is_alive_for_ten_minutes_and_then_stale(): void
    {
        $heartbeats = resolve(Heartbeats::class);
        $heartbeats->beat(Heartbeats::scheduler());

        $this->travel(10)->minutes();
        self::assertTrue($heartbeats->alive(Heartbeats::scheduler()));

        $this->travel(1)->minutes();
        self::assertFalse($heartbeats->alive(Heartbeats::scheduler()));
    }

    public function test_a_name_never_seen_is_alive_for_ten_minutes_after_it_was_first_asked_for(): void
    {
        $heartbeats = resolve(Heartbeats::class);

        self::assertTrue($heartbeats->alive(Heartbeats::queue(Queue::PDF)));

        $this->travel(10)->minutes();
        self::assertTrue($heartbeats->alive(Heartbeats::queue(Queue::PDF)));

        $this->travel(1)->minutes();
        self::assertFalse($heartbeats->alive(Heartbeats::queue(Queue::PDF)));
    }

    public function test_a_beat_ends_the_grace_period_so_a_later_cache_flush_gets_a_new_one(): void
    {
        $heartbeats = resolve(Heartbeats::class);
        $heartbeats->alive(Heartbeats::scheduler());
        $this->travel(5)->minutes();
        $heartbeats->beat(Heartbeats::scheduler());
        $this->travel(60)->minutes();
        cache()->flush();

        self::assertTrue($heartbeats->alive(Heartbeats::scheduler()));
    }

    public function test_the_names_differ_per_queue(): void
    {
        self::assertSame('scheduler', Heartbeats::scheduler());
        self::assertSame('queue:default', Heartbeats::queue(Queue::DEFAULT));
        self::assertSame('queue:pdf', Heartbeats::queue(Queue::PDF));
    }

    public function test_it_reads_the_timestamp_back_from_redis_where_numbers_come_back_as_strings(): void
    {
        config(['cache.default' => 'redis']);
        $heartbeats = resolve(Heartbeats::class);

        $heartbeats->beat(Heartbeats::scheduler());

        self::assertTrue($heartbeats->alive(Heartbeats::scheduler()));
        $this->travel(11)->minutes();
        self::assertFalse($heartbeats->alive(Heartbeats::scheduler()));
    }
}
