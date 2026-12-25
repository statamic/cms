import Validator from '@/components/field-conditions/Validator.js';
import { data_get } from '@/bootstrap/globals.js';
import { nextTick } from 'vue';

export default class {
    constructor(values, extraValues, rootValues, revealerValues, hiddenFields, setHiddenField, extraPayload, conditionValues) {
        this.values = values;
        this.extraValues = { ...extraValues, ...revealerValues };
        this.rootValues = rootValues;
        this.revealerValues = revealerValues;
        this.hiddenFields = hiddenFields;
        this.setHiddenField = setHiddenField;
        this.extraPayload = extraPayload || {};
        this.conditionValues = conditionValues || values;
    }

    showField(field, dottedKey) {
        let dottedFieldPath = dottedKey || field.handle;

        let dottedPrefix =
            dottedKey && dottedKey.includes('.') ? dottedKey.replace(new RegExp('\.' + field.handle + '$'), '') : '';

        // If we know the field is to permanently hidden, bypass validation.
        if (field.visibility === 'hidden' || this.shouldForceHiddenField(dottedFieldPath)) {
            this.setHiddenFieldState({
                dottedKey: dottedFieldPath,
                hidden: 'force',
                omitValue: false,
            });

            return false;
        }

        // Use validation to determine whether field should be shown.
        // Check the full values too, so hiding a field never shows another. Circular conditions would loop otherwise.
        let validators = [this.values, this.conditionValues].map(
            (values) => new Validator(field, { ...values, ...this.extraValues }, this.rootValues, dottedFieldPath, Object.keys(this.revealerValues), this.extraPayload),
        );
        let passes = validators.every((validator) => validator.passesConditions());

        // If the field is configured to always save, never omit value.
        if (field.always_save === true) {
            this.setHiddenFieldState({
                dottedKey: dottedFieldPath,
                hidden: !passes,
                omitValue: false,
            });

            return passes;
        }

        // Ensure DOM is updated to ensure all revealers are properly loaded and tracked before committing to store.
        nextTick(() => {
            this.setHiddenFieldState({
                dottedKey: dottedFieldPath,
                hidden: !passes,
                omitValue: field.type === 'revealer' || !validators.every((validator) => validator.passesNonRevealerConditions(dottedPrefix)),
                revealer: field.type === 'revealer',
            });
        });

        return passes;
    }

    setHiddenFieldState({ dottedKey, hidden, omitValue, revealer }) {
        const currentValue = this.hiddenFields[dottedKey];

        // Prevent infinite loops
        if (currentValue && currentValue.hidden === hidden && currentValue.omitValue === omitValue) {
            return;
        }

        this.setHiddenField({
            dottedKey,
            hidden,
            omitValue,
            revealer,
        });
    }

    shouldForceHiddenField(dottedFieldPath) {
        return data_get(this.hiddenFields[dottedFieldPath], 'hidden') === 'force';
    }
}
