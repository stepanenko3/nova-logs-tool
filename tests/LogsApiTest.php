<?php

namespace Stepanenko3\LogsTool\Tests;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;

class LogsApiTest extends TestCase
{
    private const API = '/nova-vendor/stepanenko3/logs-tool/logs';

    #[Test]
    public function it_lists_files_and_the_newest_logs(): void
    {
        $response = $this->getJson(self::API)->assertOk();

        $response->assertJsonPath('files.0.name', 'laravel.log');
        $this->assertMatchesRegularExpression('/^\d+ bytes$/', $response->json('files.0.sizeFormatted'));
        $response->assertJsonPath('file.name', 'laravel.log');
        $response->assertJsonPath('file.logs.total', 2);
        $response->assertJsonPath('file.logs.data.0.text', 'Fine');
        $response->assertJsonPath('file.logs.currentPage', 1);
    }

    #[Test]
    public function it_filters_by_level_and_search(): void
    {
        $this->getJson(self::API . '?file=laravel.log&selectedLevels=error')->assertJsonPath('file.logs.total', 1);
        $this->getJson(self::API . '?file=laravel.log&search=fin')->assertJsonPath('file.logs.data.0.text', 'Fine');
    }

    #[Test]
    public function an_unknown_file_is_not_an_error(): void
    {
        $this->getJson(self::API . '?file=missing.log')->assertOk()->assertJsonPath('file', null);
        $this->deleteJson(self::API . '/cache?file=missing.log')->assertOk();
    }

    #[Test]
    public function it_downloads_by_query_string_including_odd_names(): void
    {
        File::put(storage_path('logs/worker #1.log'), "[2026-12-20 10:00:00] local.INFO: x\n");

        $response = $this->get(self::API . '/download?' . http_build_query(['file' => 'worker #1.log']));

        $response->assertOk();
        $this->assertStringEndsWith('worker #1.log', $response->baseResponse->getFile()->getPathname());
        $this->get(self::API . '/laravel.log')->assertOk();
        $this->get(self::API . '/download?file=nope.log')->assertNotFound();
    }

    #[Test]
    public function download_and_delete_respect_their_callbacks(): void
    {
        $this->tool->canDownload(fn () => false)->canDelete(fn () => false);

        $this->getJson(self::API . '/permissions')->assertExactJson(['canDownload' => false, 'canDelete' => false]);
        $this->get(self::API . '/download?file=laravel.log')->assertForbidden();
        $this->deleteJson(self::API . '?file=laravel.log')->assertForbidden();
        $this->assertFileExists(storage_path('logs/laravel.log'));

        $this->tool->canDelete(fn () => true);
        $this->deleteJson(self::API . '?file=laravel.log')->assertOk();
        $this->assertFileDoesNotExist(storage_path('logs/laravel.log'));
    }

    #[Test]
    public function can_see_file_limits_the_files_per_request(): void
    {
        // #37: e.g. per role or tenant; the callback gets the request and the file.
        File::put(storage_path('logs/tenant-a.log'), "[2026-12-20 10:00:00] local.INFO: A only\n");
        File::put(storage_path('logs/tenant-b.log'), "[2026-12-20 10:00:00] local.INFO: B only\n");
        $this->tool->canSeeFile(fn ($request, $file) => $file->name === 'tenant-' . $request->header('X-Tenant') . '.log');

        $response = $this->getJson(self::API, ['X-Tenant' => 'a'])->assertOk();
        $this->assertSame(['tenant-a.log'], array_column($response->json('files'), 'name'));
        $response->assertJsonPath('file.name', 'tenant-a.log')->assertJsonPath('file.logs.data.0.text', 'A only');

        // Another tenant's file is treated as missing everywhere.
        $this->getJson(self::API . '?file=tenant-b.log', ['X-Tenant' => 'a'])->assertOk()->assertJsonPath('file', null);
        $this->get(self::API . '/download?file=tenant-b.log', ['X-Tenant' => 'a'])->assertNotFound();
        $this->get(self::API . '/laravel.log', ['X-Tenant' => 'a'])->assertNotFound();
        $this->deleteJson(self::API . '?file=tenant-b.log', [], ['X-Tenant' => 'a'])->assertNotFound();
        $this->assertFileExists(storage_path('logs/tenant-b.log'));

        $this->get(self::API . '/download?file=tenant-a.log', ['X-Tenant' => 'a'])->assertOk();
        $this->getJson(self::API, ['X-Tenant' => 'b'])->assertJsonPath('files.0.name', 'tenant-b.log');

        $this->tool->canSeeFile(null);
        $this->assertCount(3, $this->getJson(self::API)->json('files'));
    }

    #[Test]
    public function can_see_on_the_registered_tool_protects_the_api(): void
    {
        $this->tool->canSee(fn () => false);

        $this->getJson(self::API)->assertForbidden();
        $this->get(self::API . '/download?file=laravel.log')->assertForbidden();
    }
}
