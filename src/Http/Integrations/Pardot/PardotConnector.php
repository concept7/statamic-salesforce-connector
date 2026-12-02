<?php

namespace Concept7\StatamicSalesforceConnector\Http\Integrations\Pardot;

use Saloon\Http\Connector;

class PardotConnector extends Connector
{
    /**
     * Every Pardot connection posts to its own form handler, so the url is passed in rather than read from config.
     */
    public function __construct(private readonly string $handlerUrl) {}

    public function resolveBaseUrl(): string
    {
        return $this->handlerUrl;
    }

    /**
     * Redirects are not followed: a 3xx is reported as it is, so it cannot be mistaken for an accepted submission.
     *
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
