<?php

use SimpleStatsIo\LaravelClient\Services\PagePath;

it('normalizes raw page input with the shared rule', function (mixed $path, ?string $expected) {
    expect(PagePath::normalize($path))->toBe($expected);
})->with([
    'root' => ['/', '/'],
    'trailing slash' => ['/pricing/', '/pricing'],
    'query and fragment' => ['/blog/post?page=2#comments', '/blog/post'],
    'fragment only' => ['/docs#install', '/docs'],
    'file extension' => ['/report.pdf', null],
    'file extension before a query' => ['/report.pdf?download=1', null],
    'no leading slash' => ['pricing', null],
    'pagination value' => ['2', null],
    'not a string' => [['/pricing'], null],
    'null' => [null, null],
]);

it('caps very long paths', function () {
    expect(PagePath::normalize('/'.str_repeat('a', 400)))->toHaveLength(PagePath::MAX_LENGTH);
});
