<?php

namespace SimpleStatsIo\LaravelClient\Services;

use Illuminate\Support\Str;
use SimpleStatsIo\PhpClient\Rules\PagePath as PagePathRule;

/**
 * Accepts raw request input (pagination values, urls with query and fragment) and applies
 * the rule the backend normalizes with, so a page reads identically as entry page and as
 * viewed page.
 */
class PagePath
{
    public const MAX_LENGTH = 255;

    /** Kept for subclasses written against earlier versions. */
    protected const NON_PAGE_EXTENSIONS = PagePathRule::NON_PAGE_EXTENSIONS;

    protected static function hasNonPageExtension(string $path): bool
    {
        return PagePathRule::hasNonPageExtension($path);
    }

    public static function normalize(mixed $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        $path = Str::before(Str::before($path, '#'), '?');

        if (! Str::startsWith($path, '/')) {
            return null;
        }

        $path = PagePathRule::normalize($path);

        if ($path === null) {
            return null;
        }

        // The backend cuts at 252 characters plus "...", so any limit above that
        // yields the same stored page while keeping batches small.
        return Str::substr($path, 0, self::MAX_LENGTH);
    }
}
