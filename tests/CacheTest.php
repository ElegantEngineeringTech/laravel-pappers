<?php

declare(strict_types=1);

use Elegantly\Pappers\Facades\Pappers;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseRequest;
use Elegantly\Pappers\Integrations\International\Requests\CompanyRequest;
use Saloon\Http\Connector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;

beforeEach(function () {
    config()->set('pappers.cache.enabled', true);
    config()->set('pappers.cache.driver', 'array');
    config()->set('pappers.france.token', 'test-token');
    config()->set('pappers.international.token', 'test-token');
});

dataset('connectors', [
    'france' => [fn () => Pappers::france(), fn () => new EntrepriseRequest('443061841')],
    'international' => [fn () => Pappers::international(), fn () => new CompanyRequest('FR', '443061841')],
]);

it('caches complete responses', function (Closure $connector, Closure $request) {
    $mockClient = new MockClient([
        MockResponse::make(['nom_entreprise' => 'PAPPERS'], 200),
    ]);

    /** @var Connector $first */
    $first = $connector();
    /** @var Connector $second */
    $second = $connector();
    /** @var Request $req */
    $req = $request();

    $first->withMockClient($mockClient)->send($req);
    $cached = $second->withMockClient($mockClient)->send($req);

    expect($cached->isCached())->toBeTrue();

    $mockClient->assertSentCount(1);
})->with('connectors');

it('does not cache partial (206) responses', function (Closure $connector, Closure $request) {
    $mockClient = new MockClient([
        MockResponse::make(['nom_entreprise' => 'PAPPERS'], 206),
        MockResponse::make(['nom_entreprise' => 'PAPPERS', 'beneficiaires_effectifs' => []], 200),
    ]);

    /** @var Connector $first */
    $first = $connector();
    /** @var Connector $second */
    $second = $connector();
    /** @var Request $req */
    $req = $request();

    $partial = $first->withMockClient($mockClient)->send($req);
    $complete = $second->withMockClient($mockClient)->send($req);

    expect($partial->status())->toBe(206)
        ->and($complete->status())->toBe(200)
        ->and($complete->isCached())->toBeFalse();

    $mockClient->assertSentCount(2);
})->with('connectors');
