<?php

use Concept7\StatamicSalesforceConnector\FormConnectors\PardotConnector;
use Concept7\StatamicSalesforceConnector\FormConnectors\WebToLeadConnector;
use Concept7\StatamicSalesforceConnector\Jobs\SendToPardot;
use Concept7\StatamicSalesforceConnector\Jobs\SendToWebToLead;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Validator;
use Statamic\Contracts\Forms\Form as FormContract;
use Statamic\Facades\Form;

function salesforceForm(array $connections): FormContract
{
    $form = Form::make('contact')
        ->honeypot('winnie')
        ->formFields([
            'fields' => [
                ['handle' => 'name', 'field' => ['type' => 'text']],
                ['handle' => 'email', 'field' => ['type' => 'text']],
            ],
        ])
        ->connections($connections);

    $form->save();

    return $form;
}

function pardotConnection(array $overrides = []): array
{
    return [
        'id' => 'pd3k8w1q',
        'url' => 'http://info.example.com/l/1/2t8g',
        'fields' => [
            ['key' => 'Achternaam', 'value' => '[[name]]'],
        ],
        ...$overrides,
    ];
}

function submitSalesforceForm(): void
{
    test()->post(route('statamic.forms.submit', 'contact'), [
        'name' => 'Jansen',
        'email' => 'jan@example.com',
    ]);
}

it('registers both connectors under their handles', function (): void {
    expect(PardotConnector::handle())->toBe('pardot')
        ->and(WebToLeadConnector::handle())->toBe('web_to_lead')
        ->and(PardotConnector::title())->toBe('Pardot')
        ->and(WebToLeadConnector::title())->toBe('Salesforce Web-to-Lead');
});

it('rejects a field row without a Salesforce field', function (): void {
    $rules = (new PardotConnector)
        ->forForm(salesforceForm(['pardot' => [pardotConnection()]]))
        ->rules();

    $connections = [
        pardotConnection([
            'fields' => [
                ['key' => '', 'value' => '[[name]]'],
            ],
        ]),
    ];

    expect(Validator::make($connections, $rules)->errors()->keys())->toContain('0.fields.0.key');
});

it('requires a valid form handler url', function (): void {
    $rules = (new PardotConnector)
        ->forForm(salesforceForm(['pardot' => [pardotConnection()]]))
        ->rules();

    expect(Validator::make([pardotConnection(['url' => 'not a url'])], $rules)->errors()->keys())->toContain('0.url');
});

it('requires an organization id and a valid debug e-mail', function (): void {
    $rules = (new WebToLeadConnector)
        ->forForm(salesforceForm([]))
        ->rules();

    $connections = [
        [
            'id' => 'wl5m2x7c',
            'organization_id' => '',
            'debug_email' => 'not an e-mail',
            'fields' => [],
        ],
    ];

    expect(Validator::make($connections, $rules)->errors()->keys())
        ->toContain('0.organization_id')
        ->toContain('0.debug_email');
});

it('gives field rows without an id the same id in values and meta', function (): void {
    $connector = (new PardotConnector)->forForm(salesforceForm(['pardot' => [pardotConnection()]]));

    $valueRowIds = collect($connector->preProcess($connector->connections())[0]['fields'])->pluck('_id');
    $metaRowIds = array_keys($connector->render()->toArray()['props']['meta']['pd3k8w1q']['fields']['existing']);

    expect($valueRowIds->all())->toBe($metaRowIds);
});

it('queues the Pardot job after a submit', function (): void {
    Queue::fake();
    salesforceForm(['pardot' => [pardotConnection()]]);

    submitSalesforceForm();

    Queue::assertPushed(SendToPardot::class, fn (SendToPardot $job): bool => $job->config['url'] === 'http://info.example.com/l/1/2t8g');
});

it('queues the Web-to-Lead job after a submit', function (): void {
    Queue::fake();
    salesforceForm([
        'web_to_lead' => [
            [
                'id' => 'wl5m2x7c',
                'organization_id' => '00D5g000004XXXX',
                'fields' => [
                    ['key' => 'last_name', 'value' => '[[name]]'],
                ],
            ],
        ],
    ]);

    submitSalesforceForm();

    Queue::assertPushed(SendToWebToLead::class);
});

it('skips disabled and condition-failing connections', function (): void {
    Queue::fake();
    salesforceForm([
        'pardot' => [
            pardotConnection(['enabled' => false]),
            pardotConnection([
                'id' => 'cond1234',
                'conditions' => [
                    [
                        'field' => 'email',
                        'operator' => 'equals',
                        'value' => 'other@example.com',
                    ],
                ],
            ]),
        ],
    ]);

    submitSalesforceForm();

    Queue::assertNotPushed(SendToPardot::class);
});
