<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\France\Requests;

use DateTimeInterface;
use Elegantly\Pappers\Integrations\Concerns\FormatsParameters;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Search companies in one or several countries. Supports offset (`page`) and cursor (`curseur`) pagination.
 *
 * @see https://www.pappers.fr/api/documentation/v3#tag/Recherche/operation/rechercheV3
 */
class RechercheEntreprisesRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  string|array<array-key, string>  $codes_pays
     * @param  ?string  $curseur  `*` for the first page, then the `curseur_suivant` of the previous response
     * @param  ?string  $statut  `actif` or `inactif`
     * @param  ?string  $code_activite  Local activity code, such as `62.02A` for the NAF code in France
     * @param  string|array<array-key, string>  $code_postal
     * @param  string|array<array-key, string>  $classification_activite
     * @param  string|array<array-key, string>  $classification_activite_nace
     */
    public function __construct(
        protected readonly ?string $q = null,
        protected readonly string|array $codes_pays = 'FR',
        protected readonly ?string $langue = null,
        protected readonly ?int $page = null,
        protected readonly ?int $par_page = null,
        protected readonly ?string $curseur = null,
        protected readonly ?int $par_curseur = null,
        protected readonly ?string $statut = null,
        protected readonly ?string $code_activite = null,
        protected readonly string|array $code_postal = [],
        protected readonly ?string $ville = null,
        protected readonly string|DateTimeInterface|null $date_creation_min = null,
        protected readonly string|DateTimeInterface|null $date_creation_max = null,
        protected readonly string|array $classification_activite = [],
        protected readonly string|array $classification_activite_nace = [],
    ) {
        //
    }

    protected function defaultQuery(): array
    {
        return $this->withoutBlankValues([
            'q' => $this->q,
            'codes_pays' => mb_strtoupper($this->list($this->codes_pays)),
            'langue' => $this->langue,
            'page' => $this->page,
            'par_page' => $this->par_page,
            'curseur' => $this->curseur,
            'par_curseur' => $this->par_curseur,
            'statut' => $this->statut,
            'code_activite' => $this->code_activite,
            'code_postal' => $this->list($this->code_postal),
            'ville' => $this->ville,
            'date_creation_min' => $this->date($this->date_creation_min),
            'date_creation_max' => $this->date($this->date_creation_max),
            'classification_activite' => $this->list($this->classification_activite),
            'classification_activite_nace' => $this->list($this->classification_activite_nace),
        ]);
    }

    public function resolveEndpoint(): string
    {
        return '/recherche/entreprises';
    }
}
