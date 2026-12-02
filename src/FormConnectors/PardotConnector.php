<?php

namespace Concept7\StatamicSalesforceConnector\FormConnectors;

use Concept7\StatamicSalesforceConnector\Jobs\SendToPardot;
use Statamic\Contracts\Forms\Submission;

class PardotConnector extends FieldMappingConnector
{
    protected static $title = 'Pardot';

    protected $icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M7 18a4 4 0 0 1-.6-7.96A6 6 0 0 1 18 9a4.5 4.5 0 0 1-.5 9H7Z"/><path d="m10 13.5 2-2 2 2M12 11.5V16"/></svg>';

    public function description(): ?string
    {
        return __('Send each submission to a Pardot form handler.');
    }

    protected function job(Submission $submission, array $connection): ?object
    {
        return new SendToPardot($submission, $connection);
    }

    protected function summaryKey(): string
    {
        return 'url';
    }

    protected function settingsFields(): array
    {
        return [
            [
                'handle' => 'url',
                'field' => [
                    'type' => 'text',
                    'display' => __('Form handler URL'),
                    'instructions' => __('Found in Pardot under Marketing › Forms › Form Handlers. Leave the handler\'s success and error locations empty, so a rejected submission can be detected.'),
                    'validate' => [
                        'required',
                        'url',
                    ],
                ],
            ],
        ];
    }
}
