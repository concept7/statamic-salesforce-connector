<?php

namespace Concept7\StatamicSalesforceConnector\Jobs;

use Concept7\StatamicSalesforceConnector\FieldValues;
use Concept7\StatamicSalesforceConnector\Http\Integrations\WebToLead\Requests\CreateLead;
use Concept7\StatamicSalesforceConnector\Http\Integrations\WebToLead\WebToLeadConnector;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Statamic\Contracts\Forms\Submission;

class SendToWebToLead implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, LogsDelivery, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @param  array{id: string, organization_id: string, debug_email?: ?string, fields?: list<array{key: string, value?: ?string}>}  $config
     */
    public function __construct(
        public Submission $submission,
        public array $config,
    ) {}

    /**
     * Post the submission as a Web-to-Lead. Salesforce answers 200 even for a lead it drops, so
     * only a failed response is detectable; it throws, and the queue tries again.
     */
    public function handle(): void
    {
        $submission = $this->submission->form()->submission($this->submission->id()) ?? $this->submission;

        $response = (new WebToLeadConnector)
            ->send(new CreateLead(
                (string) data_get($this->config, 'organization_id'),
                FieldValues::resolve($submission, data_get($this->config, 'fields', [])),
                data_get($this->config, 'debug_email'),
            ));

        $this->throwWhenFailed($response);
    }

    protected function connectorHandle(): string
    {
        return 'web_to_lead';
    }
}
