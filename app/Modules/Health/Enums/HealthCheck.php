<?php

declare(strict_types=1);

namespace App\Modules\Health\Enums;

enum HealthCheck: string
{
    case STORAGE = 'storage';
    case DISK = 'disk';
    case DATABASE = 'database';
    case REDIS = 'redis';
    case CACHE = 'cache';
    case QUEUE = 'queue';
    case SCHEDULER = 'scheduler';

    public function needsCache(): bool
    {
        return in_array($this, [self::CACHE, self::QUEUE, self::SCHEDULER], true);
    }
}
