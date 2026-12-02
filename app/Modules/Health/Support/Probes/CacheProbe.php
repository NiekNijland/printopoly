<?php

declare(strict_types=1);

namespace App\Modules\Health\Support\Probes;

use App\Modules\Health\Contracts\Probe;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Override;

final readonly class CacheProbe implements Probe
{
    #[Override]
    public function __invoke(): bool
    {
        $key = 'health:roundtrip:' . Str::uuid()->toString();
        $value = Str::uuid()->toString();

        Cache::put($key, $value, 60);
        $read = Cache::get($key);
        Cache::forget($key);

        return $read === $value;
    }
}
