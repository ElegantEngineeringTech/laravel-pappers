<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\International\Requests;

use Elegantly\Pappers\Integrations\International\Requests\Concerns\FormatsParameters;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Autocomplete from the beginning of a company name or number.
 *
 * @see https://www.pappers.in/api/documentation/v3#tag/Suggest/operation/suggestV3
 */
class SuggestCompaniesRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  string|array<array-key, string>  $country_codes
     * @param  ?string  $target  `name` (default) or `number`
     */
    public function __construct(
        protected readonly string $q,
        protected readonly string|array $country_codes,
        protected readonly ?string $lang = null,
        protected readonly ?int $limit = null,
        protected readonly ?string $target = null,
    ) {
        //
    }

    protected function defaultQuery(): array
    {
        return $this->withoutBlankValues([
            'q' => $this->q,
            'country_codes' => mb_strtoupper($this->list($this->country_codes)),
            'lang' => $this->lang,
            'limit' => $this->limit,
            'target' => $this->target,
        ]);
    }

    public function resolveEndpoint(): string
    {
        return '/suggest/companies';
    }
}
