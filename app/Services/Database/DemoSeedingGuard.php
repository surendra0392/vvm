<?php

namespace App\Services\Database;

use RuntimeException;

/**
 * Multi-layered guardrail preventing accidental execution of synthetic
 * demonstration seeders against production or unverified live databases.
 */
final class DemoSeedingGuard
{
    /** @return array{connection: string, database: string, driver: string, environment: string} */
    public function assertSafeToSeed(bool $explicitOperatorConfirmation = false): array
    {
        $env = (string) app()->environment();
        if (app()->isProduction() || strtolower($env) === 'production') {
            throw new RuntimeException('Demonstration seeding is strictly prohibited in production environments.');
        }

        if (config('site.allow_demo_seed') !== true) {
            throw new RuntimeException('Demonstration seeding requires site.allow_demo_seed / VVM_ALLOW_DEMO_SEED to be explicitly enabled.');
        }

        $connection = (string) config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver", '');
        $database = (string) config("database.connections.{$connection}.database", '');

        if ($database === '') {
            throw new RuntimeException('Target database identity could not be verified for demonstration seeding.');
        }

        if (preg_match('/prod|live|master_real/i', $database) === 1) {
            throw new RuntimeException("Refusing to seed demonstration dataset into production-named database [{$database}].");
        }

        $isRecognizedSandboxDatabase = $database === ':memory:'
            || preg_match('/(demo|test|sandbox)/i', $database) === 1;

        if (! $isRecognizedSandboxDatabase && ! $explicitOperatorConfirmation) {
            throw new RuntimeException(
                "Target database [{$database}] on connection [{$connection}] is not a recognized isolated demo/test database. "
                .'Point DB_DATABASE to an isolated demo database (e.g. visual_vibe_media_demo) or pass explicit isolated confirmation.',
            );
        }

        if (! in_array($env, ['local', 'development', 'testing', 'staging'], true)) {
            throw new RuntimeException("Environment [{$env}] is not permitted to run demonstration seeders.");
        }

        return [
            'connection' => $connection,
            'database' => $database,
            'driver' => $driver,
            'environment' => $env,
        ];
    }

    public function isolateSideEffects(): void
    {
        config([
            'mail.default' => 'array',
            'queue.default' => 'sync',
        ]);
    }
}
