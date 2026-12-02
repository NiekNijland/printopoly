<?php

declare(strict_types=1);

namespace App\Modules\Health\Data;

use App\Modules\Health\Enums\HealthCheck;
use App\Modules\Health\Enums\HealthStatus;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

final class HealthData extends Data
{
    /**
     * @param list<string>|Optional $failing
     */
    public function __construct(
        public readonly HealthStatus $status,
        public readonly array|Optional $failing = new Optional(),
    ) {
    }

    /**
     * @param list<HealthCheck> $failing
     */
    public static function fromFailing(array $failing): self
    {
        if ($failing === []) {
            return new self(HealthStatus::OK);
        }

        return new self(HealthStatus::DEGRADED, array_map(static fn (HealthCheck $check): string => $check->value, $failing));
    }
}
