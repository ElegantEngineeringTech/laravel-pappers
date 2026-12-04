<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\France\Requests;

use Elegantly\Pappers\Integrations\Concerns\FormatsParameters;
use Elegantly\Pappers\Integrations\France\Enums\ChampSupplementaire;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Current officers of a company, paginated.
 *
 * @see https://www.pappers.fr/api/documentation/v3#tag/Entreprise/operation/getDirigeantsV3
 */
class EntrepriseDirigeantsRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  string  $numero_entreprise  The SIREN for a French company
     * @param  array<array-key, string|ChampSupplementaire>  $champs_supplementaires  Only `sanctions` and `personne_politiquement_exposee`
     */
    public function __construct(
        protected readonly string $numero_entreprise,
        protected readonly string $code_pays = 'FR',
        protected readonly ?int $page = null,
        protected readonly ?int $par_page = null,
        protected readonly array $champs_supplementaires = [],
    ) {
        //
    }

    protected function defaultQuery(): array
    {
        return $this->withoutBlankValues([
            'page' => $this->page,
            'par_page' => $this->par_page,
            'champs_supplementaires' => $this->list($this->champs_supplementaires),
        ]);
    }

    public function resolveEndpoint(): string
    {
        return '/entreprise/'.rawurlencode(mb_strtoupper($this->code_pays)).'/'.rawurlencode($this->numero_entreprise).'/dirigeants';
    }
}
