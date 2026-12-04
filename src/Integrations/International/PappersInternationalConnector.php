<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\International;

use DateTimeInterface;
use Elegantly\Pappers\Integrations\Cache\PappersCacheDriver;
use Elegantly\Pappers\Integrations\International\Enums\CompanyField;
use Elegantly\Pappers\Integrations\International\Requests\CompanyRequest;
use Elegantly\Pappers\Integrations\International\Requests\SearchCompaniesRequest;
use Illuminate\Support\Facades\Cache;
use Saloon\CachePlugin\Contracts\Cacheable;
use Saloon\CachePlugin\Contracts\Driver;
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
        return new PappersCacheDriver(Cache::store(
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
     * Retrieve a company from one of the supported countries
     *
     * @param  array<array-key, string|CompanyField>  $additional_fields
     * @param  string|array<array-key, string>  $activity_classification  `all` or local classifications, such as `naf_2025`
     * @param  string|array<array-key, string>  $nace_activity_classification  `all` or NACE classifications, such as `nace_rev_2_1`
     */
    public function company(
        string $country_code,
        string $company_number,
        array $additional_fields = [],
        ?string $lang = null,
        string|array $activity_classification = [],
        string|array $nace_activity_classification = [],
    ): Response {
        return $this->send(new CompanyRequest(
            country_code: $country_code,
            company_number: $company_number,
            additional_fields: $additional_fields,
            lang: $lang,
            activity_classification: $activity_classification,
            nace_activity_classification: $nace_activity_classification,
        ));
    }

    /**
     * Search companies in one or several countries.
     *
     * @param  string|array<array-key, string>  $country_codes
     * @param  string|array<array-key, string>  $activity_code
     * @param  string|array<array-key, string>  $postal_code
     * @param  ?string  $status  `active` or `inactive`
     * @param  ?string  $cursor  The `next_cursor` of the previous response
     * @param  string|array<array-key, string>  $activity_classification
     * @param  string|array<array-key, string>  $nace_activity_classification
     */
    public function search(
        string|array $country_codes,
        ?string $q = null,
        ?string $lang = null,
        ?int $page = null,
        ?int $per_page = null,
        ?string $cursor = null,
        ?int $per_cursor = null,
        ?string $status = null,
        string|array $activity_code = [],
        string|array $postal_code = [],
        ?string $city = null,
        string|DateTimeInterface|null $creation_date_min = null,
        string|DateTimeInterface|null $creation_date_max = null,
        string|array $activity_classification = [],
        string|array $nace_activity_classification = [],
    ): Response {
        return $this->send(new SearchCompaniesRequest(
            country_codes: $country_codes,
            q: $q,
            lang: $lang,
            page: $page,
            per_page: $per_page,
            cursor: $cursor,
            per_cursor: $per_cursor,
            status: $status,
            activity_code: $activity_code,
            postal_code: $postal_code,
            city: $city,
            creation_date_min: $creation_date_min,
            creation_date_max: $creation_date_max,
            activity_classification: $activity_classification,
            nace_activity_classification: $nace_activity_classification,
        ));
    }
}
