<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Badge, Icon, Subheading } from '@ui';
import FieldNumber from '@/components/forms/FieldNumber.vue';
import { categories, categoryColorClasses } from '@/components/forms/builder/categories';
import { operatorLabel } from '@/components/forms/logic/operatorLabels';
import { valueLabel } from '@/components/field-conditions/valueOptions';
import { __ } from '@/bootstrap/globals';

type Condition = {
    field: string | null;
    operator: string;
    value: unknown;
    join?: 'and' | 'or';
};

type SuggestableField = {
    handle: string;
    icon?: string;
    category?: string;
    config?: { display?: string };
};

enum PartType {
    Join = 'join',
    Field = 'field',
    Operator = 'operator',
    Value = 'value',
}

type SummaryPart = {
    type: PartType;
    text: string;
    field?: ReturnType<typeof fieldBadge>;
};

const props = withDefaults(defineProps<{
    conditions?: Condition[];
    fallback?: string | null;
}>(), {
    conditions: () => [],
    fallback: null,
});

const suggestableFields = (usePage().props.suggestableFields ?? []) as SuggestableField[];

const findField = (handle: string): SuggestableField | undefined => suggestableFields.find((field) => field.handle === handle);
const fieldDisplay = (handle: string): string => __(findField(handle)?.config?.display) || handle;

const fieldIconClass = (field?: SuggestableField): string => {
    const color = categories[field?.category]?.color || 'gray';

    return categoryColorClasses[color]?.icon || 'text-gray-600 dark:text-gray-400';
};

const completeConditions = computed(() => props.conditions.filter((condition) => condition.field));

const fieldBadge = (handle: string) => {
    const field = findField(handle);

    return {
        handle,
        display: fieldDisplay(handle),
        icon: field?.icon || 'generic-field',
        iconClass: fieldIconClass(field),
    };
};

const firstField = computed(() => {
    const handle = completeConditions.value[0]?.field;

    return handle ? fieldBadge(handle) : null;
});

const hasValue = (condition: Condition): boolean => condition.value !== null && condition.value !== undefined && condition.value !== '';
const displayValue = (condition: Condition): string => valueLabel(findField(condition.field), condition.operator, condition.value);

const previewParts = computed<SummaryPart[]>(() =>
    completeConditions.value.flatMap((condition, index) => {
        const parts: SummaryPart[] = [];

        if (index > 0) {
            parts.push({ type: PartType.Join, text: condition.join === 'or' ? __('or') : __('and') });
            const field = fieldBadge(condition.field);
            parts.push({ type: PartType.Field, text: field.display, field });
        }

        parts.push({ type: PartType.Operator, text: operatorLabel(condition.operator) });

        if (hasValue(condition)) {
            parts.push({ type: PartType.Value, text: displayValue(condition) });
        }

        return parts;
    }),
);
</script>

<template>
    <Badge v-if="completeConditions.length" pill size="sm" color="white" class="font-medium text-gray-800 dark:text-gray-200 shrink-0">
        {{ __('If') }}
    </Badge>
    <Badge v-if="firstField" pill color="white" class="ps-1.5 py-1 text-gray-950 gap-1 min-w-0">
        <FieldNumber :field-key="firstField.handle" class="me-0.5 shrink-0" />
        <Icon
            :name="firstField.icon"
            class="size-3.5 me-1 rounded-sm opacity-100! shrink-0"
            :class="firstField.iconClass"
            aria-hidden="true"
        />
        <span class="st-text-trim-truncate min-w-0">{{ firstField.display }}</span>
    </Badge>
    <!-- Fade the end of the summary when it's too long to fit, finishing just before the Preview button. It never scrolls, so the full range keeps the fade on however little it overflows. -->
    <Subheading class="overflow-hidden text-ellipsis whitespace-nowrap text-xs flex items-center gap-1 py-px st-mask-horizontal-overflow [--mask-start:0.5rem] [--mask-stop:3rem] [animation-range:0_100%]">
        <span v-if="completeConditions.length === 0">{{ fallback || __('Always') }}</span>
        <template v-else>
            <template v-for="(part, index) in previewParts" :key="index">
                <Badge
                    v-if="part.type === PartType.Operator || part.type === PartType.Join"
                    class="min-h-0 px-1 py-1.5 translate-y-px font-medium bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300"
                >
                    <span class="st-text-trim-ex-alphabetic">{{ part.text }}</span>
                </Badge>
                <span v-else-if="part.type === PartType.Value" class="font-mono text-gray-900 dark:text-gray-100">{{ part.text }}</span>
                <Badge v-else pill color="white" class="ps-1.5 py-1 text-gray-950 gap-1">
                    <FieldNumber :field-key="part.field.handle" class="me-0.5" />
                    <Icon
                        :name="part.field.icon"
                        class="size-3.5 me-1 rounded-sm opacity-100!"
                        :class="part.field.iconClass"
                        aria-hidden="true"
                    />
                    <span class="st-text-trim-cap">{{ part.text }}</span>
                </Badge>
            </template>
        </template>
    </Subheading>
</template>
