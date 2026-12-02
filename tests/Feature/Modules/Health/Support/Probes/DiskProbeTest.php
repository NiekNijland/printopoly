<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health\Support\Probes;

use App\Modules\Health\Support\Probes\DiskProbe;
use Tests\TestCase;

final class DiskProbeTest extends TestCase
{
    public function test_it_passes_with_more_free_space_than_the_threshold(): void
    {
        config(['printopoly.health.min_free_disk_megabytes' => 1]);

        self::assertTrue(resolve(DiskProbe::class)());
    }

    public function test_it_fails_with_less_free_space_than_the_threshold(): void
    {
        config(['printopoly.health.min_free_disk_megabytes' => 1_000_000_000_000]);

        self::assertFalse(resolve(DiskProbe::class)());
    }
}
