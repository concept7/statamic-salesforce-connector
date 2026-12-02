<?php

namespace Concept7\StatamicSalesforceConnector\Http\Integrations\WebToLead;

use Saloon\Http\Connector;

class WebToLeadConnector extends Connector
{
    public function resolveBaseUrl(): string
    {
        return 'https://webto.salesforce.com';
    }

    /**
     * @return array<string, bool|int>
     */
    protected function defaultConfig(): array
    {
        return [
            'allow_redirects' => false,
            'connect_timeout' => 5,
            'timeout' => 30,
        ];
    }
}
