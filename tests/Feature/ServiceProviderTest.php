<?php

use Concept7\StatamicSalesforceConnector\ServiceProvider;

it('boots the addon', function (): void {
    expect(app()->getProviders(ServiceProvider::class))->not->toBeEmpty();
});
