<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\Cache;

use Saloon\CachePlugin\Data\CachedResponse;
use Saloon\CachePlugin\Drivers\LaravelCacheDriver;

/**
 * Pappers returns 206 when the enrichment from an external source (such as the beneficial owners register) failed:
 * the response is incomplete, so it is not cached. Saloon only skips failed (4xx and 5xx) responses.
 */
class PappersCacheDriver extends LaravelCacheDriver
{
    public function set(string $key, CachedResponse $cachedResponse): void
    {
        if ($cachedResponse->recordedResponse->statusCode === 206) {
            return;
        }

        parent::set($key, $cachedResponse);
    }
}
