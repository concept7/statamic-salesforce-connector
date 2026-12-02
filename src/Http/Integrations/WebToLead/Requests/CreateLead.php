<?php

namespace Concept7\StatamicSalesforceConnector\Http\Integrations\WebToLead\Requests;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasFormBody;

class CreateLead extends Request implements HasBody
{
    use HasFormBody;

    protected Method $method = Method::POST;

    /**
     * @param  array<string, string>  $fields
     */
    public function __construct(
        private readonly string $organizationId,
        private readonly array $fields,
        private readonly ?string $debugEmail,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/servlet/servlet.WebToLead';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultQuery(): array
    {
        return [
            'encoding' => 'UTF-8',
        ];
    }

    /**
     * When a debug e-mail is set, Salesforce mails the outcome of each post to it.
     *
     * @return array<string, string>
     */
    protected function defaultBody(): array
    {
        $body = [
            'oid' => $this->organizationId,
            ...$this->fields,
        ];

        if (filled($this->debugEmail)) {
            $body['debug'] = '1';
            $body['debugEmail'] = $this->debugEmail;
        }

        return $body;
    }
}
