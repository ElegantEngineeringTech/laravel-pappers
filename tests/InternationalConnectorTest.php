<?php

declare(strict_types=1);

use Elegantly\Pappers\Facades\Pappers;
use Elegantly\Pappers\Integrations\International\Enums\CompanyField;
use Elegantly\Pappers\Integrations\International\Enums\DocumentType;
use Elegantly\Pappers\Integrations\International\PappersInternationalConnector;
use Elegantly\Pappers\Integrations\International\Requests\CompanyDocumentRequest;
use Elegantly\Pappers\Integrations\International\Requests\CompanyEstablishmentsRequest;
use Elegantly\Pappers\Integrations\International\Requests\CompanyOfficersRequest;
use Elegantly\Pappers\Integrations\International\Requests\CompanyRequest;
use Elegantly\Pappers\Integrations\International\Requests\DocumentRequest;
use Elegantly\Pappers\Integrations\International\Requests\SearchCompaniesRequest;
use Elegantly\Pappers\Integrations\International\Requests\SuggestCompaniesRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;

beforeEach(function () {
    config()->set('pappers.cache.enabled', false);
    config()->set('pappers.international.token', 'test-token');
});

function sendInternational(Request $request): PendingRequest
{
    $mockClient = new MockClient([
        MockResponse::make(['company_number' => '897962361']),
    ]);

    Pappers::international()->withMockClient($mockClient)->send($request);

    $pendingRequest = $mockClient->getLastPendingRequest();

    expect($pendingRequest)->toBeInstanceOf(PendingRequest::class);

    /** @var PendingRequest $pendingRequest */
    return $pendingRequest;
}

it('targets the v3 API and authenticates with the api-key header', function () {
    $pendingRequest = sendInternational(new CompanyRequest(
        country_code: 'FR',
        company_number: '897962361',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.in/v3/company/FR/897962361')
        ->and($pendingRequest->headers()->get('api-key'))->toBe('test-token')
        ->and($pendingRequest->query()->all())->not->toHaveKey('api_token');
});

it('uses the configured international version', function () {
    config()->set('pappers.international.version', 'v4');

    expect(Pappers::international()->resolveBaseUrl())->toBe('https://api.pappers.in/v4/');
});

it('requests a company with its additional fields and classifications', function () {
    $pendingRequest = sendInternational(new CompanyRequest(
        country_code: 'FR',
        company_number: '897962361',
        additional_fields: [CompanyField::Officers, CompanyField::VatNumbersValidity, 'contacts.emails'],
        lang: 'fr',
        activity_classification: ['naf_2025', 'naf_rev_2'],
        nace_activity_classification: 'all',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.in/v3/company/FR/897962361')
        ->and($pendingRequest->query()->all())->toBe([
            'lang' => 'fr',
            'additional_fields' => 'officers,vat_numbers.validity,contacts.emails',
            'activity_classification' => 'naf_2025,naf_rev_2',
            'nace_activity_classification' => 'all',
        ]);
});

it('omits empty company parameters', function () {
    $pendingRequest = sendInternational(new CompanyRequest(
        country_code: 'GB',
        company_number: 'SC123456',
    ));

    expect($pendingRequest->query()->all())->toBe([]);
});

it('encodes company numbers in the path', function () {
    $pendingRequest = sendInternational(new CompanyRequest(
        country_code: 'BE',
        company_number: '0123.456 789/0',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.in/v3/company/BE/0123.456%20789%2F0');
});

it('requests a company from the connector helper', function () {
    $mockClient = new MockClient([
        MockResponse::make(['company_number' => '897962361']),
    ]);

    $response = Pappers::international()
        ->withMockClient($mockClient)
        ->company('FR', '897962361', [CompanyField::UltimateBeneficialOwners]);

    expect($response->json('company_number'))->toBe('897962361')
        ->and($mockClient->getLastPendingRequest()?->getUrl())->toBe('https://api.pappers.in/v3/company/FR/897962361')
        ->and($mockClient->getLastPendingRequest()?->query()->get('additional_fields'))->toBe('ultimate_beneficial_owners');
});

it('requests a company with all the parameters with the connector helper', function () {
    $mockClient = new MockClient([
        MockResponse::make(['company_number' => '897962361']),
    ]);

    Pappers::international()
        ->withMockClient($mockClient)
        ->company(
            country_code: 'FR',
            company_number: '897962361',
            additional_fields: [CompanyField::Officers],
            lang: 'en',
            activity_classification: 'all',
            nace_activity_classification: ['nace_rev_2_1'],
        );

    expect($mockClient->getLastPendingRequest()?->getUrl())->toBe('https://api.pappers.in/v3/company/FR/897962361')
        ->and($mockClient->getLastPendingRequest()?->query()->all())->toBe([
            'lang' => 'en',
            'additional_fields' => 'officers',
            'activity_classification' => 'all',
            'nace_activity_classification' => 'nace_rev_2_1',
        ]);
});

it('searches companies with the connector helper', function () {
    $mockClient = new MockClient([
        MockResponse::make(['results' => [], 'total' => 0]),
    ]);

    $response = Pappers::international()
        ->withMockClient($mockClient)
        ->search(
            country_codes: ['FR', 'BE'],
            q: 'pappers',
            lang: 'en',
            page: 2,
            per_page: 25,
            cursor: 'abc',
            per_cursor: 100,
            status: 'active',
            activity_code: ['62.01Z', '62.02A'],
            postal_code: '75001',
            city: 'Paris',
            creation_date_min: new DateTimeImmutable('2020-01-31'),
            creation_date_max: '2024-12-31',
            activity_classification: 'naf_2025',
            nace_activity_classification: 'all',
        );

    expect($response->json('total'))->toBe(0)
        ->and($mockClient->getLastPendingRequest()?->getUrl())->toBe('https://api.pappers.in/v3/search/companies')
        ->and($mockClient->getLastPendingRequest()?->query()->all())->toBe([
            'q' => 'pappers',
            'country_codes' => 'FR,BE',
            'lang' => 'en',
            'page' => 2,
            'per_page' => 25,
            'cursor' => 'abc',
            'per_cursor' => 100,
            'status' => 'active',
            'activity_code' => '62.01Z,62.02A',
            'postal_code' => '75001',
            'city' => 'Paris',
            'creation_date_min' => '2020-01-31',
            'creation_date_max' => '2024-12-31',
            'activity_classification' => 'naf_2025',
            'nace_activity_classification' => 'all',
        ]);
});

it('requests the officers of a company', function () {
    $pendingRequest = sendInternational(new CompanyOfficersRequest(
        country_code: 'FR',
        company_number: '897962361',
        page: 2,
        per_page: 50,
        additional_fields: [CompanyField::Sanctions, CompanyField::PoliticallyExposedPerson],
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.in/v3/company/FR/897962361/officers')
        ->and($pendingRequest->query()->all())->toBe([
            'page' => 2,
            'per_page' => 50,
            'additional_fields' => 'sanctions,politically_exposed_person',
        ]);
});

it('requests the establishments of a company', function () {
    $pendingRequest = sendInternational(new CompanyEstablishmentsRequest(
        country_code: 'FR',
        company_number: '897962361',
        per_page: 20,
        status: 'active',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.in/v3/company/FR/897962361/establishments')
        ->and($pendingRequest->query()->all())->toBe([
            'per_page' => 20,
            'status' => 'active',
        ]);
});

it('searches companies', function () {
    $pendingRequest = sendInternational(new SearchCompaniesRequest(
        country_codes: ['FR', 'BE'],
        q: 'pappers',
        per_page: 25,
        postal_code: ['75001', '75002'],
        creation_date_min: new DateTimeImmutable('2020-01-31'),
        creation_date_max: '2024-12-31',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.in/v3/search/companies')
        ->and($pendingRequest->query()->all())->toBe([
            'q' => 'pappers',
            'country_codes' => 'FR,BE',
            'per_page' => 25,
            'postal_code' => '75001,75002',
            'creation_date_min' => '2020-01-31',
            'creation_date_max' => '2024-12-31',
        ]);
});

it('suggests companies', function () {
    $pendingRequest = sendInternational(new SuggestCompaniesRequest(
        q: '8979',
        country_codes: 'FR',
        limit: 5,
        target: 'number',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.in/v3/suggest/companies')
        ->and($pendingRequest->query()->all())->toBe([
            'q' => '8979',
            'country_codes' => 'FR',
            'limit' => 5,
            'target' => 'number',
        ]);
});

it('downloads a company document', function (DocumentType|string $type, string $path) {
    $pendingRequest = sendInternational(new CompanyDocumentRequest(
        country_code: 'FR',
        company_number: '897962361',
        type: $type,
        fiscal_year_end_date: new DateTimeImmutable('2024-12-31'),
    ));

    expect($pendingRequest->getUrl())->toBe("https://api.pappers.in/v3/company/FR/897962361/document/{$path}")
        ->and($pendingRequest->query()->all())->toBe(['fiscal_year_end_date' => '2024-12-31'])
        ->and($pendingRequest->headers()->get('Accept'))->toBe('application/pdf, application/json');
})->with([
    [DocumentType::FinancialReport, 'financial_report'],
    ['statutes', 'statutes'],
]);

it('downloads the pappers extract by default', function () {
    $pendingRequest = sendInternational(new CompanyDocumentRequest(
        country_code: 'DE',
        company_number: 'HRB 12345',
        lang: 'de',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.in/v3/company/DE/HRB%2012345/document/pappers_extract')
        ->and($pendingRequest->query()->all())->toBe(['lang' => 'de']);
});

it('downloads a document by id', function () {
    $pendingRequest = sendInternational(new DocumentRequest('abc123'));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.in/v3/document/abc123');
});

it('builds the connector with the v3 version by default', function () {
    expect((new PappersInternationalConnector('token'))->resolveBaseUrl())->toBe('https://api.pappers.in/v3/');
});
