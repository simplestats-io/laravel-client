<?php

namespace SimpleStatsIo\LaravelClient;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\Looping;
use Illuminate\Queue\Events\WorkerStopping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SimpleStatsIo\LaravelClient\Commands\StatusCommand;
use SimpleStatsIo\LaravelClient\Controllers\BeaconController;
use SimpleStatsIo\LaravelClient\Events\CustomPropertiesTracked;
use SimpleStatsIo\LaravelClient\Listeners\FlushPageViewBuffer;
use SimpleStatsIo\LaravelClient\Listeners\StoreVisitorProperties;
use SimpleStatsIo\LaravelClient\Listeners\UserLoginListener;
use SimpleStatsIo\LaravelClient\Middleware\CheckTracking;
use SimpleStatsIo\LaravelClient\Observers\PaymentObserver;
use SimpleStatsIo\LaravelClient\Observers\UserObserver;
use SimpleStatsIo\LaravelClient\PaymentProviders\PaymentProviders;
use SimpleStatsIo\LaravelClient\Services\ApiConnector;
use SimpleStatsIo\LaravelClient\Services\DeferredCallbacksFallback;
use SimpleStatsIo\LaravelClient\Services\PageViewBuffer;
use SimpleStatsIo\LaravelClient\Services\PageViewSettings;
use SimpleStatsIo\LaravelClient\Storage\CacheTrackingStorage;
use SimpleStatsIo\LaravelClient\Storage\SessionTrackingStorage;
use SimpleStatsIo\LaravelClient\Storage\TrackingStorage;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class SimplestatsClientServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('simplestats-client')
            ->hasConfigFile()
            ->hasRoute('beacon')
            ->hasMigration('add_visitor_hash_to_payments_table')
            ->hasCommand(StatusCommand::class)
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->publishConfigFile()
                    ->askToStarRepoOnGitHub('simplestats-io/laravel-client');
            });
    }

    public function packageRegistered(): void
    {
        // Scoped, so the decision and the collected callbacks belong to one request.
        $this->app->scoped(DeferredCallbacksFallback::class);
    }

    /**
     * @throws BindingResolutionException
     */
    public function boot()
    {
        parent::boot();

        if (! config('simplestats-client.enabled')) {
            return;
        }

        $this->registerServices();
        $this->registerEvents();
        $this->registerObservers();
        $this->registerPaymentProvider();
        $this->registerMiddlewares();
        $this->validateConfiguration();
    }

    protected function validateConfiguration(): void
    {
        if ($this->app->runningUnitTests()) {
            return;
        }

        $storage = config('simplestats-client.tracking_storage', 'session');
        $groups = (array) config('simplestats-client.middleware_groups', ['web']);

        if (! in_array($storage, ['session', 'cache'], true)) {
            Log::warning("[simplestats-client] Unknown tracking_storage '{$storage}', falling back to 'session'. Set it to 'session' or 'cache'.");
        }

        if ($storage === 'session' && in_array('api', $groups, true)) {
            Log::warning("[simplestats-client] middleware_groups includes 'api' but tracking_storage is 'session'. API requests typically have no session, so tracking will silently fail. Set tracking_storage to 'cache' for headless/SPA setups.");
        }

        if (config('simplestats-client.beacon.enabled')) {
            $this->validateBeaconConfiguration();
        }

        if ($storage === 'cache') {
            $store = config('cache.default');
            $driver = config("cache.stores.{$store}.driver");

            if (in_array($driver, ['array', 'null'], true)) {
                Log::warning("[simplestats-client] tracking_storage is 'cache' but the default cache driver is '{$driver}', which does not persist across requests. Tracking will not work. Use 'redis', 'memcached', or another persistent driver.");
            }
        }
    }

    protected function validateBeaconConfiguration(): void
    {
        $path = BeaconController::path();

        if ($path === '') {
            Log::warning('[simplestats-client] beacon.enabled is true but beacon.path is empty, so no beacon route was registered. Set a path like "assets/v".');

            return;
        }

        foreach ((array) config('simplestats-client.except', []) as $except) {
            if (Str::is(trim($except, '/'), $path)) {
                Log::warning("[simplestats-client] The beacon path '{$path}' matches the except pattern '{$except}', so beacon requests are never tracked. Remove the pattern or pick a different beacon path.");

                return;
            }
        }
    }

    protected function registerServices(): void
    {
        $this->app->singleton(ApiConnector::class, function ($app) {
            return new ApiConnector(config('simplestats-client.api_url'), config('simplestats-client.api_token'));
        });

        $this->app->singleton(PageViewSettings::class);

        // A singleton on purpose: the buffer must outlive single jobs inside a worker.
        $this->app->singleton(PageViewBuffer::class);

        $this->app->bind(TrackingStorage::class, function () {
            return match (config('simplestats-client.tracking_storage')) {
                'cache' => new CacheTrackingStorage,
                default => new SessionTrackingStorage,
            };
        });
    }

    protected function registerEvents(): void
    {
        Event::listen(config('simplestats-client.tracking_types.login.event'), [UserLoginListener::class, 'handle']);
        Event::listen(CustomPropertiesTracked::class, StoreVisitorProperties::class);

        $pageViews = $this->app->make(PageViewSettings::class);

        if ($pageViews->enabled() && $pageViews->canBuffer()) {
            Event::listen(Looping::class, [FlushPageViewBuffer::class, 'onLooping']);
            Event::listen(JobProcessing::class, [FlushPageViewBuffer::class, 'onJobProcessing']);
            Event::listen(WorkerStopping::class, [FlushPageViewBuffer::class, 'onWorkerStopping']);
        }
    }

    protected function registerObservers(): void
    {
        $userModel = config('simplestats-client.tracking_types.user.model');
        if ($userModel && class_exists($userModel)) {
            $userModel::observe(UserObserver::class);
        }

        $paymentModel = config('simplestats-client.tracking_types.payment.model');
        if ($paymentModel && class_exists($paymentModel)) {
            $paymentModel::observe(PaymentObserver::class);
        }
    }

    protected function registerPaymentProvider(): void
    {
        $provider = PaymentProviders::make(PaymentProviders::configured());

        if ($provider?->isAvailable()) {
            $provider->register();
        }
    }

    /**
     * @throws BindingResolutionException
     */
    protected function registerMiddlewares(): void
    {
        $kernel = $this->app->make(Kernel::class);

        $groups = array_unique((array) config('simplestats-client.middleware_groups', ['web']));

        foreach ($groups as $group) {
            $kernel->appendMiddlewareToGroup($group, CheckTracking::class);
        }
    }
}
