# pappers.fr API for Laravel

[![Latest Version on Packagist](https://img.shields.io/packagist/v/elegantly/laravel-pappers.svg)](https://packagist.org/packages/elegantly/laravel-pappers)
[![Total Downloads](https://img.shields.io/packagist/dt/elegantly/laravel-pappers.svg)](https://packagist.org/packages/elegantly/laravel-pappers)
[![Tests](https://github.com/ElegantEngineeringTech/laravel-pappers/actions/workflows/run-tests.yml/badge.svg)](https://github.com/ElegantEngineeringTech/laravel-pappers/actions/workflows/run-tests.yml)
[![Laravel Pint](https://github.com/ElegantEngineeringTech/laravel-pappers/actions/workflows/pint.yml/badge.svg)](https://github.com/ElegantEngineeringTech/laravel-pappers/actions/workflows/pint.yml)
[![PHPStan](https://github.com/ElegantEngineeringTech/laravel-pappers/actions/workflows/phpstan.yml/badge.svg)](https://github.com/ElegantEngineeringTech/laravel-pappers/actions/workflows/phpstan.yml)

Easily use pappers.fr Entreprises API within Laravel.

Based on Saloon and supporting cache and rate limiting.

## Installation

You can install the package via composer:

```bash
composer require elegantly/laravel-pappers
```

You can publish the config file with:

```bash
php artisan vendor:publish --tag="pappers-config"
```

This is the contents of the published config file:

```php
return [

    'france' => [
        'token' => env('PAPPERS_FRANCE_TOKEN', env('PAPPERS_TOKEN')),
        'version' => env('PAPPERS_FRANCE_VERSION'),
    ],

    'international' => [
        'token' => env('PAPPERS_INTERNATIONAL_TOKEN', env('PAPPERS_TOKEN')),
        'version' => env('PAPPERS_INTERNATIONAL_VERSION'),
    ],

    'cache' => [
        'enabled' => true,
        'driver' => env('PAPPERS_CACHE_DRIVER', env('CACHE_STORE', env('CACHE_DRIVER', 'file'))),
        'expiry_seconds' => 604_800, // 1 week
    ],

    'rate_limit' => [
        'enabled' => false,
        'driver' => env('PAPPERS_RATE_LIMIT_DRIVER', env('CACHE_STORE', env('CACHE_DRIVER', 'file'))),
        'every_minute' => 30,
    ],
];
```

## Usage

### France (Pappers API v3)

The France connector uses the [Pappers API v3 (FR)](https://www.pappers.fr/api/documentation/v3). Requests default to `FR`, but the API also covers the other Pappers countries through `code_pays`.

```php
use Elegantly\Pappers\Facades\Pappers;
use Elegantly\Pappers\Integrations\France\Enums\ChampSupplementaire;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseRequest;

$entreprise = Pappers::france()->send(new EntrepriseRequest(
    numero_entreprise: "443061841",
    champs_supplementaires: [ChampSupplementaire::Dirigeants, ChampSupplementaire::Etablissements],
));

// or, from a SIREN or a SIRET (a SIRET gives the profile of its company)
$entreprise = Pappers::france()->entreprise("443061841", champs_supplementaires: [ChampSupplementaire::Dirigeants]);
$entreprise = Pappers::france()->entreprise("44306184100047");

// search companies, with the parameters of `RechercheEntreprisesRequest` (French companies by default)
$resultats = Pappers::france()->recherche(q: "pappers", code_postal: ["75001", "75002"]);
```

Other v3 endpoints are available as requests:

| Request | Endpoint |
|---|---|
| `EntrepriseRequest` | `GET /entreprise/{code_pays}/{numero_entreprise}` |
| `EntrepriseDirigeantsRequest` | `GET /entreprise/{code_pays}/{numero_entreprise}/dirigeants` |
| `EntrepriseEtablissementsRequest` | `GET /entreprise/{code_pays}/{numero_entreprise}/etablissements` |
| `EntrepriseDocumentRequest` | `GET /entreprise/{code_pays}/{numero_entreprise}/document/{type}` |
| `DocumentRequest` | `GET /document/{document_id}` |
| `RechercheEntreprisesRequest` | `GET /recherche/entreprises` |
| `SuggestionsEntreprisesRequest` | `GET /suggestions/entreprises` |

```php
use Elegantly\Pappers\Facades\Pappers;
use Elegantly\Pappers\Integrations\France\Enums\TypeDocument;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseDocumentRequest;
use Elegantly\Pappers\Integrations\France\Requests\RechercheEntreprisesRequest;

$resultats = Pappers::france()->send(new RechercheEntreprisesRequest(
    q: "pappers",
    code_postal: ["75001", "75002"],
));

$pdf = Pappers::france()->send(new EntrepriseDocumentRequest(
    numero_entreprise: "443061841",
    type: TypeDocument::ExtraitRne,
))->body();
```

#### Upgrading from the v2 France API

See the official [migration guide](https://www.pappers.fr/api/documentation/v3/migration-v2-v3) for the full mapping of routes, parameters and fields.

-   The API key is sent in the `api-key` header instead of the `api_token` query parameter.
-   The default version is `v3`: remove `PAPPERS_FRANCE_VERSION=v2` from your environment if you set it.
-   `EntrepriseRequest` takes the company number in `numero_entreprise` (and `code_pays`, `FR` by default) instead of `siren`. `siret` is removed: use `EntrepriseEtablissementsRequest` with `numero` for an establishment.
-   `Pappers::france()->siren()` and `siret()` are replaced by `Pappers::france()->entreprise()`, which takes the parameters of `EntrepriseRequest` and accepts a SIREN or a SIRET. `recherche()` takes the parameters of `RechercheEntreprisesRequest`.
-   `integrer_diffusions_partielles`, `format_publications_bodacc`, `marques`, `validite_tva_intracommunautaire` and `publications_bodacc_brutes` are removed. VAT validity is now the `ChampSupplementaire::NumerosTvaValidite` additional field.
-   `Elegantly\Pappers\Enums\EntrepriseChampsSupplementaires` is replaced by `Elegantly\Pappers\Integrations\France\Enums\ChampSupplementaire`, and `FormatPublicationsBodacc` is removed.
-   Collections (`dirigeants`, `etablissements`, `documents`, `publications`, `comptes`…) are no longer returned by default: request them in `champs_supplementaires`.
-   The response format changed: see the [v3 documentation](https://www.pappers.fr/api/documentation/v3). Some v2 fields and routes (detailed accounts, officer and document searches, `labels`, `marques`…) are not available in v3 yet.

### International (Pappers World API v3)

The international connector uses the [Pappers World API v3](https://www.pappers.in/api/documentation/v3).

```php
use Elegantly\Pappers\Facades\Pappers;
use Elegantly\Pappers\Integrations\International\Enums\CompanyField;
use Elegantly\Pappers\Integrations\International\Requests\CompanyRequest;

$company = Pappers::international()->send(new CompanyRequest(
    country_code: "FR",
    company_number: "897962361",
    additional_fields: [CompanyField::Officers, CompanyField::UltimateBeneficialOwners],
));

// or
$company = Pappers::international()->company("FR", "897962361", additional_fields: [CompanyField::Officers]);

// search companies, with the parameters of `SearchCompaniesRequest`
$results = Pappers::international()->search(country_codes: ["FR", "BE"], q: "pappers");
```

Other v3 endpoints are available as requests:

| Request | Endpoint |
|---|---|
| `CompanyRequest` | `GET /company/{country_code}/{company_number}` |
| `CompanyOfficersRequest` | `GET /company/{country_code}/{company_number}/officers` |
| `CompanyEstablishmentsRequest` | `GET /company/{country_code}/{company_number}/establishments` |
| `CompanyDocumentRequest` | `GET /company/{country_code}/{company_number}/document/{type}` |
| `DocumentRequest` | `GET /document/{document_id}` |
| `SearchCompaniesRequest` | `GET /search/companies` |
| `SuggestCompaniesRequest` | `GET /suggest/companies` |

```php
use Elegantly\Pappers\Integrations\International\Enums\DocumentType;
use Elegantly\Pappers\Integrations\International\Requests\CompanyDocumentRequest;
use Elegantly\Pappers\Integrations\International\Requests\SearchCompaniesRequest;

$results = Pappers::international()->send(new SearchCompaniesRequest(
    country_codes: ["FR", "BE"],
    q: "pappers",
));

$pdf = Pappers::international()->send(new CompanyDocumentRequest(
    country_code: "FR",
    company_number: "897962361",
    type: DocumentType::PappersExtract,
))->body();
```

#### Upgrading from the v1 international API

-   The API key is sent in the `api-key` header instead of the `api_token` query parameter.
-   The default version is `v3`: remove `PAPPERS_INTERNATIONAL_VERSION=v1` from your environment if you set it.
-   `Pappers::international()->number()` is renamed `company()`, and takes the parameters of `CompanyRequest`. `search()` takes the parameters of `SearchCompaniesRequest`.
-   `CompanyRequest` and `company()`: `fields` is renamed `additional_fields`, and `CompanyField` follows the v3 additional fields (`Ubos` is now `UltimateBeneficialOwners`, `Financials` is now `FinancialStatements`, `Contacts` is split into `ContactsEmails`, `ContactsPhones`, `ContactsWebsites` and `ContactsRegisteredEmails`, `VatNumberValidityCheck` is now `VatNumbersValidity`, `Certificates` is removed).
-   The response format changed: see the [v3 documentation](https://www.pappers.in/api/documentation/v3).

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

-   [Quentin Gabriele](https://github.com/QuentinGab)
-   [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
