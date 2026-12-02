<?php

namespace Concept7\StatamicSalesforceConnector\Http\Integrations\Pardot;

use Illuminate\Support\Str;
use Saloon\Http\Response;

class FormHandlerResponse
{
    /**
     * Text Pardot puts in the body when it rejects a submission. A rejection comes back as a 200,
     * so the status code alone cannot detect one. The Dutch text covers localised error pages.
     *
     * @var list<string>
     */
    private const array ERROR_MARKERS = [
        'Please correct the following errors',
        'This field is required',
        'verplicht veld',
    ];

    /**
     * Whether Pardot did not accept the submission.
     *
     * A redirect counts as a rejection. With no success or error location set on the handler,
     * a 3xx only happens for a wrong url; with an error location set, a rejection redirects too.
     */
    public static function rejected(Response $response): bool
    {
        return $response->redirect()
            || Str::contains($response->body(), self::ERROR_MARKERS);
    }
}
