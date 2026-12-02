<?php

declare(strict_types=1);

namespace App\Modules\Health\Contracts;

interface Probe
{
    public function __invoke(): bool;
}
