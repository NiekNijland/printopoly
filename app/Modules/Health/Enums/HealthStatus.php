<?php

declare(strict_types=1);

namespace App\Modules\Health\Enums;

enum HealthStatus: string
{
    case OK = 'ok';
    case DEGRADED = 'degraded';
}
