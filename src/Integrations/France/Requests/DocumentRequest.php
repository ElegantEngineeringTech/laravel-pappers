<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\France\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Download a document or publication from the `document_id` returned in `documents` and `publications` of a company.
 * The file has the MIME type given by `type_mime`.
 *
 * @see https://www.pappers.fr/api/documentation/v3#tag/Document/operation/getDocumentParId_V3
 */
class DocumentRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        protected readonly string $document_id,
    ) {
        //
    }

    protected function defaultHeaders(): array
    {
        return [
            'Accept' => '*/*',
        ];
    }

    public function resolveEndpoint(): string
    {
        return '/document/'.rawurlencode($this->document_id);
    }
}
