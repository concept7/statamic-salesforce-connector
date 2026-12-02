import SalesforceConnector from './components/SalesforceConnector.vue';

Statamic.booting(() => {
    Statamic.$components.register('salesforce-connector', SalesforceConnector);
});
