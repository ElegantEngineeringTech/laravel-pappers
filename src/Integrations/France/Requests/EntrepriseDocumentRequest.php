<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\France\Requests;

use DateTimeInterface;
use Elegantly\Pappers\Integrations\Concerns\FormatsParameters;
use Elegantly\Pappers\Integrations\France\Enums\TypeDocument;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Download an official document of a company, as a PDF.
 *
 * @see https://www.pappers.fr/api/documentation/v3#tag/Document
 */
class EntrepriseDocumentRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  string  $numero_entreprise  The SIREN for a French company
     * @param  ?string  $langue  Language of the document, for `extrait_pappers` only
     * @param  string|DateTimeInterface|null  $date_cloture_exercice  For `rapport_financier` and `rapport_financier_afdcc` only
     * @param  int|string|null  $annee  For `rapport_financier` and `rapport_financier_afdcc` only
     */
    public function __construct(
        protected readonly string $numero_entreprise,
        protected readonly string $code_pays = 'FR',
        protected readonly TypeDocument|string $type = TypeDocument::ExtraitPappers,
        protected readonly ?string $langue = null,
        protected readonly string|DateTimeInterface|null $date_cloture_exercice = null,
        protected readonly int|string|null $annee = null,
    ) {
        //
    }

    protected function defaultHeaders(): array
    {
        return [
            'Accept' => 'application/pdf, application/json',
        ];
    }

    protected function defaultQuery(): array
    {
        return $this->withoutBlankValues([
            'langue' => $this->langue,
            'date_cloture_exercice' => $this->date($this->date_cloture_exercice),
            'annee' => $this->annee === null ? null : (string) $this->annee,
        ]);
    }

    public function resolveEndpoint(): string
    {
        $type = $this->type instanceof TypeDocument ? $this->type->value : $this->type;

        return '/entreprise/'.rawurlencode(mb_strtoupper($this->code_pays)).'/'.rawurlencode($this->numero_entreprise).'/document/'.rawurlencode($type);
    }
}
