<?php

use SimpleStatsIo\LaravelClient\Enums\SubscriptionInterval;

it('maps a billing cycle to its interval', function (?string $unit, int $count, ?SubscriptionInterval $expected) {
    expect(SubscriptionInterval::fromBillingCycle($unit, $count))->toBe($expected);
})->with([
    'three months, plural' => ['months', 3, SubscriptionInterval::Quarter],
    'one year' => ['Year', 1, SubscriptionInterval::Year],
    'six months' => ['month', 6, null],
]);

it('keeps the period lengths', function () {
    expect(SubscriptionInterval::Month->months())->toBe(1)
        ->and(SubscriptionInterval::Quarter->months())->toBe(3)
        ->and(SubscriptionInterval::Year->months())->toBe(12);
});
