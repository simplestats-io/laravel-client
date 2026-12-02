<?php

namespace SimpleStatsIo\LaravelClient\PaymentProviders\CashierPaddle;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Laravel\Paddle\Cashier;
use SimpleStatsIo\LaravelClient\PaymentProviders\CashierPaddle;

class SyncPaddleAdjustment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 10;

    public array $backoff = [10, 60, 600, 3600];

    /**
     * The configured provider, which may be an app's subclass. Not promoted: jobs queued before
     * this property existed are unserialized without it and need the default.
     */
    public string $provider = CashierPaddle::class;

    /**
     * @param  class-string<CashierPaddle>  $provider
     */
    public function __construct(public string $paddleTransactionId, string $provider = CashierPaddle::class)
    {
        $this->provider = $provider;
        $this->queue = config('simplestats-client.queue');
    }

    public function handle(): void
    {
        $transaction = Cashier::$transactionModel::where('paddle_id', $this->paddleTransactionId)->first();

        // the adjustment webhook can be processed before the transaction webhook stored it
        if (! $transaction) {
            $this->release(600);

            return;
        }

        // a provider class renamed or removed while the job waited must not lose the refund
        $provider = is_a($this->provider, CashierPaddle::class, true) ? $this->provider : CashierPaddle::class;

        app($provider)->track($transaction, $transaction->asPaddleTransaction());
    }
}
