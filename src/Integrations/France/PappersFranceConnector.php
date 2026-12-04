<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\France;

use Elegantly\Pappers\Integrations\France\Enums\ChampSupplementaire;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseEtablissementsRequest;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseRequest;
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
 * Pappers API v3 (FR)
 *
 * @see documentation at https://www.pappers.fr/api/documentation/v3
 */
class PappersFranceConnector extends Connector implements Cacheable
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
        return "https://api.pappers.fr/{$this->version}/";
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
     * Company profile of a French company.
     *
     * @param  array<array-key, string|ChampSupplementaire>  $champs_supplementaires
     */
    public function siren(string $siren, array $champs_supplementaires = []): Response
    {
        return $this->send(new EntrepriseRequest(
            numero_entreprise: $this->withoutSpaces($siren),
            champs_supplementaires: $champs_supplementaires,
        ));
    }

    /**
     * Establishment of a French company, from its SIRET.
     * The establishment is the only item of `resultats`.
     */
    public function siret(string $siret): Response
    {
        $siret = $this->withoutSpaces($siret);

        return $this->send(new EntrepriseEtablissementsRequest(
            numero_entreprise: mb_substr($siret, 0, 9),
            numero: $siret,
        ));
    }

    protected function withoutSpaces(string $value): string
    {
        return preg_replace('/\s+/u', '', $value) ?? $value;
    }
}
