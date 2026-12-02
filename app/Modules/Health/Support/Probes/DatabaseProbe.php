<?php

declare(strict_types=1);

namespace App\Modules\Health\Support\Probes;

use App\Modules\Health\Contracts\Probe;
use Illuminate\Support\Facades\Config;
use MongoDB\Client;
use Override;

final readonly class DatabaseProbe implements Probe
{
    #[Override]
    public function __invoke(): bool
    {
        $milliseconds = Config::integer('printopoly.health.timeout_seconds') * 1000;
        $options = [
            'authSource' => Config::string('database.connections.mongodb.options.authSource'),
            'serverSelectionTimeoutMS' => $milliseconds,
            'connectTimeoutMS' => $milliseconds,
            'socketTimeoutMS' => $milliseconds,
        ];
        $username = Config::string('database.connections.mongodb.username', '');

        if ($username !== '') {
            $options['username'] = $username;
            $options['password'] = Config::string('database.connections.mongodb.password', '');
        }

        $client = new Client(Config::string('database.connections.mongodb.dsn'), $options);
        $database = Config::string('database.connections.mongodb.database');

        $client->selectDatabase($database)->command(['ping' => 1]);
        $client->selectCollection($database, Config::string('database.migrations.table'))->findOne([], ['maxTimeMS' => $milliseconds]);

        return true;
    }
}
