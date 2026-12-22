# Nova tool to view logs

[![Latest Version on Packagist](https://img.shields.io/packagist/v/stepanenko3/nova-logs-tool.svg?style=flat-square)](https://packagist.org/packages/stepanenko3/nova-logs-tool)
[![Total Downloads](https://img.shields.io/packagist/dt/stepanenko3/nova-logs-tool.svg?style=flat-square)](https://packagist.org/packages/stepanenko3/nova-logs-tool)
[![License](https://poser.pugx.org/stepanenko3/nova-logs-tool/license)](https://packagist.org/packages/stepanenko3/nova-logs-tool)

![screenshot of tool](screenshots/tool.png)

## Description

A Laravel Nova tool to manage and keep track of each one of your logs files.

## Features

- 📂 View all the Laravel logs in your storage/logs directory,
- 📂 Logs from nested directories,
- 🔍 Search the logs,
- 🎚 Filter by log level (error, info, debug, etc.),
- 💾 Download & delete log files from the UI,
- ✅ Horizon log support,
- ⌚️ Polling logs,
- ⚫️ Dark mode,
- 📱 Responsive,
- 🕔 Show loading time and memory

## Requirements

- `php: ^8.2`
- `laravel/framework: ^12.0|^13.0`
- `laravel/nova: ^5.0`

## Installation

You can install the package in to a Laravel app that uses [Nova](https://nova.laravel.com) via composer:

```bash
composer require stepanenko3/nova-logs-tool
```

Next up, you must register the tool with Nova. This is typically done in the `tools` method of the `NovaServiceProvider`.

```php
// in app/Providers/NovaServiceProvider.php

// ...

public function tools()
{
    return [
        // ...
        new \Stepanenko3\LogsTool\LogsTool(),
    ];
}
```

The tool reads the files in `storage/logs` through `stepanenko3/laravel-log-viewer`. To change its settings
(entries per page, file order, which files are shown), publish that package's configuration:

```bash
php artisan vendor:publish --tag=log-viewer-config
```

## Authorization

```php
// in app/Providers/NovaServiceProvider.php

// ...

public function tools()
{
    return [
        // ...
        // don't return plain `true` value or anyone can see/download/delete the logs, make sure to check if user has permission.
        (new \Stepanenko3\LogsTool\LogsTool())
                ->canSee(fn () => auth()->user()->canSee())
                ->canDownload(fn () =>   auth()->user()->canDownload())
                ->canDelete(fn () => true),
    ];
}
```

## Usage

Click on the "nova-logs-tool" menu item in your Nova app to see the tool provided by this package.

Possible environment variables:

``` env
LOG_VIEWER_FILES_ORDER=newest
LOG_VIEWER_PER_PAGE=25
```

### Which files a user sees

`canSeeFile()` decides per request and file, e.g. by role or tenant. Hidden files are left out of the list and are
treated as missing for showing, downloading, deleting and clearing the cache:

```php
(new \Stepanenko3\LogsTool\LogsTool())
    ->canSeeFile(fn (Request $request, $file) => $request->user()->isAdmin()
        || str_starts_with($file->name, 'tenant-' . $request->user()->tenant_id));
```

`$file->name` is the path relative to `storage/logs`, `$file->path` the full path.

### Server logs

Add absolute patterns to `include_files` in `config/log-viewer.php` to read nginx's error log, php-fpm's log and PHP's
`error_log` next to Laravel's:

```php
'include_files' => [
    '*.log',
    '/var/log/nginx/error.log',
    '/var/log/php-fpm/*.log',
],
```

Their entries get the usual levels, and the source (`nginx`, `php-fpm`, `php`) shows as the environment. The web server
user needs read access to the files.

## Show latest logs on Dashboard

Create Metric class in app/Nova/Metrics

```php
<?php

namespace App\Nova\Metrics;

use Carbon\Carbon;
use Laravel\Nova\Metrics\MetricTableRow;
use Laravel\Nova\Metrics\Table;
use Stepanenko3\LaravelLogViewer\LogFile;

class LatestLogs extends Table
{
    private array $levels_classes = [
        'debug' => 'text-sky-500',
        'info' => 'text-sky-500',
        'notice' => 'text-sky-500',
        'warning' => 'text-yellow-500',
        'error' => 'text-red-500',
        'critical' => 'text-red-500',
        'alert' => 'text-red-500',
        'emergency' => 'text-red-500',
        'processed' => 'text-sky-500',
    ];

    private array $level_icons = [
        'alert' => 'bell',
        'critical' => 'shield-exclamation',
        'debug' => 'code',
        'emergency' => 'speakerphone',
        'error' => 'exclamation-circle',
        'info' => 'information-circle',
        'notice' => 'annotation',
        'warning' => 'exclamation',
    ];

    public function __construct(
        protected ?string $file = null,
        protected int $countLastRow = 3,
    ) {
        //
    }

    public function calculate()
    {
        $logFile = LogFile::all()->first();

        $query = LogFile::get(
            selectedFileName: $this->file ?: $logFile->name,
            page: 1,
            perPage: $this->countLastRow,
            direction: LogFile::NEWEST_FIRST,
        );

        foreach ($query['logs'] as $line) {
            $rows[] = MetricTableRow::make()
                ->icon($this->level_icons[$line->level->value])
                ->iconClass($this->levels_classes[$line->level->value])
                ->title($line->text)
                ->subtitle(Carbon::create($line->time)->diffForHumans());
        }

        return $rows;
    }
}
```

Add Metric declaration code to Cards method of Dashboard class

```php
(new LatestLogs('laravel.log', 3)),
// Or show logs from last modified file
(new LatestLogs(null, 5)),
```

### Screenshots

![screenshot of the logs tool](screenshots/tool-dark.png)
![screenshot of the logs tool](screenshots/tool-detail.png)
![screenshot of the logs tool](screenshots/tool-detail-dark.png)
![screenshot of the logs tool](screenshots/tool-mobile.png)
![screenshot of the logs tool](screenshots/tool-mobile-dark.png)

### Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Credits

- [Artem Stepanenko](https://github.com/stepanenko3)

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
