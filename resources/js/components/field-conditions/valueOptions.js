import { __ } from '@/bootstrap/globals';
import HasInputOptions from '../fieldtypes/HasInputOptions.js';

const optionFieldtypes = ['button_group', 'checkboxes', 'radio', 'select', 'dropdown', 'multi_choice', 'ranking', 'image_choice', 'yes_no'];
const optionOperators = ['equals', 'not', '===', '!=='];

export function hasValueOptions(field, operator) {
    return optionFieldtypes.includes(field?.config?.type) && optionOperators.includes(operator);
}

export function valueOptions(field, operator) {
    if (!hasValueOptions(field, operator)) return null;

    if (field.config.type === 'yes_no') {
        return [
            { value: 'yes', label: __('Yes') },
            { value: 'no', label: __('No') },
        ];
    }

    if (!field.config.options) return null;

    if (field.config.type === 'image_choice') {
        return field.config.options.map((option) => ({
            value: option.key,
            label: option.label || option.key,
        }));
    }

    return HasInputOptions.methods.normalizeInputOptions(field.config.options);
}

export function valueLabel(field, operator, value) {
    const options = valueOptions(field, operator) ?? [];
    const label = (value) => options.find((option) => String(option.value) === String(value))?.label ?? String(value);

    return Array.isArray(value) ? value.map(label).join(', ') : label(value);
}
