<?php

namespace Concept7\StatamicSalesforceConnector;

use Illuminate\Support\Arr;
use Statamic\Contracts\Forms\Submission;
use Statamic\Forms\SubmissionMentions;

class FieldValues
{
    /**
     * Resolve the field rows of a connection into the values Salesforce receives.
     *
     * Mentions resolve against the stored submission data, so a select sends its option key
     * rather than its label, which is what CRM picklists match on. Several values are joined
     * with a semicolon, the Salesforce multi-select format, and a toggle sends 1 or 0. Each value is trimmed, and empty
     * values are left out, so a blank can never overwrite data Salesforce already holds.
     *
     * @param  list<array{key: string, value?: ?string}>  $fields
     * @return array<string, string>
     */
    public static function resolve(Submission $submission, array $fields): array
    {
        $storedValues = collect($submission->data())
            ->map(fn (string|int|float|bool|array|null $value): string|int|float|null => match (true) {
                is_bool($value) => $value ? '1' : '0',
                is_array($value) => implode(';', Arr::flatten($value)),
                default => $value,
            })
            ->all();

        $values = [];

        foreach ($fields as $field) {
            $value = trim(SubmissionMentions::replace(
                $submission,
                (string) data_get($field, 'value'),
                submissionData: $storedValues,
            ));

            if (blank($value)) {
                continue;
            }

            $values[(string) data_get($field, 'key')] = $value;
        }

        return $values;
    }
}
