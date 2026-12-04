<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\International\Requests;

use Elegantly\Pappers\Integrations\Concerns\FormatsParameters;
use Elegantly\Pappers\Integrations\International\Enums\CompanyField;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * @see https://www.pappers.in/api/documentation/v3#tag/Company/operation/getCompanyV3
 */
class CompanyRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  array<array-key, string|CompanyField>  $additional_fields
     * @param  string|array<array-key, string>  $activity_classification  `all` or local classifications, such as `naf_2025`
     * @param  string|array<array-key, string>  $nace_activity_classification  `all` or NACE classifications, such as `nace_rev_2_1`
     */
    public function __construct(
        protected readonly string $country_code,
        protected readonly string $company_number,
        protected readonly array $additional_fields = [],
        protected readonly ?string $lang = null,
        protected readonly string|array $activity_classification = [],
        protected readonly string|array $nace_activity_classification = [],
    ) {
        //
    }

    protected function defaultQuery(): array
    {
        return $this->withoutBlankValues([
            'lang' => $this->lang,
            'additional_fields' => $this->list($this->additional_fields),
            'activity_classification' => $this->list($this->activity_classification),
            'nace_activity_classification' => $this->list($this->nace_activity_classification),
        ]);
    }

    public function resolveEndpoint(): string
    {
        return '/company/'.rawurlencode(mb_strtoupper($this->country_code)).'/'.rawurlencode($this->company_number);
    }
}
