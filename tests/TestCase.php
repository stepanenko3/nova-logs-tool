<?php

namespace Stepanenko3\LogsTool\Tests;

use Illuminate\Support\Facades\File;
use Laravel\Nova\Nova;
use Orchestra\Testbench\TestCase as Orchestra;
use Stepanenko3\LaravelLogViewer\Helpers\LogReader;
use Stepanenko3\LaravelLogViewer\LogViewer;
use Stepanenko3\LaravelLogViewer\LogViewerServiceProvider;
use Stepanenko3\LogsTool\LogsTool;
use Stepanenko3\LogsTool\LogsToolServiceProvider;

abstract class TestCase extends Orchestra
{
    protected LogsTool $tool;

    protected function setUp(): void
    {
        parent::setUp();

        Nova::flush();
        Nova::tools([$this->tool = new LogsTool()]);
        $this->tool->canDownload(fn () => true)->canDelete(fn () => true);

        File::cleanDirectory(storage_path('logs'));
        LogViewer::clearFileCache();
        File::put(storage_path('logs/laravel.log'), "[2026-12-20 10:00:00] local.ERROR: Boom\n[2026-12-20 10:01:00] local.INFO: Fine\n");
    }

    protected function tearDown(): void
    {
        // Readers are cached statically and write their index to the cache when destroyed:
        // let that happen while the application still exists.
        LogReader::$_instances = [];
        File::cleanDirectory(storage_path('logs'));

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [LogViewerServiceProvider::class, LogsToolServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        // Laravel Nova is not installed in tests: tests/Fixtures/nova-stub stands in
        // for the few Nova classes this package uses. Its middleware groups are empty.
        $app['router']->middlewareGroup('nova', []);
        $app['router']->middlewareGroup('nova:api', []);
        $app['config']->set('cache.default', 'array');
    }
}
