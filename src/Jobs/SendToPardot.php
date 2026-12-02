<?php

namespace Concept7\StatamicSalesforceConnector\Jobs;

use Concept7\StatamicSalesforceConnector\FieldValues;
use Concept7\StatamicSalesforceConnector\Http\Integrations\Pardot\FormHandlerResponse;
use Concept7\StatamicSalesforceConnector\Http\Integrations\Pardot\PardotConnector;
use Concept7\StatamicSalesforceConnector\Http\Integrations\Pardot\Requests\SubmitFormHandler;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Statamic\Contracts\Forms\Submission;

class SendToPardot implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, LogsDelivery, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @param  array{id: string, url: string, fields?: list<array{key: string, value?: ?string}>}  $config
     */
    public function __construct(
        public Submission $submission,
        public array $config,
    ) {}

    /**
     * Post the submission to the form handler.
     *
     * A server or connection error throws, so the queue tries again. A rejection is logged and
     * not retried: Pardot would reject the same data again. A redirect is logged with its target,
     * without the query, so a success or error location or an https redirect can be told apart.
     */
    public function handle(): void
    {
        $submission = $this->submission->form()->submission($this->submission->id()) ?? $this->submission;

        $response = (new PardotConnector((string) data_get($this->config, 'url')))
            ->send(new SubmitFormHandler(FieldValues::resolve($submission, data_get($this->config, 'fields', []))));

        $this->throwWhenFailed($response);

        if ($response->redirect()) {
            $location = (string) $response->header('Location');

            $this->logUndelivered('Salesforce connector: Pardot redirected the submission', $response->status(), [
                'location' => Str::before($location, '?'),
            ]);

            return;
        }

        if (FormHandlerResponse::rejected($response)) {
            $this->logUndelivered('Salesforce connector: Pardot rejected the submission', $response->status());
        }
    }

    protected function connectorHandle(): string
    {
        return 'pardot';
    }
}
