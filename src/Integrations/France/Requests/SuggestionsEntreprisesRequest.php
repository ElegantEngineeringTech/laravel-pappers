<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\France\Requests;

use Elegantly\Pappers\Integrations\Concerns\FormatsParameters;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Autocomplete from the beginning of a company name or number.
 *
 * @see https://www.pappers.fr/api/documentation/v3#tag/Suggestions/operation/suggestionsV3
 */
class SuggestionsEntreprisesRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  string|array<array-key, string>  $codes_pays
     * @param  ?int  $limite  Up to 100, 10 by default
     * @param  ?string  $cible  `nom` (default) or `numero`
     */
    public function __construct(
        protected readonly string $q,
        protected readonly string|array $codes_pays = 'FR',
        protected readonly ?string $langue = null,
        protected readonly ?int $limite = null,
        protected readonly ?string $cible = null,
    ) {
        //
    }

    protected function defaultQuery(): array
    {
        return $this->withoutBlankValues([
            'q' => $this->q,
            'codes_pays' => mb_strtoupper($this->list($this->codes_pays)),
            'langue' => $this->langue,
            'limite' => $this->limite,
            'cible' => $this->cible,
        ]);
    }

    public function resolveEndpoint(): string
    {
        return '/suggestions/entreprises';
    }
}
