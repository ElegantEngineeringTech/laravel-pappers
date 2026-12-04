<?php

declare(strict_types=1);

use Elegantly\Pappers\Integrations\France\PappersFranceConnector;
use Elegantly\Pappers\Rules\ValidSirenNumber;
use Illuminate\Support\Facades\Validator;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

beforeEach(function () {
    config()->set('pappers.cache.enabled', false);
    config()->set('pappers.france.token', 'test-token');
});

afterEach(function () {
    MockClient::destroyGlobal();
});

it('accepts an active company', function () {
    $mockClient = MockClient::global([
        PappersFranceConnector::class => MockResponse::make(['numero_entreprise' => '443061841', 'statut' => 'actif']),
    ]);

    $validator = Validator::make(['siren' => '443061841'], ['siren' => new ValidSirenNumber]);

    expect($validator->passes())->toBeTrue()
        ->and($mockClient->getLastPendingRequest()?->getUrl())->toBe('https://api.pappers.fr/v3/entreprise/FR/443061841');
});

it('rejects a company that does not exist', function () {
    MockClient::global([
        PappersFranceConnector::class => MockResponse::make(['erreur' => 'Entreprise introuvable'], 404),
    ]);

    $validator = Validator::make(['siren' => '443061841'], ['siren' => new ValidSirenNumber]);

    expect($validator->errors()->first('siren'))->toBe(trans('pappers::validation.siren', ['attribute' => 'siren']));
});

it('rejects a ceased company', function () {
    MockClient::global([
        PappersFranceConnector::class => MockResponse::make(['numero_entreprise' => '443061841', 'statut' => 'inactif', 'date_cessation' => '2023-06-30']),
    ]);

    $validator = Validator::make(['siren' => '443061841'], ['siren' => new ValidSirenNumber]);

    expect($validator->errors()->first('siren'))->toBe(trans('pappers::validation.siren_active', ['attribute' => 'siren']));
});

it('accepts a ceased company when active is not required', function () {
    MockClient::global([
        PappersFranceConnector::class => MockResponse::make(['numero_entreprise' => '443061841', 'statut' => 'inactif']),
    ]);

    expect(Validator::make(['siren' => '443061841'], ['siren' => new ValidSirenNumber(active: false)])->passes())->toBeTrue();
});

it('rejects an unknown company when only active is required, as active implies found', function () {
    MockClient::global([
        PappersFranceConnector::class => MockResponse::make(['erreur' => 'Entreprise introuvable'], 404),
    ]);

    $validator = Validator::make(['siren' => '443061841'], ['siren' => new ValidSirenNumber(found: false)]);

    expect($validator->errors()->first('siren'))->toBe(trans('pappers::validation.siren', ['attribute' => 'siren']));
});

it('throws on an API error instead of rejecting the number', function (int $status) {
    MockClient::global([
        PappersFranceConnector::class => MockResponse::make(['erreur' => 'Erreur'], $status),
    ]);

    Validator::make(['siren' => '443061841'], ['siren' => new ValidSirenNumber])->passes();
})->with([401, 402, 429, 500])->throws(RequestException::class);

it('does not call the API when neither found nor active is required', function () {
    $mockClient = MockClient::global([]);

    $validator = Validator::make(['siren' => '443061841'], ['siren' => new ValidSirenNumber(found: false, active: false)]);

    expect($validator->passes())->toBeTrue();

    $mockClient->assertNothingSent();
});

it('rejects malformed numbers without calling the API', function (mixed $siren, string $message) {
    $mockClient = MockClient::global([]);

    $validator = Validator::make(['siren' => $siren], ['siren' => new ValidSirenNumber]);

    expect($validator->errors()->first('siren'))->toBe(trans("pappers::validation.{$message}", ['attribute' => 'siren']));

    $mockClient->assertNothingSent();
})->with([
    ['-12345678', 'siren_format'],
    ['443 061 841', 'siren_format'],
    ['44306184', 'siren_length'],
    ['443061842', 'siren_luhn'],
    [['443061841'], 'siren_format'],
]);
