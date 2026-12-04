<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\International\Requests;

use Elegantly\Pappers\Integrations\Concerns\FormatsParameters;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Establishments of a company, paginated.
 *
 * @see https://www.pappers.in/api/documentation/v3#tag/Company/operation/getCompanyEstablishmentsV3
 */
class CompanyEstablishmentsRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  ?string  $number  Filter by establishment number
     * @param  ?string  $status  `active` or `inactive`
     */
    public function __construct(
        protected readonly string $country_code,
        protected readonly string $company_number,
        protected readonly ?int $page = null,
        protected readonly ?int $per_page = null,
        protected readonly ?string $number = null,
        protected readonly ?string $status = null,
        protected readonly ?string $lang = null,
    ) {
        //
    }

    protected function defaultQuery(): array
    {
        return $this->withoutBlankValues([
            'page' => $this->page,
            'per_page' => $this->per_page,
            'number' => $this->number,
            'status' => $this->status,
            'lang' => $this->lang,
        ]);
    }

    public function resolveEndpoint(): string
    {
        return '/company/'.rawurlencode(mb_strtoupper($this->country_code)).'/'.rawurlencode($this->company_number).'/establishments';
    }
}
