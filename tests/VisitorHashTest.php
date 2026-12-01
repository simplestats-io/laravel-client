<?php

use SimpleStatsIo\LaravelClient\Facades\SimplestatsClient;

// The fixed value of the php-client rule test: the backend regenerates the hash when it is missing.
it('creates the same visitor hash as the backend', function () {
    config(['app.key' => 'base64:fixed-test-key']);

    expect(SimplestatsClient::createVisitorHash('2026-12-01 10:00:00', '203.0.113.50', 'Mozilla/5.0 (Macintosh)'))
        ->toBe('a1f61d33f4153f43f79c0a0fdd6a5690');
});
