<?php

namespace Concept7\StatamicSalesforceConnector\FormConnectors;

use Facades\Statamic\Fieldtypes\RowId;
use Statamic\Facades\Blueprint;
use Statamic\Fields\Blueprint as BlueprintContract;
use Statamic\Fields\Fields;
use Statamic\Forms\Connectors\Connector;
use Statamic\Support\VueComponent;

abstract class FieldMappingConnector extends Connector
{
    protected $developer = 'Concept7';

    /**
     * The settings fields shown above the field grid.
     *
     * @return list<array{handle: string, field: array<string, string|bool|list<string>>}>
     */
    abstract protected function settingsFields(): array;

    /**
     * The setting shown in the header of a collapsed connection.
     */
    abstract protected function summaryKey(): string;

    /**
     * Grid sub-field rules are not derived from the blueprint, so the Salesforce field is enforced here.
     *
     * @return array<string, list<string>>
     */
    protected function connectionRules(): array
    {
        return [
            'fields.*.key' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * Values and meta are pre-processed separately. A field row saved without an id (written by
     * hand or in code) would get a different random id in each, and its value would then render
     * empty, so such rows get an id derived from their position first.
     *
     * @param  array<string, list<array<string, string|null>>|bool|string|null>  $connection
     */
    protected function connectionFields(array $connection): Fields
    {
        $rowIdHandle = RowId::handle();

        $connection['fields'] = collect(data_get($connection, 'fields', []))
            ->map(fn (array $row, int $index): array => [
                $rowIdHandle => "row{$index}",
                ...$row,
            ])
            ->all();

        return parent::connectionFields($connection);
    }

    public function render(): VueComponent
    {
        return VueComponent::render('salesforce-connector', [
            ...$this->blueprintProps(),
            'summaryKey' => $this->summaryKey(),
            'labels' => [
                'heading' => static::title(),
                'description' => $this->description(),
                'add' => __('Add connection'),
                'always' => __('Always send'),
                'if' => __('Send if…'),
                'deleteHeading' => __('Delete connection'),
                'deleteDescription' => __('Are you sure you want to delete this connection?'),
                'new' => __('New connection'),
            ],
        ]);
    }

    public function blueprint(): BlueprintContract
    {
        return Blueprint::make()->setContents([
            'tabs' => [
                'main' => [
                    'sections' => [
                        [
                            'fields' => [
                                ...$this->settingsFields(),
                                [
                                    'handle' => 'fields',
                                    'field' => [
                                        'type' => 'grid',
                                        'mode' => 'table',
                                        'display' => __('Fields'),
                                        'instructions' => __('The Salesforce field name and the value to send. Type @ to insert a form field. Empty values are not sent.'),
                                        'add_row' => __('Add field'),
                                        'fields' => [
                                            [
                                                'handle' => 'key',
                                                'field' => [
                                                    'width' => 40,
                                                    'type' => 'text',
                                                    'display' => __('Salesforce field'),
                                                    'validate' => ['required'],
                                                ],
                                            ],
                                            [
                                                'handle' => 'value',
                                                'field' => [
                                                    'width' => 60,
                                                    'type' => 'autocomplete_editor',
                                                    'display' => __('Value'),
                                                    'markdown' => false,
                                                    'options' => $this->mentionOptions(),
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }
}
