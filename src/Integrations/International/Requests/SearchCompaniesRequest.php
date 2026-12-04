<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\International\Requests;

use DateTimeInterface;
use Elegantly\Pappers\Integrations\International\Requests\Concerns\FormatsParameters;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Search companies in one or several countries. Supports offset (`page`) and cursor (`cursor`) pagination.
 *
 * @see https://www.pappers.in/api/documentation/v3#tag/Search/operation/searchV3
 */
class SearchCompaniesRequest extends Request
{
    use FormatsParameters;

    protected Method $method = Method::GET;

    /**
     * @param  string|array<array-key, string>  $country_codes
     * @param  string|array<array-key, string>  $activity_code
     * @param  string|array<array-key, string>  $postal_code
     * @param  ?string  $status  `active` or `inactive`
     * @param  ?string  $cursor  The `next_cursor` of the previous response
     * @param  string|array<array-key, string>  $activity_classification
     * @param  string|array<array-key, string>  $nace_activity_classification
     */
    public function __construct(
        protected readonly string|array $country_codes,
        protected readonly ?string $q = null,
        protected readonly ?string $lang = null,
        protected readonly ?int $page = null,
        protected readonly ?int $per_page = null,
        protected readonly ?string $cursor = null,
        protected readonly ?int $per_cursor = null,
        protected readonly ?string $status = null,
        protected readonly string|array $activity_code = [],
        protected readonly string|array $postal_code = [],
        protected readonly ?string $city = null,
        protected readonly string|DateTimeInterface|null $creation_date_min = null,
        protected readonly string|DateTimeInterface|null $creation_date_max = null,
        protected readonly string|array $activity_classification = [],
        protected readonly string|array $nace_activity_classification = [],
    ) {
        //
    }

    protected function defaultQuery(): array
    {
        return $this->withoutBlankValues([
            'q' => $this->q,
            'country_codes' => mb_strtoupper($this->list($this->country_codes)),
            'lang' => $this->lang,
            'page' => $this->page,
            'per_page' => $this->per_page,
            'cursor' => $this->cursor,
            'per_cursor' => $this->per_cursor,
            'status' => $this->status,
            'activity_code' => $this->list($this->activity_code),
            'postal_code' => $this->list($this->postal_code),
            'city' => $this->city,
            'creation_date_min' => $this->date($this->creation_date_min),
            'creation_date_max' => $this->date($this->creation_date_max),
            'activity_classification' => $this->list($this->activity_classification),
            'nace_activity_classification' => $this->list($this->nace_activity_classification),
        ]);
    }

    public function resolveEndpoint(): string
    {
        return '/search/companies';
    }
}
