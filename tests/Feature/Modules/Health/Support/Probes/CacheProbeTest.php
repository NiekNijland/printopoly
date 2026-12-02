<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health\Support\Probes;

use App\Modules\Health\Support\Probes\CacheProbe;
use Tests\TestCase;

final class CacheProbeTest extends TestCase
{
    public function test_it_passes_when_the_value_comes_back_and_leaves_no_key_behind(): void
    {
        self::assertTrue(resolve(CacheProbe::class)());
    }

    public function test_it_passes_on_the_real_redis_cache(): void
    {
        config(['cache.default' => 'redis']);

        self::assertTrue(resolve(CacheProbe::class)());
    }

    public function test_it_fails_when_the_cache_forgets_what_it_stores(): void
    {
        config(['cache.default' => 'null', 'cache.stores.null' => ['driver' => 'null']]);

        self::assertFalse(resolve(CacheProbe::class)());
    }
}
