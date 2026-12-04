<?php

declare(strict_types=1);

use Elegantly\Pappers\Facades\Pappers;
use Elegantly\Pappers\Integrations\France\Enums\ChampSupplementaire;
use Elegantly\Pappers\Integrations\France\Enums\TypeDocument;
use Elegantly\Pappers\Integrations\France\PappersFranceConnector;
use Elegantly\Pappers\Integrations\France\Requests\DocumentRequest;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseDirigeantsRequest;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseDocumentRequest;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseEtablissementsRequest;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseRequest;
use Elegantly\Pappers\Integrations\France\Requests\RechercheEntreprisesRequest;
use Elegantly\Pappers\Integrations\France\Requests\SuggestionsEntreprisesRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;

beforeEach(function () {
    config()->set('pappers.cache.enabled', false);
    config()->set('pappers.france.token', 'test-token');
});

function sendFrance(Request $request): PendingRequest
{
    $mockClient = new MockClient([
        MockResponse::make(['numero_entreprise' => '443061841']),
    ]);

    Pappers::france()->withMockClient($mockClient)->send($request);

    $pendingRequest = $mockClient->getLastPendingRequest();

    expect($pendingRequest)->toBeInstanceOf(PendingRequest::class);

    /** @var PendingRequest $pendingRequest */
    return $pendingRequest;
}

it('targets the v3 API and authenticates with the api-key header', function () {
    $pendingRequest = sendFrance(new EntrepriseRequest('443061841'));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.fr/v3/entreprise/FR/443061841')
        ->and($pendingRequest->headers()->get('api-key'))->toBe('test-token')
        ->and($pendingRequest->query()->all())->toBe([]);
});

it('uses the configured france version', function () {
    config()->set('pappers.france.version', 'v4');

    expect(Pappers::france()->resolveBaseUrl())->toBe('https://api.pappers.fr/v4/');
});

it('builds the connector with the v3 version by default', function () {
    expect((new PappersFranceConnector('token'))->resolveBaseUrl())->toBe('https://api.pappers.fr/v3/');
});

it('requests a company with its additional fields and classifications', function () {
    $pendingRequest = sendFrance(new EntrepriseRequest(
        numero_entreprise: '443061841',
        champs_supplementaires: [ChampSupplementaire::Dirigeants, ChampSupplementaire::NumerosTvaValidite, 'contacts.emails'],
        langue: 'en',
        classification_activite: ['naf_2025', 'naf_rev_2'],
        classification_activite_nace: 'all',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.fr/v3/entreprise/FR/443061841')
        ->and($pendingRequest->query()->all())->toBe([
            'langue' => 'en',
            'champs_supplementaires' => 'dirigeants,numeros_tva.validite,contacts.emails',
            'classification_activite' => 'naf_2025,naf_rev_2',
            'classification_activite_nace' => 'all',
        ]);
});

it('requests a company from another country', function () {
    $pendingRequest = sendFrance(new EntrepriseRequest(
        numero_entreprise: '0123.456 789/0',
        code_pays: 'be',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.fr/v3/entreprise/BE/0123.456%20789%2F0');
});

it('requests a company from its siren with the connector helper', function () {
    $mockClient = new MockClient([
        MockResponse::make(['numero_entreprise' => '443061841']),
    ]);

    $response = Pappers::france()
        ->withMockClient($mockClient)
        ->siren('443 061 841', [ChampSupplementaire::Etablissements]);

    expect($response->json('numero_entreprise'))->toBe('443061841')
        ->and($mockClient->getLastPendingRequest()?->getUrl())->toBe('https://api.pappers.fr/v3/entreprise/FR/443061841')
        ->and($mockClient->getLastPendingRequest()?->query()->all())->toBe(['champs_supplementaires' => 'etablissements']);
});

it('requests an establishment from its siret with the connector helper', function () {
    $mockClient = new MockClient([
        MockResponse::make(['resultats' => [['numero' => '44306184100047']], 'total' => 1]),
    ]);

    $response = Pappers::france()
        ->withMockClient($mockClient)
        ->siret('443 061 841 00047');

    expect($response->json('resultats.0.numero'))->toBe('44306184100047')
        ->and($mockClient->getLastPendingRequest()?->getUrl())->toBe('https://api.pappers.fr/v3/entreprise/FR/443061841/etablissements')
        ->and($mockClient->getLastPendingRequest()?->query()->all())->toBe(['numero' => '44306184100047']);
});

it('requests the officers of a company', function () {
    $pendingRequest = sendFrance(new EntrepriseDirigeantsRequest(
        numero_entreprise: '443061841',
        page: 2,
        par_page: 50,
        champs_supplementaires: [ChampSupplementaire::Sanctions, ChampSupplementaire::PersonnePolitiquementExposee],
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.fr/v3/entreprise/FR/443061841/dirigeants')
        ->and($pendingRequest->query()->all())->toBe([
            'page' => 2,
            'par_page' => 50,
            'champs_supplementaires' => 'sanctions,personne_politiquement_exposee',
        ]);
});

it('requests the establishments of a company', function () {
    $pendingRequest = sendFrance(new EntrepriseEtablissementsRequest(
        numero_entreprise: '443061841',
        par_page: 20,
        statut: 'actif',
        langue: 'en',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.fr/v3/entreprise/FR/443061841/etablissements')
        ->and($pendingRequest->query()->all())->toBe([
            'par_page' => 20,
            'statut' => 'actif',
            'langue' => 'en',
        ]);
});

it('searches companies in france by default', function () {
    $pendingRequest = sendFrance(new RechercheEntreprisesRequest(
        q: 'pappers',
        par_page: 25,
        code_activite: '62.02A',
        code_postal: ['75001', '75002'],
        date_creation_min: new DateTimeImmutable('2020-01-31'),
        date_creation_max: '2024-12-31',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.fr/v3/recherche/entreprises')
        ->and($pendingRequest->query()->all())->toBe([
            'q' => 'pappers',
            'codes_pays' => 'FR',
            'par_page' => 25,
            'code_activite' => '62.02A',
            'code_postal' => '75001,75002',
            'date_creation_min' => '2020-01-31',
            'date_creation_max' => '2024-12-31',
        ]);
});

it('searches companies with cursor pagination in several countries', function () {
    $pendingRequest = sendFrance(new RechercheEntreprisesRequest(
        codes_pays: ['fr', 'BE'],
        curseur: '*',
        par_curseur: 1000,
        statut: 'inactif',
    ));

    expect($pendingRequest->query()->all())->toBe([
        'codes_pays' => 'FR,BE',
        'curseur' => '*',
        'par_curseur' => 1000,
        'statut' => 'inactif',
    ]);
});

it('suggests companies', function () {
    $pendingRequest = sendFrance(new SuggestionsEntreprisesRequest(
        q: '4430',
        limite: 5,
        cible: 'numero',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.fr/v3/suggestions/entreprises')
        ->and($pendingRequest->query()->all())->toBe([
            'q' => '4430',
            'codes_pays' => 'FR',
            'limite' => 5,
            'cible' => 'numero',
        ]);
});

it('downloads a company document', function (TypeDocument|string $type, string $path) {
    $pendingRequest = sendFrance(new EntrepriseDocumentRequest(
        numero_entreprise: '443061841',
        type: $type,
        date_cloture_exercice: new DateTimeImmutable('2024-12-31'),
        annee: 2024,
    ));

    expect($pendingRequest->getUrl())->toBe("https://api.pappers.fr/v3/entreprise/FR/443061841/document/{$path}")
        ->and($pendingRequest->query()->all())->toBe([
            'date_cloture_exercice' => '2024-12-31',
            'annee' => '2024',
        ])
        ->and($pendingRequest->headers()->get('Accept'))->toBe('application/pdf, application/json');
})->with([
    [TypeDocument::RapportFinancier, 'rapport_financier'],
    ['statuts', 'statuts'],
]);

it('downloads the pappers extract by default', function () {
    $pendingRequest = sendFrance(new EntrepriseDocumentRequest(
        numero_entreprise: 'HRB 12345',
        code_pays: 'DE',
        langue: 'de',
    ));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.fr/v3/entreprise/DE/HRB%2012345/document/extrait_pappers')
        ->and($pendingRequest->query()->all())->toBe(['langue' => 'de']);
});

it('downloads a document by id', function () {
    $pendingRequest = sendFrance(new DocumentRequest('FR_Uk5FQTQ0MzA2MTg0MTYz'));

    expect($pendingRequest->getUrl())->toBe('https://api.pappers.fr/v3/document/FR_Uk5FQTQ0MzA2MTg0MTYz')
        ->and($pendingRequest->headers()->get('Accept'))->toBe('*/*');
});
