<?php

namespace Stepanenko3\LogsTool;

use Closure;
use Illuminate\Http\Request;
use Laravel\Nova\Menu\MenuSection;
use Laravel\Nova\Nova;
use Laravel\Nova\Tool;

class LogsTool extends Tool
{
    protected static $downloadCallback;

    protected static $deleteCallback;

    /** Which log files the current user may see (#37); null shows all of them. */
    protected ?Closure $seeFileCallback = null;

    public static function authorizedToDownload(
        Request $request,
    ) {
        return static::$downloadCallback ? call_user_func(static::$downloadCallback, $request) : true;
    }

    public static function authorizedToDelete(
        Request $request,
    ) {
        return static::$deleteCallback ? call_user_func(static::$deleteCallback, $request) : true;
    }

    /**
     * Whether the user of this request may see the log file. The callback is set on the tool registered in
     * NovaServiceProvider::tools(), so it is read from there.
     *
     * @param \Stepanenko3\LaravelLogViewer\Helpers\LogFile $file
     */
    public static function authorizedToSeeFile(
        Request $request,
        $file,
    ): bool {
        $callback = static::registered()?->seeFileCallback;

        return $callback ? (bool) $callback($request, $file) : true;
    }

    public static function registered(): ?self
    {
        return collect(Nova::registeredTools())->first(fn ($tool) => $tool instanceof self);
    }

    public function boot(): void
    {
        Nova::script('nova-logs', __DIR__ . '/../dist/js/tool.js');
        Nova::style('nova-logs', __DIR__ . '/../dist/css/tool.css');
    }

    public function menu(Request $request)
    {
        return MenuSection::make(__('Logs'))
            ->path('/logs')
            ->icon('document-text');
    }

    public function canDownload(
        Closure $closure,
    ): self {
        self::$downloadCallback = $closure;

        return $this;
    }

    public function canDelete(
        Closure $closure,
    ): self {
        self::$deleteCallback = $closure;

        return $this;
    }

    /**
     * Only list, show, download, delete and clear the files this returns true for, e.g.
     * ->canSeeFile(fn (Request $request, $file) => $request->user()->isAdmin() || $file->name === 'tenant.log').
     */
    public function canSeeFile(
        ?Closure $closure,
    ): self {
        $this->seeFileCallback = $closure;

        return $this;
    }
}
