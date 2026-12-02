<?php

use Concept7\StatamicSalesforceConnector\Http\Integrations\Pardot\FormHandlerResponse;
use Concept7\StatamicSalesforceConnector\Http\Integrations\Pardot\PardotConnector;
use Concept7\StatamicSalesforceConnector\Http\Integrations\Pardot\Requests\SubmitFormHandler;
use Concept7\StatamicSalesforceConnector\Http\Integrations\WebToLead\Requests\CreateLead;
use Concept7\StatamicSalesforceConnector\Http\Integrations\WebToLead\WebToLeadConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;

const HANDLER_URL = 'http://info.example.com/l/1050692/2024-01-30/2t8g';

function pardotResponse(MockResponse $mockResponse): Response
{
    return (new PardotConnector(HANDLER_URL))
        ->withMockClient(new MockClient([$mockResponse]))
        ->send(new SubmitFormHandler(['Achternaam' => 'Jansen']));
}

it('posts the Pardot fields as a form body to the exact handler url', function (): void {
    $response = (new PardotConnector(HANDLER_URL))
        ->withMockClient(new MockClient([MockResponse::make('ok')]))
        ->send(new SubmitFormHandler([
            'Achternaam' => 'Jansen',
            'E-mail' => 'jan@example.com',
        ]));

    $pendingRequest = $response->getPendingRequest();

    expect($pendingRequest->getMethod()->value)->toBe('POST')
        ->and($pendingRequest->getUrl())->toBe(HANDLER_URL)
        ->and($pendingRequest->query()->all())->toBe([])
        ->and($pendingRequest->body()->all())->toBe([
            'Achternaam' => 'Jansen',
            'E-mail' => 'jan@example.com',
        ]);
});

it('posts a Web-to-Lead with the organization id', function (): void {
    $response = (new WebToLeadConnector)
        ->withMockClient(new MockClient([MockResponse::make('')]))
        ->send(new CreateLead('00D5g000004XXXX', ['last_name' => 'Jansen'], null));

    $pendingRequest = $response->getPendingRequest();

    expect($pendingRequest->getMethod()->value)->toBe('POST')
        ->and($pendingRequest->getUrl())->toBe('https://webto.salesforce.com/servlet/servlet.WebToLead')
        ->and($pendingRequest->query()->all())->toBe(['encoding' => 'UTF-8'])
        ->and($pendingRequest->body()->all())->toBe([
            'oid' => '00D5g000004XXXX',
            'last_name' => 'Jansen',
        ]);
});

it('adds the debug fields when a debug e-mail is given', function (): void {
    $response = (new WebToLeadConnector)
        ->withMockClient(new MockClient([MockResponse::make('')]))
        ->send(new CreateLead('00D5g000004XXXX', ['last_name' => 'Jansen'], 'dev@example.com'));

    expect($response->getPendingRequest()->body()->all())->toMatchArray([
        'debug' => '1',
        'debugEmail' => 'dev@example.com',
    ]);
});

it('accepts a 200 without error text', function (): void {
    expect(FormHandlerResponse::rejected(pardotResponse(MockResponse::make('<html>Thanks</html>'))))->toBeFalse();
});

it('rejects a 200 with Pardot error text', function (string $body): void {
    expect(FormHandlerResponse::rejected(pardotResponse(MockResponse::make($body))))->toBeTrue();
})->with([
    'Please correct the following errors',
    'This field is required',
    'Dit is een verplicht veld',
]);

it('rejects a redirect', function (): void {
    expect(FormHandlerResponse::rejected(pardotResponse(MockResponse::make('', 302, ['Location' => 'https://example.com']))))->toBeTrue();
});
