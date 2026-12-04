<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\France\Requests;

use Elegantly\Pappers\Integrations\Concerns\FormatsParameters;
use Elegantly\Pappers\Integrations\France\Enums\ChampSupplementaire;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Company profile. Only the identity is returned by default: collections must be requested in `champs_supplementaires`.
 *
 * @see https://www.pappers.fr/api/documentation/v3#tag/Entreprise/operation/getEntityV3
 */
class EntrepriseRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  string  $numero_entreprise  The SIREN for a French company
     * @param  array<array-key, string|ChampSupplementaire>  $champs_supplementaires
     * @param  string|array<array-key, string>  $classification_activite  `all` or local classifications, such as `naf_2025` or `naf_rev_2`
     * @param  string|array<array-key, string>  $classification_activite_nace  `all` or NACE classifications, such as `nace_rev_2_1`
     */
    public function __construct(
        protected readonly string $numero_entreprise,
        protected readonly string $code_pays = 'FR',
        protected readonly array $champs_supplementaires = [],
        protected readonly ?string $langue = null,
        protected readonly string|array $classification_activite = [],
        protected readonly string|array $classification_activite_nace = [],
    ) {
        //
    }

    protected function defaultQuery(): array
    {
        return $this->withoutBlankValues([
            'langue' => $this->langue,
            'champs_supplementaires' => $this->list($this->champs_supplementaires),
            'classification_activite' => $this->list($this->classification_activite),
            'classification_activite_nace' => $this->list($this->classification_activite_nace),
        ]);
    }

    public function resolveEndpoint(): string
    {
        return '/entreprise/'.rawurlencode(mb_strtoupper($this->code_pays)).'/'.rawurlencode($this->numero_entreprise);
    }
}
