<?php

use Concept7\StatamicSalesforceConnector\FormConnectors\PardotConnector;
use Statamic\Facades\Form;

it('translates labels when Dutch was loaded before the addon booted', function (): void {
    $form = Form::make('contact');
    $form->save();

    expect((new PardotConnector)->forForm($form)->render()->toArray()['props']['labels']['add'])
        ->toBe('Koppeling toevoegen');
});
