<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $config = $app['config'];
        $sqlite = $config->get('database.connections.sqlite', []);
        $mail = $config->get('mail.mailers.array', []);

        if (! $app->environment('testing')
            || $app->configurationIsCached()
            || $config->get('database.default') !== 'sqlite'
            || ($sqlite['driver'] ?? null) !== 'sqlite'
            || ($sqlite['database'] ?? null) !== ':memory:'
            || ! empty($sqlite['url'])
            || $config->get('mail.default') !== 'array'
            || ($mail['transport'] ?? null) !== 'array'
            || $config->get('cache.default') !== 'array'
            || $config->get('session.driver') !== 'array'
            || $config->get('queue.default') !== 'sync'
            || $config->get('filesystems.default') !== 'local'
            || $app->storagePath() !== $app->basePath('storage')) {
            throw new RuntimeException('Unsafe test configuration. Tests require uncached testing configuration, in-memory SQLite and mail, and isolated storage.');
        }

        // The test runner calls this method before starting RefreshDatabase.
        $config->set([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'app.previous_keys' => [],
            'database.connections' => ['sqlite' => $sqlite],
            'mail.mailers' => ['array' => $mail],
            'filesystems.disks' => [
                'local' => $config->get('filesystems.disks.local'),
                'public' => $config->get('filesystems.disks.public'),
            ],
        ]);
        Storage::fake('local');
        Storage::fake('public');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
