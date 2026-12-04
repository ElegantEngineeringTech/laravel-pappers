<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\International;

use Elegantly\Pappers\Integrations\International\Enums\CompanyField;
use Elegantly\Pappers\Integrations\International\Requests\CompanyRequest;
use Illuminate\Support\Facades\Cache;
use Saloon\CachePlugin\Contracts\Cacheable;
use Saloon\CachePlugin\Contracts\Driver;
use Saloon\CachePlugin\Drivers\LaravelCacheDriver;
use Saloon\CachePlugin\Traits\HasCaching;
use Saloon\Http\Auth\HeaderAuthenticator;
use Saloon\Http\Connector;
use Saloon\Http\Response;
use Saloon\RateLimitPlugin\Contracts\RateLimitStore;
use Saloon\RateLimitPlugin\Limit;
use Saloon\RateLimitPlugin\Stores\LaravelCacheStore;
use Saloon\RateLimitPlugin\Traits\HasRateLimits;

/**
 * Pappers World API v3
 *
 * @see documentation at https://www.pappers.in/api/documentation/v3
 */
class PappersInternationalConnector extends Connector implements Cacheable
{
    use HasCaching;
    use HasRateLimits;

    public function __construct(
        public string $token,
        public string $version = 'v3'
    ) {
        $this->cachingEnabled = config()->boolean('pappers.cache.enabled', true);
        $this->useRateLimitPlugin(config()->boolean('pappers.rate_limit.enabled', false));
    }

    protected function defaultAuth(): HeaderAuthenticator
    {
        return new HeaderAuthenticator($this->token, 'api-key');
    }

    public function resolveBaseUrl(): string
    {
        return "https://api.pappers.in/{$this->version}/";
    }

    protected function defaultHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }

    public function resolveCacheDriver(): Driver
    {
        return new LaravelCacheDriver(Cache::store(
            config()->string('pappers.cache.driver', 'file')
        ));
    }

    public function cacheExpiryInSeconds(): int
    {
        return config()->integer('pappers.cache.expiry_seconds', 604_800);
    }

    protected function resolveRateLimitStore(): RateLimitStore
    {
        return new LaravelCacheStore(Cache::store(
            config()->string('pappers.rate_limit.driver', 'array')
        ));
    }

    /**
     * @return Limit[]
     */
    protected function resolveLimits(): array
    {
        return [
            Limit::allow(
                config()->integer('pappers.rate_limit.every_minute', 30)
            )->everyMinute(),
        ];
    }

    /**
     * @param  array<array-key, string|CompanyField>  $additional_fields
     */
    public function number(
        string $country_code,
        string $company_number,
        array $additional_fields = []
    ): Response {
        return $this->send(new CompanyRequest(
            country_code: $country_code,
            company_number: $company_number,
            additional_fields: $additional_fields
        ));
    }
}
