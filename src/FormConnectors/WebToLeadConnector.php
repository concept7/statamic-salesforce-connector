<?php

namespace Concept7\StatamicSalesforceConnector\FormConnectors;

use Concept7\StatamicSalesforceConnector\Jobs\SendToWebToLead;
use Statamic\Contracts\Forms\Submission;

class WebToLeadConnector extends FieldMappingConnector
{
    protected static $title = 'Salesforce Web-to-Lead';

    protected $icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M7 18a4 4 0 0 1-.6-7.96A6 6 0 0 1 18 9a4.5 4.5 0 0 1-.5 9H7Z"/><circle cx="12" cy="12.5" r="1.5"/><path d="M9.5 16.5a2.5 2.5 0 0 1 5 0"/></svg>';

    public function description(): ?string
    {
        return __('Create a Lead in Salesforce for each submission.');
    }

    protected function job(Submission $submission, array $connection): ?object
    {
        return new SendToWebToLead($submission, $connection);
    }

    protected function summaryKey(): string
    {
        return 'organization_id';
    }

    protected function settingsFields(): array
    {
        return [
            [
                'handle' => 'organization_id',
                'field' => [
                    'type' => 'text',
                    'display' => __('Organization ID (oid)'),
                    'instructions' => __('Found in Salesforce under Setup › Company Information › Salesforce.com Organization ID.'),
                    'validate' => ['required'],
                ],
            ],
            [
                'handle' => 'debug_email',
                'field' => [
                    'type' => 'text',
                    'input_type' => 'email',
                    'display' => __('Debug e-mail'),
                    'instructions' => __('When filled, Salesforce mails the result of every submission to this address. Leave empty in production.'),
                    'validate' => [
                        'nullable',
                        'email',
                    ],
                ],
            ],
        ];
    }
}
