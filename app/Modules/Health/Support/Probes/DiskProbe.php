<?php

declare(strict_types=1);

namespace App\Modules\Health\Support\Probes;

use App\Modules\Health\Contracts\Probe;
use Illuminate\Support\Facades\Config;
use Override;

final readonly class DiskProbe implements Probe
{
    #[Override]
    public function __invoke(): bool
    {
        $free = disk_free_space(storage_path());

        if ($free === false) {
            return false;
        }

        return $free >= Config::integer('printopoly.health.min_free_disk_megabytes') * 1048576;
    }
}
