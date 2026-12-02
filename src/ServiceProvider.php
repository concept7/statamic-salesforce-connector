<?php

namespace Concept7\StatamicSalesforceConnector;

use Concept7\StatamicSalesforceConnector\FormConnectors\PardotConnector;
use Concept7\StatamicSalesforceConnector\FormConnectors\WebToLeadConnector;
use Statamic\Providers\AddonServiceProvider;

class ServiceProvider extends AddonServiceProvider
{
    protected $formConnectors = [
        PardotConnector::class,
        WebToLeadConnector::class,
    ];

    protected $vite = [
        'input' => [
            'resources/js/cp.js',
        ],
        'publicDirectory' => 'resources/dist',
        'hotFile' => __DIR__.'/../resources/dist/hot',
    ];

    public function register(): void
    {
        parent::register();

        $this->loadJsonTranslationsFrom(__DIR__.'/../lang');
    }
}
