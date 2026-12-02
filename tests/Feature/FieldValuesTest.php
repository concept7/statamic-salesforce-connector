<?php

use Concept7\StatamicSalesforceConnector\FieldValues;
use Statamic\Contracts\Forms\Submission;
use Statamic\Facades\Form;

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

it('resolves a mention to the stored value', function (): void {
    expect(FieldValues::resolve(leadSubmission(), [
        ['key' => 'Achternaam', 'value' => '[[name]]'],
    ]))->toBe(['Achternaam' => 'Jansen']);
});

it('sends the option key, not the label', function (): void {
    expect(FieldValues::resolve(leadSubmission(), [
        ['key' => 'Waar wilt u afspreken?', 'value' => '[[locatie]]'],
    ]))->toBe(['Waar wilt u afspreken?' => 'Showroom Steenwijk']);
});

it('joins several values with a semicolon', function (): void {
    expect(FieldValues::resolve(leadSubmission(), [
        ['key' => 'Interests', 'value' => '[[interests]]'],
    ]))->toBe(['Interests' => 'a;b']);
});

it('mixes mentions and text and trims the result', function (): void {
    expect(FieldValues::resolve(leadSubmission(), [
        ['key' => 'Adres', 'value' => '[[address]] [[house_number]][[addition]]'],
    ]))->toBe(['Adres' => 'Keizersgracht 10']);
});

it('leaves out empty values', function (): void {
    expect(FieldValues::resolve(leadSubmission(['name' => '']), [
        ['key' => 'Achternaam', 'value' => '[[name]]'],
        ['key' => 'Toevoeging', 'value' => '[[addition]]'],
        ['key' => 'Leeg'],
    ]))->toBe([]);
});

it('keeps fixed text', function (): void {
    expect(FieldValues::resolve(leadSubmission(), [
        ['key' => 'lead_source', 'value' => 'Website'],
    ]))->toBe(['lead_source' => 'Website']);
});

it('resolves system mentions', function (): void {
    expect(FieldValues::resolve(leadSubmission(), [
        ['key' => 'Form', 'value' => '[[form.title]]'],
    ]))->toBe(['Form' => 'Lead']);
});
