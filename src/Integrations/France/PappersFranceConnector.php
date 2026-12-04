<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\France;

use DateTimeInterface;
use Elegantly\Pappers\Integrations\Cache\PappersCacheDriver;
use Elegantly\Pappers\Integrations\France\Enums\ChampSupplementaire;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseRequest;
use Elegantly\Pappers\Integrations\France\Requests\RechercheEntreprisesRequest;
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
     * @param  array<array-key, string|ChampSupplementaire>  $champs_supplementaires
     * @param  string|array<array-key, string>  $classification_activite  `all` or local classifications, such as `naf_2025` or `naf_rev_2`
     * @param  string|array<array-key, string>  $classification_activite_nace  `all` or NACE classifications, such as `nace_rev_2_1`
     */
    public function entreprise(
        string $numero_entreprise,
        string $code_pays = 'FR',
        array $champs_supplementaires = [],
        ?string $langue = null,
        string|array $classification_activite = [],
        string|array $classification_activite_nace = [],
    ): Response {
        return $this->send(new EntrepriseRequest(
            numero_entreprise: match ($code_pays) {
                'FR' => mb_substr($numero_entreprise, 0, 9),
                default => $numero_entreprise,
            },
            code_pays: $code_pays,
            champs_supplementaires: $champs_supplementaires,
            langue: $langue,
            classification_activite: $classification_activite,
            classification_activite_nace: $classification_activite_nace,
        ));
    }

    /**
     * Search companies in one or several countries.
     *
     * @param  string|array<array-key, string>  $codes_pays
     * @param  ?string  $curseur  `*` for the first page, then the `curseur_suivant` of the previous response
     * @param  ?string  $statut  `actif` or `inactif`
     * @param  ?string  $code_activite  Local activity code, such as `62.02A` for the NAF code in France
     * @param  string|array<array-key, string>  $code_postal
     * @param  string|array<array-key, string>  $classification_activite
     * @param  string|array<array-key, string>  $classification_activite_nace
     */
    public function recherche(
        ?string $q = null,
        string|array $codes_pays = 'FR',
        ?string $langue = null,
        ?int $page = null,
        ?int $par_page = null,
        ?string $curseur = null,
        ?int $par_curseur = null,
        ?string $statut = null,
        ?string $code_activite = null,
        string|array $code_postal = [],
        ?string $ville = null,
        string|DateTimeInterface|null $date_creation_min = null,
        string|DateTimeInterface|null $date_creation_max = null,
        string|array $classification_activite = [],
        string|array $classification_activite_nace = [],
    ): Response {
        return $this->send(new RechercheEntreprisesRequest(
            q: $q,
            codes_pays: $codes_pays,
            langue: $langue,
            page: $page,
            par_page: $par_page,
            curseur: $curseur,
            par_curseur: $par_curseur,
            statut: $statut,
            code_activite: $code_activite,
            code_postal: $code_postal,
            ville: $ville,
            date_creation_min: $date_creation_min,
            date_creation_max: $date_creation_max,
            classification_activite: $classification_activite,
            classification_activite_nace: $classification_activite_nace,
        ));
    }
}
