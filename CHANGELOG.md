# Changelog

All notable changes to `simplestats-client` will be documented in this file.

## v6.7.0 - 2026-12-02

### Added

- The Cashier Paddle provider can be extended: a subclass set as `tracking_types.payment.provider` (e.g. to map Paddle prices to your own plan names) is now used for payments and refunds. Before, the base provider handled them.
- A warning in the log, at most once a day, when the `InvokeDeferredCallbacks` middleware is missing. Other deferred callbacks of your app still need it, see [Deferred Function Compatibility](https://simplestats.io/docs/troubleshooting#deferred-function-compatibility).

### Fixed

- Tracking events of web requests are no longer lost in apps whose `app/Http/Kernel.php` lacks the `InvokeDeferredCallbacks` middleware. Laravel never runs `defer()` callbacks there, so no visitor, login, user, payment or custom event was sent. The client now notices the missing middleware and dispatches its jobs itself after the response, with the same rule as Laravel: skipped for 4xx/5xx responses unless marked as always. Console commands and queue jobs are unchanged.

### What's Changed

* Send tracking events without the InvokeDeferredCallbacks middleware by @Sairahcaz in https://github.com/simplestats-io/laravel-client/pull/39

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v6.6.0...v6.7.0

## v6.6.0 - 2026-12-01

### Changed

- The visitor hash, host extraction, page path normalization, the page view rules, the subscription interval lengths and the bot detection now come from `simplestats-io/php-client` 1.1, the same code the SimpleStats backend runs. Tracking behaves as before. Protected methods of `CheckTracking`, `PagePath` and the `SubscriptionInterval` enum stay available for subclasses.

### Fixed

- A broken referer URL such as `http:///x` no longer records "http" as referer.

### Upgrade notes

- New dependency: `simplestats-io/php-client ^1.1`, installed automatically with `composer update`.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v6.5.1...v6.6.0

## v6.5.1 - 2026-11-30

### Changed

- The package description now starts with "Laravel analytics". No code changes, updating is optional.

## v6.5.0 - 2026-11-29

### Upgrade notes

- Self-hosted: update your SimpleStats server to v7.14.0 or newer before updating the client. An older server rejects quarterly payments, and the client drops a rejected payment.

### Added

- Quarterly subscriptions: `SubscriptionInterval::Quarter`. Cashier Stripe, Cashier Paddle, Cashier Mollie, Lemon Squeezy and Polar track a billing cycle of three months as quarterly, so it counts in MRR instead of as a one-time payment.
- `SubscriptionInterval::fromBillingCycle()` maps a billing cycle (unit and count) to an interval for all payment providers.

### What's Changed

* Track quarterly subscriptions by @joelclermont in https://github.com/simplestats-io/laravel-client/pull/38

### New Contributors

* @joelclermont made their first contribution in https://github.com/simplestats-io/laravel-client/pull/38

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v6.4.0...v6.5.0

## v6.4.0 - 2026-11-27

### Added

- **Single page apps on another domain:** the beacon script now works for a SPA (Next.js, Nuxt, React, Vue) that talks to your Laravel API. With the beacon enabled, an API call from the browser (fetch or XHR) only starts a visit when it forwards the page itself, so the script's ping always sets the entry page and the campaign parameters, whichever request arrives first. Mobile apps and browsers without fetch metadata keep starting visits as before.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v6.3.0...v6.4.0

## v6.3.0 - 2026-11-26

### Added

- **Track a marketing site outside Laravel.** With the beacon enabled, the package now also serves a script at the beacon path plus `.js` (default `/assets/v.js`). Add `<script src="https://my-app.com/assets/v.js" defer></script>` to a site on Next.js, Nuxt, Astro, Webflow, Framer or WordPress, and its visitors are counted with their real source, campaign and entry page. Client-side navigations of single page apps are reported too. Later registrations and payments in the app are attributed to that visit.
- **`own_domains` config.** List further domains of the same project (e.g. `www.my-app.com`). They are never recorded as referers, and beacon requests from their pages are counted. Beacon requests from any other site are still ignored.

### Fixed

- Referer hosts are compared case-insensitively, so `WWW.Example.com` is recognised as your own domain.
- A `www.` inside a host (e.g. `my-www.app.com`) is no longer stripped, so such a host can no longer pass for your own domain.
- Beacon requests from another site without a referer are no longer counted, since their origin cannot be verified.
- The `except` list now also applies to the page a beacon or headless request stands for (forwarded by the script, or taken from the referer of the no-JS pixel), not only to the request path.
- In `session` mode, cookieless beacon requests from another site are now also dropped in browsers without fetch metadata (Safari before 16.4), instead of counting every page view as a new visitor.

### Upgrade notes

Nothing to do. Existing installs keep working unchanged. To use the new features, add the `own_domains` key to your published config (see the README). If the marketing site and the app run on different registrable domains, set `tracking_storage` to `cache`, see https://simplestats.io/docs/static-caching

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v6.2.1...v6.3.0

## v6.2.1 - 2026-11-25

### Fixed

- The client installs on fresh Laravel 13 apps that ship with Guzzle 8. `composer require simplestats-io/laravel-client` no longer needs `-W` to downgrade Guzzle. The client now uses whatever Guzzle version your Laravel version allows (Guzzle 7 or 8).

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v6.2.0...v6.2.1

## v6.2.0 - 2026-11-23

### Added

- **Payment providers:** track payments without a payment model or contract. Set `tracking_types.payment.provider` to one of the built in providers and payments, refunds and subscriptions are tracked automatically:
  
  - `CashierStripe` (laravel/cashier)
  - `CashierPaddle` (laravel/cashier-paddle)
  - `LemonSqueezy` (lemonsqueezy/laravel)
  - `CashierMollie` (mollie/laravel-cashier-mollie)
  - `Polar` (danestves/laravel-polar)
  
  Any class implementing `SimpleStatsIo\LaravelClient\PaymentProviders\PaymentProvider` can be set as provider, so you can write your own. Your own payment model with the `TrackablePayment` contract keeps working as before. `php artisan simplestats:status` now checks the payment setup. Docs: https://simplestats.io/docs/payment-providers.html
  

### Changed

- Payments with a gross amount of 0 are sent again, so a full refund removes the payment in SimpleStats. Payments that were never tracked with a charge stay ignored. `PaymentTracked` fires for these payments too.

### Upgrade notes

- Self-hosted: update the SimpleStats app to v7.5.2 or later before updating the client. Older versions keep a fully refunded payment instead of removing it. The SaaS is already up to date.
- Never set `provider` and `model` at the same time, or payments are tracked twice.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v6.1.1...v6.2.0

## v6.1.1 - 2026-11-22

### Fixed

- Payments with a gross amount of 0 are no longer tracked. Payment providers create completed transactions without any charge, e.g. Paddle when a customer changes the payment method or Stripe at the start of a trial. They are no revenue and no longer show up as payments or trigger payment alerts.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v6.1.0...v6.1.1

## v6.1.0 - 2026-11-21

### Added

- Visitors whose referer the SimpleStats API identified as referrer spam are now skipped locally for a day. This saves a queue job and an API call per spam visit. No configuration needed, the hint is kept in the `file` cache store.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v6.0.1...v6.1.0

## v6.0.1 - 2026-11-16

### Fixed

- Page views and entry pages whose path merely ends in letters like a file extension (e.g. `/blog/accept-json`, `/blog/holding-you-back`) are tracked again. Only a real dotted extension of the last path segment (e.g. `/report.pdf`) marks a file now.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v6.0.0...v6.0.1

## v6.0.0 - 2026-11-16

### Added

- **Page Views.** The client now counts the pages your visitors open. With a long-running queue worker it sends them once a minute in a single request. Page views do not count against your monthly event quota. Check your setup with `php artisan simplestats:status`. See [Page Views](https://simplestats.io/docs/how-to-track-page-views.html).
- New `simplestats:status` command. It shows tracking, queue and page view state, and exits with a non-zero code when something is broken.

### Fixed

- With the `session` tracking storage, registrations, custom events and payments keep their visitor after midnight or an IP change.

### Upgrade notes

Page views are **on by default**, also with a config file published before v6. Set `SIMPLESTATS_PAGE_VIEWS=false` to turn them off.

- Page views are sent through your queue as one small job per view. On the `sync`, `deferred` and `background` queues they stay off.
- Pages behind a login (`auth` middleware, Filament panels) are not counted.
- Horizon users may want to add `SimpleStatsIo\LaravelClient\Jobs\SendPageViews` to `horizon.silenced`.
- Tests with a real queue connection now also see `SendPageViews` jobs. Assertions like `Queue::assertNothingPushed()` may need `SIMPLESTATS_PAGE_VIEWS=false` in your `phpunit.xml`.
- If you override `CheckTracking::handle()` without calling the parent, no page views are counted. Override `doViewTracking()` instead.

All details are in [Upgrading to v6](https://github.com/simplestats-io/laravel-client#upgrading-to-v6).

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v5.2.3...v6.0.0

## v5.2.3 - 2026-11-15

### Changed

- Error responses are never counted as a visit. This replaces the approach of v5.2.2, which reported browser navigations that ended in an error page: a request answered with a 4xx/5xx status no longer creates a visitor or an entry page. The visitor is tracked on their first successful request instead, with that page as the entry page.
- `SimplestatsClient::trackVisitor()` no longer accepts the `$sendOnErrorResponse` argument introduced in v5.2.2.
- The `TrackingStorage` contract has a new `forget()` method. This only matters if you bound your own implementation.

### Fixed

- A visitor whose first request ended in an error response is no longer skipped for the rest of the day.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v5.2.2...v5.2.3

## v5.2.2 - 2026-11-15

### Fixed

- A visitor whose first request ended in an error response (e.g. a 404 page) was never reported: Laravel drops deferred callbacks for 4xx/5xx responses, while the visitor was already marked as tracked for the day. Browser navigations (`Sec-Fetch-Mode: navigate`) are now reported regardless of the response status. Error responses to other requests are still skipped, as those are mostly scanner probes.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v5.2.1...v5.2.2

## v5.2.1 - 2026-11-15

### Fixed

- The `page` query parameter is Laravel's pagination parameter too. A first visit to a paginated url (e.g. `/blog?page=2`) was recorded with the entry page `2`, and an array value (e.g. `?page[number]=2`) made the tracking middleware fail with a `TypeError`. The query value now only counts as a forwarded entry page when it is a path (starts with `/`), everything else falls back to the request path. The `X-Page` header is unchanged.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v5.2.0...v5.2.1

## v5.2.0 - 2026-10-27

### Added

- New `php artisan simplestats-client:install` command: publishes the config file and asks whether you would like to star the repo on GitHub. The docs now use it instead of `vendor:publish` (which keeps working).

### Changed

- Requires `spatie/laravel-package-tools` ^1.16 (the install command needs it, Laravel 11+ already resolves to 1.16 or newer).

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v5.1.1...v5.2.0

## v5.1.1 - 2026-10-26

### Changed

- The package is now licensed under the MIT license (previously GPL-3.0 in the LICENSE file, while `composer.json` already declared MIT). Thanks to all contributors who agreed to the relicensing.

### What's Changed

* Relicense under MIT by @Sairahcaz in https://github.com/simplestats-io/laravel-client/pull/37

### New Contributors

* @Sairahcaz made their first contribution in https://github.com/simplestats-io/laravel-client/pull/37

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v5.1.0...v5.1.1

## v5.1.0 - 2026-07-31

### What's changed

* Added an optional **tracking beacon** for sites served from a static cache that bypasses PHP (Statamic "full measure" static caching, nginx/Varnish page caching, Cloudflare "Cache Everything"). In those setups the tracking middleware never runs and visits are lost entirely. Enabling the beacon registers a tiny GET endpoint that returns a 1x1 pixel, which cached pages request once per page view.
* The beacon works **without JavaScript**. Browsers send the embedding page as the `Referer` of the pixel request, and for same-origin requests that header carries the full url including its query string, so the entry page and all `utm_*` parameters are derived server-side. Only the external referrer needs JavaScript, because `document.referrer` is the one value the browser does not disclose otherwise.
* Beacon requests go through the same bot filtering, visitor hashing and deduplication as any other request. A cache miss served by the app and the beacon of the same page count as one visit.
* Requests whose referer points at a foreign domain are dropped instead of counted, so a scraped or mirrored copy of your html cannot inflate your visitor numbers.
* Tracking codes are now restricted to scalar values, which prevents malformed input (e.g. `?utm_source[]=x`) from producing a payload the API rejects.

### Configuration

The new block is off by default. Republish or add it manually to `config/simplestats-client.php`:

```php
'beacon' => [
    'enabled' => env('SIMPLESTATS_BEACON_ENABLED', false),
    'path' => env('SIMPLESTATS_BEACON_PATH', 'assets/v'),
],


















```
Existing installs whose published config predates this release are unaffected: without the key, no route is registered and nothing changes.

The route is registered in the first group listed in `middleware_groups`, so it always carries the tracking middleware. Pick a path that looks like a regular asset: paths containing `track`, `stats`, `analytics`, `beacon`, `collect` or `pixel` are blocked by common ad blocker lists, and a path with a file extension may be cached by your CDN before it ever reaches your app.

### Usage

Add this to your layout, for example `resources/views/layout.antlers.html` in Statamic:

```html
<script>
    (function () {
        var params = new URLSearchParams(window.location.search);
        params.set('page', window.location.pathname);
        params.set('document_referer', document.referrer);
        fetch('/assets/v?' + params.toString(), { keepalive: true });
    })();
</script>
<noscript>
    <img src="/assets/v" alt="" width="1" height="1" style="position:absolute">
</noscript>


















```
Note that `navigator.sendBeacon` does not work here: it sends a POST, and only GET requests are tracked.

If your pages are cached but PHP still runs (Statamic's "half measure" strategy, for instance), you do not need any of this. Tracking keeps working unchanged and stays fully server-side, which is the better trade-off wherever it is an option.

See the [static caching docs](https://simplestats.io/docs/static-caching.html) for the full walkthrough, including the caveats around strict `Referrer-Policy` headers, CDN exclusions and catch-all routes.

### Note for anyone extending the middleware

`CheckTracking::getPage()` and `CheckTracking::doTracking()` gained an optional parameter. If you subclass the middleware and override either method, add the parameter to your signature, otherwise PHP fails with an incompatible declaration.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v5.0.3...v5.1.0

## v5.0.3 - 2026-07-20

### What's changed

* fixed bot detection cache

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v5.0.2...v5.0.3

## v5.0.2 - 2026-07-16

### What's Changed

* Fix tracking storage get() returning array instead of Collection by @dandoingdev in https://github.com/simplestats-io/laravel-client/pull/35
* Tracking data is now stored as a plain array in session/cache instead of a serialized Collection object, making it independent of the configured serializer. Existing entries keep working.

### New Contributors

* @dandoingdev made their first contribution in https://github.com/simplestats-io/laravel-client/pull/35

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v5.0.1...v5.0.2

## v5.0.1 - 2026-07-14

### What's changed

* Improved bot detection:
  * Headless browsers (e.g. Headless Chrome) are treated as bots again. They were filtered before v3.5.4 and slipped through after the switch to matomo/device-detector, which classifies them as regular browsers.
  * Requests claiming a modern Chromium browser (Chrome/Edge/Opera 80+) that lack the `Sec-Fetch-Mode` header are treated as bots. Every real Chromium browser sends `Sec-Fetch-*` headers, so this catches scripted clients with faked browser User-Agents.
  * Browser prefetch/prerender requests (`Sec-Purpose`, `Purpose`, `X-Moz` headers) are no longer tracked as visits, since the visitor may never actually see the page.
  

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v5.0.0...v5.0.1

## v5.0.0 - 2026-07-02

### What's changed

* Added **subscription tracking**: `TrackablePayment` now reports whether a payment is part of a subscription, which plan it belongs to and how often it renews. This is the foundation for upcoming recurring revenue metrics (MRR/ARR) and plan-level segmentation.
* Added the `SimpleStatsIo\LaravelClient\Data\TrackingSubscription` value object (a `plan` string and a `SubscriptionInterval`).
* Added the `SimpleStatsIo\LaravelClient\Enums\SubscriptionInterval` enum with `Month` and `Year` cases.
* The `stats-payment` track payload now carries `subscription_interval` (`month`, `year`, or `null`) and `subscription_plan` (free-form string or `null`) fields.

#### Breaking

* `TrackablePayment` gained a required method: `getTrackingSubscription(): ?TrackingSubscription`. Every model implementing `TrackablePayment` (or `TrackablePaymentWithCondition`) must implement it.

#### Upgrade

Add the new method to each of your payment models. For one-time payments just return `null`:

```php
use SimpleStatsIo\LaravelClient\Data\TrackingSubscription;

public function getTrackingSubscription(): ?TrackingSubscription
{
    return null; // one-time payment
}






















```
For subscription payments, return a `TrackingSubscription` with the plan and interval so we can attribute and segment recurring revenue:

```php
use SimpleStatsIo\LaravelClient\Data\TrackingSubscription;
use SimpleStatsIo\LaravelClient\Enums\SubscriptionInterval;

public function getTrackingSubscription(): ?TrackingSubscription
{
    return match ($this->billing_cycle) {
        'monthly' => new TrackingSubscription($this->plan_name, SubscriptionInterval::Month),
        'yearly' => new TrackingSubscription($this->plan_name, SubscriptionInterval::Year),
        default => null,
    };
}






















```
The plan is optional, pass `null` if you don't want to track it.

See the [payment tracking docs](https://simplestats.io/docs/how-to-track-a-new-payment.html#subscriptions) for the full walkthrough.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v4.1.1...v5.0.0

## v4.1.1 - 2026-07-01

### What's Changed

* retry 429 too many requests
* Bump actions/checkout from 6 to 7 by @dependabot[bot] in https://github.com/simplestats-io/laravel-client/pull/34

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v4.1.0...v4.1.1

## v4.1.0 - 2026-06-07

### What's changed

* Added **custom properties**: attach your own `name => value` attributes to users and visitors (e.g. `subscription`, `company`, an A/B test variant) and group your analytics by them in the dashboard.
* Added `custom_properties_resolvers` config option with a `user` and a `visitor` slot. Register a class implementing `ResolvesUserCustomProperties` or `ResolvesVisitorCustomProperties` to have properties resolved and sent automatically whenever a user or visitor is tracked.
* Added `SimplestatsClient::trackCustomProperties()` to set properties manually on demand for a user or visitor.
* Visitor properties are inherited by the registration of the same visit, so registrations, conversion rate and revenue can be grouped by properties assigned before sign-up (e.g. an A/B test variant).
* The `stats-visitor` and `stats-user` track payloads now carry an optional `properties` object.
* Added tracking events fired alongside each track: `VisitorTracked`, `UserTracked`, `LoginTracked`, `PaymentTracked`, `CustomEventTracked`, `CustomPropertiesTracked`.
* `trackCustomEvent()` now skips events for visitors that were never tracked (bot, blocked IP, excluded route), since they could never be attributed.

### Upgrade

Upgrading from v4.0 is a no-op. Custom properties are opt-in: nothing changes until you configure a resolver or call `trackCustomProperties()`.

To get started, set in `config/simplestats-client.php`:

```php
'custom_properties_resolvers' => [
    'user' => App\Analytics\UserCustomPropertiesResolver::class,
    'visitor' => App\Analytics\VisitorCustomPropertiesResolver::class,
],
























```
See the [custom properties docs](https://simplestats.io/docs/how-to-track-custom-properties.html) for the full walkthrough.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v4.0.2...v4.1.0

## v4.0.2 - 2026-06-03

### What's changed

* fixed sso login issue

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v4.0.1...v4.0.2

## v4.0.1 - 2026-06-02

### What's changed

* fix own domain referer bug

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v4.0.0...v4.0.1

## v4.0.0 - 2026-05-20

### What's changed

* Added `tracking_storage` config option to support stateless / headless setups (SPAs on a separate domain, mobile apps, JWT or Sanctum token APIs). Choose between `session` (default, classic behavior) and `cache` (visitor identified by a daily IP + User-Agent hash, no session cookie required).
* Added `middleware_groups` config option to control which Laravel middleware groups the `CheckTracking` middleware is appended to (`web`, `api`, or both).
* Removed `api*` from the default `except` array so API routes can be tracked when explicitly opted in via `middleware_groups`.
* Added `SimplestatsClient::getVisitorHash()` and `setVisitorHash()` for custom visitor lookups.
* Dropped support for Laravel 8, 9, 10 and PHP < 8.2. Use the `v3.x` line for those versions.

#### Migration Guide

If you are on Laravel 11+ / PHP 8.2+ and run a classic Blade, Inertia or Livewire app, upgrading to v4 is a no-op. The defaults match the previous behavior.

For headless / SPA / stateless setups, set in `config/simplestats-client.php`:

```php
'middleware_groups' => ['api'],
'tracking_storage' => 'cache',



























```
See the [Headless, SPA & Stateless Backends docs](https://simplestats.io/docs/headless-stateless-spa.html) for the full walkthrough.

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.5.5...v4.0.0

## v3.5.5 - 2026-05-15

### What's changed

* improved bot detection

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.5.4...v3.5.5

## v3.5.4 - 2026-05-15

### What's Changed

* new bot detection
* Bump dependabot/fetch-metadata from 3.0.0 to 3.1.0 by @dependabot[bot] in https://github.com/simplestats-io/laravel-client/pull/32

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.5.3...v3.5.4

## v3.5.3 - 2026-04-16

### What's changed

* replaced hisorange/browser-detect with jaybizzle/crawler-detect to fix Laravel 13's serializable_classes => false default
  **Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.5.2...v3.5.3

## v3.5.2 - 2026-04-13

### What's Changed

* payload naming fix
* Bump dependabot/fetch-metadata from 2.5.0 to 3.0.0 by @dependabot[bot] in https://github.com/simplestats-io/laravel-client/pull/31

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.5.1...v3.5.2

## v3.5.1 - 2026-03-19

### What's changed

* only track logins from trackable persons

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.5.0...v3.5.1

## v3.5.0 - 2026-03-18

### What's Changed

* Bump ramsey/composer-install from 3 to 4 by @dependabot[bot] in https://github.com/simplestats-io/laravel-client/pull/25
* Laravel 13 support by @jhhazelaar in https://github.com/simplestats-io/laravel-client/pull/27
* Fix coverage driver error by removing --ci flag from Pest by @jhhazelaar in https://github.com/simplestats-io/laravel-client/pull/28

### New Contributors

* @jhhazelaar made their first contribution in https://github.com/simplestats-io/laravel-client/pull/27

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.4.2...v3.5.0

## v3.4.2 - 2026-03-16

### What's Changed

* fixed ip issues
* Bump actions/checkout from 4 to 5 by @dependabot[bot] in https://github.com/simplestats-io/laravel-client/pull/19
* Bump stefanzweifel/git-auto-commit-action from 6 to 7 by @dependabot[bot] in https://github.com/simplestats-io/laravel-client/pull/20

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.4.1...v3.4.2

## v3.4.1 - 2026-03-15

### What's changed

* php 7.4 fixes

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.3.0...v3.4.1

## v3.4.0 - 2026-03-15

### What's changed

* improved API error handling

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.3.0...v3.4.0

## v3.3.1 - 2026-03-15

### What's changed

* improved API error handling

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.3.0...v3.3.1

## v3.3.0 - 2026-03-08

### What's Changed

* Custom Events Support

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.2.1...v3.3.0

## v3.2.1 - 2026-02-18

### What's Changed

* Bump dependabot/fetch-metadata from 2.4.0 to 2.5.0 by @dependabot[bot] in https://github.com/simplestats-io/laravel-client/pull/24
* dynamically resolve proxy ips

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.2.0...v3.2.1

## v3.2.0 - 2025-12-02

### What's Changed

* Support blocked ips
* Bump aglipanci/laravel-pint-action from 2.5 to 2.6 by @dependabot[bot] in https://github.com/simplestats-io/laravel-client/pull/18
* Bump actions/checkout from 4 to 6 by @dependabot[bot] in https://github.com/simplestats-io/laravel-client/pull/22

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.1.1...v3.2.0

## v3.1.1 - 2025-07-19

### What's Changed

* fix typos in config comments
* fix phpstan
* Bump dependabot/fetch-metadata from 2.3.0 to 2.4.0 by @dependabot[bot] in https://github.com/simplestats-io/laravel-client/pull/16
* Bump stefanzweifel/git-auto-commit-action from 5 to 6 by @dependabot[bot] in https://github.com/simplestats-io/laravel-client/pull/17

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.1.0...v3.1.1

## v3.1.0 - 2025-02-23

### What's Changed

* Bump dependabot/fetch-metadata from 2.2.0 to 2.3.0 by @dependabot in https://github.com/simplestats-io/laravel-client/pull/13
* Bump aglipanci/laravel-pint-action from 2.4 to 2.5 by @dependabot in https://github.com/simplestats-io/laravel-client/pull/14
* Laravel 12 Support

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v3.0.0...v3.1.0

## v3.0.0 - 2024-11-25

### What's changed

* Payments can now also be associated with visitors. Check the docs [here](https://simplestats.io/docs/how-to-track-a-new-payment.html#payment-tracking-for-visitors).

### Migration Guide

If you upgrade to version 3, the only thing you have to do is to rename to `TrackableUser` contract to `TrackablePerson`.
Check the docs [here](https://simplestats.io/docs/how-to-track-a-new-user.html#user-tracking).

## v2.0.14 - 2024-10-31

### What's changed

* added client package version header

## v2.0.13 - 2024-10-30

### What's changed

* `safeDefer` with fallback cause of swoole
* browser detect caching fix (use laravel facade)

## v2.0.12 - 2024-10-30

### What's changed

* when supported: use Laravels `defer` helper to handle tracking api calls to keep the client app fast and make the need of a queue optional

## v2.0.11 - 2024-10-25

### What's changed

* stats user time fallback for tracked logins and payments where no user exists (happens with existing apps, where client hasn't imported user data)

## v2.0.10 - 2024-10-24

### What's changed

* do not track bot user agents test

## v2.0.9 - 2024-10-23

### What's changed

* client side bot detection

## v2.0.7 - 2024-09-14

### What's changed

* added timezone to time parameter

## v2.0.6 - 2024-08-31

### What's changed

* referer without www
* avoid own app url as referer

## v2.0.5 - 2024-08-26

### What's changed

* UTC timestamps
* Added expect option to exclude certain URIs

## v2.0.4 - 2024-08-01

### What's changed

* Apply tracking session only for get requests

## v2.0.3 - 2024-07-30

### What's changed

* Handle referer without https by @tomas-doudera

## v2.0.2 - 2024-07-25

### What's changed

* fixed TrackablePersonWithCondition bug

## v2.0.1 - 2024-07-15

### What's changed

* fixed tracking session return type bug

## v2.0.0 - 2024-07-15

### What's changed

* Visitors tracking
* Referrer tracking
* Entry pages tracking
* Locations tracking (Countries, Regions and Cities)
* Device tracking (Browser, OS and Size)

## v1.0.3 - 2024-04-20

### What's changed

* changed **getTrackingConditionFields** to **watchTrackingFields**

## v1.0.2 - 2024-04-18

### What's Changed

* Bump aglipanci/laravel-pint-action from 2.3.1 to 2.4 by @dependabot in https://github.com/simplestats-io/laravel-client/pull/8

**Full Changelog**: https://github.com/simplestats-io/laravel-client/compare/v1.0.1...v1.0.2

## v1.0.1 - 2024-04-02

### What's changed

* fixed carbon dependency

## v1.0.0 - 2024-04-02

### Initial Release

* SimpleStats client package
