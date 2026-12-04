<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\International\Requests;

use Elegantly\Pappers\Integrations\Concerns\FormatsParameters;
use Elegantly\Pappers\Integrations\International\Enums\CompanyField;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Current officers of a company, paginated.
 *
 * @see https://www.pappers.in/api/documentation/v3#tag/Company/operation/getCompanyOfficersV3
 */
class CompanyOfficersRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  array<array-key, string|CompanyField>  $additional_fields  Only `sanctions` and `politically_exposed_person`
     */
    public function __construct(
        protected readonly string $country_code,
        protected readonly string $company_number,
        protected readonly ?int $page = null,
        protected readonly ?int $per_page = null,
        protected readonly array $additional_fields = [],
    ) {
        //
    }

    protected function defaultQuery(): array
    {
        return $this->withoutBlankValues([
            'page' => $this->page,
            'per_page' => $this->per_page,
            'additional_fields' => $this->list($this->additional_fields),
        ]);
    }

    public function resolveEndpoint(): string
    {
        return '/company/'.rawurlencode(mb_strtoupper($this->country_code)).'/'.rawurlencode($this->company_number).'/officers';
    }
}
