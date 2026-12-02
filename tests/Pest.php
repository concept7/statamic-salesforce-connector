<?php

use Statamic\Contracts\Forms\Submission;
use Statamic\Facades\Form;
use Tests\DutchTestCase;
use Tests\TestCase;

uses(TestCase::class)->in('Feature');
uses(DutchTestCase::class)->in('Locale');

function leadSubmission(array $data = []): Submission
{
    $form = Form::make('lead')
        ->title('Lead')
        ->formFields([
            'fields' => [
                ['handle' => 'name', 'field' => ['type' => 'text']],
                ['handle' => 'address', 'field' => ['type' => 'text']],
                ['handle' => 'house_number', 'field' => ['type' => 'text']],
                ['handle' => 'addition', 'field' => ['type' => 'text']],
                [
                    'handle' => 'locatie',
                    'field' => [
                        'type' => 'select',
                        'options' => [
                            ['key' => 'Showroom Steenwijk', 'value' => 'Steenwijk'],
                        ],
                    ],
                ],
                ['handle' => 'opt_in', 'field' => ['type' => 'toggle']],
                ['handle' => 'opt_out', 'field' => ['type' => 'toggle']],
                [
                    'handle' => 'interests',
                    'field' => [
                        'type' => 'checkboxes',
                        'options' => [
                            ['key' => 'a', 'value' => 'Option A'],
                            ['key' => 'b', 'value' => 'Option B'],
                        ],
                    ],
                ],
            ],
        ]);

    $form->save();

    return $form->makeSubmission()->data([
        'name' => 'Jansen',
        'address' => 'Keizersgracht',
        'house_number' => '10',
        'addition' => null,
        'locatie' => 'Showroom Steenwijk',
        'interests' => ['a', 'b'],
        ...$data,
    ]);
}
