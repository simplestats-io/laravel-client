<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use SimpleStatsIo\LaravelClient\Jobs\SendApiRequest;

beforeEach(function () {
    Queue::fake();
    Log::spy();

    (fn () => $this->isRunningInConsole = false)->call(app());

    Route::get('/defer-ok', function () {
        safeDefer(fn () => SendApiRequest::dispatch('stats-visitor', []));

        return 'ok';
    });

    Route::get('/defer-error', function () {
        safeDefer(fn () => SendApiRequest::dispatch('stats-visitor', []));
        safeDefer(fn () => SendApiRequest::dispatch('stats-custom-event', []), always: true);

        return response('error', 500);
    });
});

function withoutDeferMiddleware(): void
{
    $kernel = app(Kernel::class);

    $kernel->setGlobalMiddleware(array_values(array_diff($kernel->getGlobalMiddleware(), [InvokeDeferredCallbacks::class])));
}

it('dispatches deferred jobs after the response when the kernel lacks the middleware', function () {
    withoutDeferMiddleware();

    $this->get('/defer-ok')->assertOk();

    Queue::assertPushed(SendApiRequest::class, 1);
});

it('skips deferred jobs on error responses unless they are marked as always', function () {
    withoutDeferMiddleware();

    $this->get('/defer-error')->assertStatus(500);

    Queue::assertPushed(SendApiRequest::class, 1);
    Queue::assertPushed(SendApiRequest::class, fn (SendApiRequest $job) => (fn () => $this->route)->call($job) === 'stats-custom-event');
});

it('logs a warning only once when the middleware is missing', function () {
    withoutDeferMiddleware();

    $this->get('/defer-ok');
    app()->forgetScopedInstances();
    $this->get('/defer-ok');

    Queue::assertPushed(SendApiRequest::class, 2);
    Log::shouldHaveReceived('warning')
        ->with(Mockery::on(fn (string $message) => str_contains($message, 'InvokeDeferredCallbacks')))
        ->once();
});

it('leaves deferred jobs to Laravel when the kernel has the middleware', function () {
    app(Kernel::class)->prependMiddleware(InvokeDeferredCallbacks::class);

    $this->get('/defer-ok')->assertOk();

    Queue::assertPushed(SendApiRequest::class, 1);
    Log::shouldNotHaveReceived('warning');
});

it('leaves deferred jobs to Laravel in the console', function () {
    (fn () => $this->isRunningInConsole = true)->call(app());
    withoutDeferMiddleware();

    safeDefer(fn () => SendApiRequest::dispatch('stats-visitor', []));

    Queue::assertNothingPushed();

    flushDeferred();

    Queue::assertPushed(SendApiRequest::class, 1);
});
