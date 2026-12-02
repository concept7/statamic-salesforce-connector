<?php

use Concept7\StatamicSalesforceConnector\FieldValues;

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

it('resolves a mention as the Control Panel saves it, with spaces', function (): void {
    expect(FieldValues::resolve(leadSubmission(), [
        ['key' => 'Waar wilt u afspreken?', 'value' => '[[ locatie ]]'],
    ]))->toBe(['Waar wilt u afspreken?' => 'Showroom Steenwijk']);
});

it('sends a toggle as 1 or 0, not as translated text', function (): void {
    $submission = leadSubmission(['opt_in' => true, 'opt_out' => false]);

    expect(FieldValues::resolve($submission, [
        ['key' => 'Opt in', 'value' => '[[opt_in]]'],
        ['key' => 'Opt out', 'value' => '[[opt_out]]'],
    ]))->toBe(['Opt in' => '1', 'Opt out' => '0']);
});

it('does not break on a field holding a list of rows', function (): void {
    $submission = leadSubmission(['rows' => [['size' => 'L'], ['size' => 'XL']]]);

    expect(FieldValues::resolve($submission, [
        ['key' => 'Achternaam', 'value' => '[[name]]'],
    ]))->toBe(['Achternaam' => 'Jansen']);
});
