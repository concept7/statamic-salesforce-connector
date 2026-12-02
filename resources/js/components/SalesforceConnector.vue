<script setup>
import { ConnectionList, ConnectionSummary } from '@statamic/cms';
import { Badge, Label } from '@statamic/cms/ui';

defineEmits(['update:modelValue']);

defineProps({
    form: Object,
    modelValue: { type: Array, default: () => [] },
    errors: { type: Object, default: () => ({}) },
    blueprint: Object,
    meta: { type: Object, default: () => ({}) },
    defaults: Object,
    labels: Object,
    summaryKey: String,
});
</script>

<template>
    <div>
        <Label :text="labels.heading" class="mb-2" />

        <ConnectionList
            :model-value="modelValue"
            :errors
            :defaults
            :blueprint
            :meta
            name="salesforce-connection"
            :add-label="labels.add"
            :description="labels.description"
            :delete-heading="labels.deleteHeading"
            :delete-description="labels.deleteDescription"
            :always-label="labels.always"
            :if-label="labels.if"
            @update:model-value="$emit('update:modelValue', $event)"
        >
            <template #header="{ item: connection, collapsed }">
                <Badge size="lg" pill color="white" class="gap-1 px-3 font-mono text-gray-950">
                    {{ connection[summaryKey] || labels.new }}
                </Badge>
                <ConnectionSummary
                    v-show="collapsed"
                    :conditions="connection.conditions"
                    :fallback="connection[summaryKey]"
                />
            </template>
        </ConnectionList>
    </div>
</template>
