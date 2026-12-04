<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\France\Requests;

use Elegantly\Pappers\Integrations\Concerns\FormatsParameters;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Establishments of a company, paginated. Filter by `numero` to get a single establishment from its SIRET.
 *
 * @see https://www.pappers.fr/api/documentation/v3#tag/Entreprise/operation/getEtablissementsV3
 */
class EntrepriseEtablissementsRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  string  $numero_entreprise  The SIREN for a French company
     * @param  ?string  $numero  Filter by establishment number (the SIRET in France)
     * @param  ?string  $statut  `actif` or `inactif`
     */
    public function __construct(
        protected readonly string $numero_entreprise,
        protected readonly string $code_pays = 'FR',
        protected readonly ?int $page = null,
        protected readonly ?int $par_page = null,
        protected readonly ?string $numero = null,
        protected readonly ?string $statut = null,
        protected readonly ?string $langue = null,
    ) {
        //
    }

    protected function defaultQuery(): array
    {
        return $this->withoutBlankValues([
            'page' => $this->page,
            'par_page' => $this->par_page,
            'numero' => $this->numero,
            'statut' => $this->statut,
            'langue' => $this->langue,
        ]);
    }

    public function resolveEndpoint(): string
    {
        return '/entreprise/'.rawurlencode(mb_strtoupper($this->code_pays)).'/'.rawurlencode($this->numero_entreprise).'/etablissements';
    }
}
