<?php

declare(strict_types=1);

use Elegantly\Pappers\Integrations\France\PappersFranceConnector;
use Elegantly\Pappers\Rules\ValidSiretNumber;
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

it('accepts an active establishment', function () {
    $mockClient = MockClient::global([
        PappersFranceConnector::class => MockResponse::make([
            'resultats' => [['numero' => '44306184100047', 'statut' => 'actif']],
            'page' => 1,
            'par_page' => 10,
            'total' => 1,
        ]),
    ]);

    $validator = Validator::make(['siret' => '44306184100047'], ['siret' => new ValidSiretNumber]);

    expect($validator->passes())->toBeTrue()
        ->and($mockClient->getLastPendingRequest()?->getUrl())->toBe('https://api.pappers.fr/v3/entreprise/FR/443061841/etablissements')
        ->and($mockClient->getLastPendingRequest()?->query()->all())->toBe(['numero' => '44306184100047']);
});

it('rejects an unknown establishment of an existing company', function () {
    MockClient::global([
        PappersFranceConnector::class => MockResponse::make(['resultats' => [], 'page' => 1, 'par_page' => 10, 'total' => 0]),
    ]);

    $validator = Validator::make(['siret' => '44306184199999'], ['siret' => new ValidSiretNumber]);

    expect($validator->errors()->first('siret'))->toBe(trans('pappers::validation.siret', ['attribute' => 'siret']));
});

it('rejects an establishment of a company that does not exist', function () {
    MockClient::global([
        PappersFranceConnector::class => MockResponse::make(['erreur' => 'Entreprise introuvable'], 404),
    ]);

    $validator = Validator::make(['siret' => '44306184100047'], ['siret' => new ValidSiretNumber]);

    expect($validator->errors()->first('siret'))->toBe(trans('pappers::validation.siret', ['attribute' => 'siret']));
});

it('rejects a ceased establishment', function () {
    MockClient::global([
        PappersFranceConnector::class => MockResponse::make([
            'resultats' => [['numero' => '44306184100047', 'statut' => 'inactif', 'date_cessation' => '2023-06-30']],
            'total' => 1,
        ]),
    ]);

    $validator = Validator::make(['siret' => '44306184100047'], ['siret' => new ValidSiretNumber]);

    expect($validator->errors()->first('siret'))->toBe(trans('pappers::validation.siret_active', ['attribute' => 'siret']));
});

it('accepts a ceased establishment when active is not required', function () {
    MockClient::global([
        PappersFranceConnector::class => MockResponse::make([
            'resultats' => [['numero' => '44306184100047', 'statut' => 'inactif']],
            'total' => 1,
        ]),
    ]);

    expect(Validator::make(['siret' => '44306184100047'], ['siret' => new ValidSiretNumber(active: false)])->passes())->toBeTrue();
});

it('rejects an unknown establishment when only active is required, as active implies found', function () {
    MockClient::global([
        PappersFranceConnector::class => MockResponse::make(['resultats' => [], 'total' => 0]),
    ]);

    $validator = Validator::make(['siret' => '44306184199999'], ['siret' => new ValidSiretNumber(found: false)]);

    expect($validator->errors()->first('siret'))->toBe(trans('pappers::validation.siret', ['attribute' => 'siret']));
});

it('throws on an API error instead of rejecting the number', function (int $status) {
    MockClient::global([
        PappersFranceConnector::class => MockResponse::make(['erreur' => 'Erreur'], $status),
    ]);

    Validator::make(['siret' => '44306184100047'], ['siret' => new ValidSiretNumber])->passes();
})->with([401, 402, 429, 500])->throws(RequestException::class);

it('does not call the API when neither found nor active is required', function () {
    $mockClient = MockClient::global([]);

    $validator = Validator::make(['siret' => '44306184100047'], ['siret' => new ValidSiretNumber(found: false, active: false)]);

    expect($validator->passes())->toBeTrue();

    $mockClient->assertNothingSent();
});

it('rejects malformed numbers without calling the API', function (mixed $siret, string $message) {
    $mockClient = MockClient::global([]);

    $validator = Validator::make(['siret' => $siret], ['siret' => new ValidSiretNumber]);

    expect($validator->errors()->first('siret'))->toBe(trans("pappers::validation.{$message}", ['attribute' => 'siret']));

    $mockClient->assertNothingSent();
})->with([
    ['-1234567800000', 'siret_format'],
    ['1.234567812345', 'siret_format'],
    ['443 061 841 00047', 'siret_format'],
    ['4430618410004', 'siret_length'],
    ['44306184200047', 'siret_luhn'],
]);
