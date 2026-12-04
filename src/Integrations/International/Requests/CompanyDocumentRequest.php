<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\International\Requests;

use DateTimeInterface;
use Elegantly\Pappers\Integrations\Concerns\FormatsParameters;
use Elegantly\Pappers\Integrations\International\Enums\DocumentType;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Download an official document of a company, as a PDF.
 *
 * @see https://www.pappers.in/api/documentation/v3#tag/Document
 */
class CompanyDocumentRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  ?string  $lang  Language of the document, for `pappers_extract` only
     * @param  ?string  $year  For `financial_report` and `afdcc_financial_report` only
     */
    public function __construct(
        protected readonly string $country_code,
        protected readonly string $company_number,
        protected readonly DocumentType|string $type = DocumentType::PappersExtract,
        protected readonly ?string $lang = null,
        protected readonly string|DateTimeInterface|null $fiscal_year_end_date = null,
        protected readonly ?string $year = null,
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
            'lang' => $this->lang,
            'fiscal_year_end_date' => $this->date($this->fiscal_year_end_date),
            'year' => $this->year,
        ]);
    }

    public function resolveEndpoint(): string
    {
        $type = $this->type instanceof DocumentType ? $this->type->value : $this->type;

        return '/company/'.rawurlencode(mb_strtoupper($this->country_code)).'/'.rawurlencode($this->company_number).'/document/'.rawurlencode($type);
    }
}
