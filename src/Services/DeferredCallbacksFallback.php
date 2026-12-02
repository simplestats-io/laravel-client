<?php

namespace SimpleStatsIo\LaravelClient\Services;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel as KernelContract;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks;
use Illuminate\Support\Defer\DeferredCallback;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

use function Illuminate\Support\defer;

/**
 * Laravel only runs defer() callbacks of a web request through the InvokeDeferredCallbacks
 * middleware. Apps that still use an own app/Http/Kernel.php often lack it, and every
 * tracking event would be lost. Console commands and queue jobs need no fallback, Laravel
 * runs their deferred callbacks without any middleware.
 */
class DeferredCallbacksFallback
{
    public const WARNING_CACHE_KEY = 'simplestats-client:defer-middleware-missing-warned';

    protected ?bool $needed = null;

    protected ?DeferredCallbackCollection $callbacks = null;

    protected int $statusCode = 200;

    public function __construct(protected Application $app) {}

    public function defer(callable $callback, ?string $name = null, bool $always = false): void
    {
        if (! $this->needed()) {
            defer($callback, $name, $always);

            return;
        }

        if ($this->callbacks === null) {
            $this->callbacks = new DeferredCallbackCollection;
            $this->invokeAfterResponse();
            $this->warnOncePerDay();
        }

        $this->callbacks[] = new DeferredCallback($callback, $name, $always);
    }

    public function needed(): bool
    {
        return $this->needed ??= ! $this->app->runningInConsole() && $this->kernelLacksMiddleware();
    }

    protected function kernelLacksMiddleware(): bool
    {
        $kernel = $this->app->make(KernelContract::class);

        // @phpstan-ignore instanceof.alwaysTrue (an app may bind its own kernel without hasMiddleware())
        return $kernel instanceof Kernel && ! $kernel->hasMiddleware(InvokeDeferredCallbacks::class);
    }

    /**
     * Same rule as the middleware: callbacks are skipped for 4xx/5xx responses unless
     * they are marked as always. CheckTracking relies on that for error pages.
     */
    protected function invokeAfterResponse(): void
    {
        Event::listen(RequestHandled::class, function (RequestHandled $event): void {
            $this->statusCode = $event->response->getStatusCode();
        });

        $this->app->terminating(function (): void {
            $this->callbacks?->invokeWhen(fn (DeferredCallback $callback) => $this->statusCode < 400 || $callback->always);
        });
    }

    protected function warnOncePerDay(): void
    {
        if (! rescue(fn () => Cache::add(self::WARNING_CACHE_KEY, true, now()->addDay()), false, false)) {
            return;
        }

        Log::warning('[simplestats-client] Your HTTP kernel lacks the InvokeDeferredCallbacks middleware, so Laravel never runs defer() callbacks in web requests. SimpleStats sends its tracking events anyway, but deferred callbacks of your own app are lost. Add \Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks::class at the top of $middleware in app/Http/Kernel.php. See https://simplestats.io/docs/troubleshooting#deferred-function-compatibility');
    }
}
