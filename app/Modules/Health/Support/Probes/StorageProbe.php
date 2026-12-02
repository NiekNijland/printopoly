<?php

declare(strict_types=1);

namespace App\Modules\Health\Support\Probes;

use App\Modules\Health\Contracts\Probe;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;

final readonly class StorageProbe implements Probe
{
    #[Override]
    public function __invoke(): bool
    {
        $writable = true;

        foreach ([storage_path('logs'), storage_path('framework')] as $directory) {
            $writable = $this->writes($directory) && $writable;
        }

        return $writable;
    }

    private function writes(string $directory): bool
    {
        if (! is_dir($directory) || ! is_writable($directory)) {
            return false;
        }

        $path = $directory . '/.health-' . Str::uuid()->toString();
        $written = file_put_contents($path, 'ok');

        return is_file($path) && File::delete($path) && $written === 2;
    }
}
