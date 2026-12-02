<?php

declare(strict_types=1);

namespace App\Modules\Health\Support\Probes;

use App\Modules\Health\Contracts\Probe;
use Illuminate\Support\Facades\Config;
use Override;
use Redis;
use RuntimeException;

final readonly class RedisProbe implements Probe
{
    #[Override]
    public function __invoke(): bool
    {
        foreach ($this->connections() as $name) {
            $this->ping($name);
        }

        return true;
    }

    /**
     * @return list<string>
     */
    private function connections(): array
    {
        $names = [];

        if (Config::string('queue.default') === 'redis') {
            $names[] = Config::string('queue.connections.redis.connection', 'default');
        }

        $store = Config::string('cache.default');

        if (Config::string('cache.stores.' . $store . '.driver', '') === 'redis') {
            $names[] = Config::string('cache.stores.' . $store . '.connection', 'default');
            $names[] = Config::string('cache.stores.' . $store . '.lock_connection', 'default');
        }

        return array_values(array_unique($names));
    }

    private function ping(string $name): void
    {
        $config = Config::array('database.redis.' . $name);
        $setting = static function (string $key, string $default) use ($config): string {
            $value = $config[$key] ?? null;

            return is_string($value) || is_int($value) ? (string) $value : $default;
        };
        $url = parse_url($setting('url', ''));
        $source = is_array($url) ? $url : [];
        $host = $source['host'] ?? $setting('host', '127.0.0.1');
        $port = $source['port'] ?? (int) $setting('port', '6379');
        $username = $source['user'] ?? $setting('username', '');
        $password = $source['pass'] ?? $setting('password', '');
        $seconds = (float) Config::integer('printopoly.health.timeout_seconds');

        $redis = new Redis();

        throw_unless($redis->connect($host, $port, $seconds, null, 0, $seconds), RuntimeException::class, 'Redis did not connect.');

        if ($password !== '') {
            $redis->auth($username === '' ? $password : [$username, $password]);
        }

        $redis->select((int) $setting('database', '0'));
        $redis->ping();
        $redis->close();
    }
}
