<?php

namespace Concept7\StatamicSalesforceConnector\Jobs;

use Illuminate\Support\Facades\Log;
use Saloon\Exceptions\Request\RequestException;
use Throwable;

trait LogsDelivery
{
    /**
     * Called by the queue once every try has failed, so a lead that never arrived leaves a trace.
     */
    public function failed(Throwable $exception): void
    {
        $this->logUndelivered(
            'Salesforce connector: the submission could not be delivered',
            $exception instanceof RequestException ? $exception->getResponse()->status() : null,
        );
    }

    /**
     * Log a lead that did not arrive. Field values are never logged: they hold personal data.
     */
    protected function logUndelivered(string $message, ?int $status): void
    {
        Log::error($message, [
            'form' => $this->submission->form()->handle(),
            'connector' => $this->connectorHandle(),
            'status' => $status,
        ]);
    }

    abstract protected function connectorHandle(): string;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }
}
