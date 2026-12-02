<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Health\Support\Probes;

use App\Modules\Health\Support\Probes\DatabaseProbe;
use MongoDB\Driver\Exception\Exception as MongoException;
use Tests\TestCase;

final class DatabaseProbeTest extends TestCase
{
    public function test_it_pings_and_reads_from_the_real_database(): void
    {
        self::assertTrue(resolve(DatabaseProbe::class)());
    }

    public function test_it_throws_when_the_database_cannot_be_reached(): void
    {
        config(['database.connections.mongodb.dsn' => 'mongodb://127.0.0.1:1']);

        $this->expectException(MongoException::class);

        resolve(DatabaseProbe::class)();
    }

    public function test_it_sends_the_configured_credentials_and_fails_when_they_are_refused(): void
    {
        config(['database.connections.mongodb.username' => 'nobody', 'database.connections.mongodb.password' => 'wrong']);

        $this->expectException(MongoException::class);

        resolve(DatabaseProbe::class)();
    }
}
