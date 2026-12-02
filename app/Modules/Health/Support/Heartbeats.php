<?php

declare(strict_types=1);

namespace App\Modules\Health\Support;

use App\Support\Queue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

final class Heartbeats
{
    private const int KEEP_SECONDS = 604800;

    public static function scheduler(): string
    {
        return 'scheduler';
    }

    public static function queue(Queue $queue): string
    {
        return 'queue:' . $queue->value;
    }

    public function beat(string $name): void
    {
        Cache::put($this->key($name), now()->getTimestamp(), self::KEEP_SECONDS);
        Cache::forget($this->graceKey($name));
    }

    public function alive(string $name): bool
    {
        $window = Config::integer('printopoly.health.heartbeat_stale_minutes') * 60;
        $last = $this->read($this->key($name));

        if ($last !== null) {
            return now()->getTimestamp() - $last <= $window;
        }

        Cache::add($this->graceKey($name), now()->getTimestamp(), self::KEEP_SECONDS);
        $since = $this->read($this->graceKey($name));

        return $since !== null && now()->getTimestamp() - $since <= $window;
    }

    private function read(string $key): ?int
    {
        $value = Cache::get($key);

        return is_numeric($value) ? (int) $value : null;
    }

    private function key(string $name): string
    {
        return 'health:heartbeat:' . $name;
    }

    private function graceKey(string $name): string
    {
        return 'health:grace:' . $name;
    }
}
