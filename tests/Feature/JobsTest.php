<?php

use Concept7\StatamicSalesforceConnector\Http\Integrations\Pardot\PardotConnector;
use Concept7\StatamicSalesforceConnector\Http\Integrations\WebToLead\WebToLeadConnector;
use Concept7\StatamicSalesforceConnector\Jobs\SendToPardot;
use Concept7\StatamicSalesforceConnector\Jobs\SendToWebToLead;
use Illuminate\Support\Facades\Log;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

beforeEach(function (): void {
    Log::spy();
});

afterEach(function (): void {
    MockClient::destroyGlobal();
});

function pardotJob(): SendToPardot
{
    return new SendToPardot(leadSubmission(), [
        'id' => 'pd3k8w1q',
        'url' => 'http://info.example.com/l/1/2t8g',
        'fields' => [
            ['key' => 'Achternaam', 'value' => '[[name]]'],
        ],
    ]);
}

function webToLeadJob(): SendToWebToLead
{
    return new SendToWebToLead(leadSubmission(), [
        'id' => 'wl5m2x7c',
        'organization_id' => '00D5g000004XXXX',
        'debug_email' => null,
        'fields' => [
            ['key' => 'last_name', 'value' => '[[name]]'],
        ],
    ]);
}

function assertLoggedWithoutValues(int $status): void
{
    Log::shouldHaveReceived('error')
        ->once()
        ->withArgs(fn (string $message, array $context): bool => $context === [
            'form' => 'lead',
            'connector' => 'pardot',
            'status' => $status,
        ] && ! str_contains($message.json_encode($context), 'Jansen'));
}

it('posts the resolved fields to the handler', function (): void {
    $mockClient = MockClient::global([PardotConnector::class => MockResponse::make('<html>Thanks</html>')]);

    pardotJob()->handle();

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUrl() === 'http://info.example.com/l/1/2t8g'
        && $response->getPendingRequest()->body()->all() === ['Achternaam' => 'Jansen']);
    Log::shouldNotHaveReceived('error');
});

it('logs a rejected Pardot post without values and does not retry', function (): void {
    MockClient::global([PardotConnector::class => MockResponse::make('Jansen: This field is required')]);

    pardotJob()->handle();

    assertLoggedWithoutValues(200);
});

it('throws on a server error so the queue retries', function (): void {
    MockClient::global([PardotConnector::class => MockResponse::make('', 503)]);

    pardotJob()->handle();
})->throws(RequestException::class);

it('logs when all tries fail', function (): void {
    MockClient::global([PardotConnector::class => MockResponse::make('', 503)]);

    $job = pardotJob();

    try {
        $job->handle();
    } catch (RequestException $exception) {
        $job->failed($exception);
    }

    assertLoggedWithoutValues(503);
});

it('retries three times with backoff', function (): void {
    expect(pardotJob()->tries)->toBe(3)
        ->and(pardotJob()->backoff())->toBe([10, 60, 300])
        ->and(webToLeadJob()->tries)->toBe(3);
});

it('sends the Web-to-Lead post and accepts any 2xx', function (): void {
    $mockClient = MockClient::global([WebToLeadConnector::class => MockResponse::make('')]);

    webToLeadJob()->handle();

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->body()->all() === [
        'oid' => '00D5g000004XXXX',
        'last_name' => 'Jansen',
    ]);
    Log::shouldNotHaveReceived('error');
});

it('throws on a failed Web-to-Lead post', function (): void {
    MockClient::global([WebToLeadConnector::class => MockResponse::make('', 500)]);

    webToLeadJob()->handle();
})->throws(RequestException::class);

it('logs where Pardot redirected to, without the query', function (): void {
    MockClient::global([PardotConnector::class => MockResponse::make('', 301, ['Location' => 'https://info.example.com/l/1/2t8g?email=jan@example.com'])]);

    pardotJob()->handle();

    Log::shouldHaveReceived('error')
        ->once()
        ->withArgs(fn (string $message, array $context): bool => $message === 'Salesforce connector: Pardot redirected the submission'
            && $context === [
                'form' => 'lead',
                'connector' => 'pardot',
                'status' => 301,
                'location' => 'https://info.example.com/l/1/2t8g',
            ]);
});

it('keeps the response body out of the exception', function (): void {
    MockClient::global([PardotConnector::class => MockResponse::make('Error for Jansen', 503)]);

    try {
        pardotJob()->handle();
    } catch (RequestException $exception) {
        expect($exception->getMessage())->not->toContain('Jansen')
            ->and($exception->getMessage())->toContain('503');

        return;
    }

    test()->fail('No exception was thrown.');
});
