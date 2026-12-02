<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // SAFETY GUARD: never run tests against the live database.
        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");
        $database = (string) config("database.connections.{$connection}.database");

        $safe = ($driver === 'sqlite') || str_contains(strtolower($database), 'test');
        if (!$safe) {
            throw new RuntimeException(
                "Refusing to run tests against database '{$database}' (driver {$driver}). " .
                "Configure a test database (name must contain 'test') or sqlite."
            );
        }
    }
}
