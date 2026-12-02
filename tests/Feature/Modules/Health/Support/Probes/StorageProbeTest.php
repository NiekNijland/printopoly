<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health\Support\Probes;

use App\Modules\Health\Support\Probes\StorageProbe;
use Tests\TestCase;

final class StorageProbeTest extends TestCase
{
    public function test_it_passes_when_the_log_and_framework_folders_can_be_written_and_leaves_nothing_behind(): void
    {
        $before = glob(storage_path('logs/.health-*'));

        self::assertTrue(resolve(StorageProbe::class)());
        self::assertSame($before, glob(storage_path('logs/.health-*')));
    }

    public function test_it_fails_when_a_folder_is_missing(): void
    {
        $this->app->useStoragePath('/dev/null/storage');

        self::assertFalse(resolve(StorageProbe::class)());
    }
}
