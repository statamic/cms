import { J as renderSlot, Mt as normalizeProps, S as createSlots, T as createVNode, U as openBlock, _ as computed, ct as withCtx, k as guardReactiveProps, p as Fragment, v as createBaseVNode, x as createElementBlock, y as createBlock } from "./vue.esm-bundler-T63OhLKP.js";
import { t as _plugin_vue_export_helper_default } from "./_plugin-vue_export-helper-DjkACiAr.js";
import { At as HasInputOptions_default, Ut as Input_default, _t as Switch_default, zn as Combobox_default } from "./ui-CysjNakX.js";
import { t as __$1 } from "./globals-f4i3LLpH.js";
// resources/js/components/field-conditions/valueOptions.js
var optionFieldtypes = [
	"button_group",
	"checkboxes",
	"radio",
	"select",
	"dropdown",
	"multi_choice",
	"ranking",
	"image_choice",
	"yes_no"
];
var optionOperators = [
	"equals",
	"not",
	"===",
	"!=="
];
function hasValueOptions(field, operator) {
	return optionFieldtypes.includes(field?.config?.type) && optionOperators.includes(operator);
}
function valueOptions(field, operator) {
	if (!hasValueOptions(field, operator)) return null;
	if (field.config.type === "yes_no") return [{
		value: "yes",
		label: __$1("Yes")
	}, {
		value: "no",
		label: __$1("No")
	}];
	if (!field.config.options) return null;
	return HasInputOptions_default.methods.normalizeInputOptions(field.config.options);
}
function valueLabel(field, operator, value) {
	const options = valueOptions(field, operator) ?? [];
	const label = (value) => options.find((option) => String(option.value) === String(value))?.label ?? String(value);
	return Array.isArray(value) ? value.map(label).join(", ") : label(value);
}
// resources/js/components/field-conditions/Condition.vue
var _sfc_main = {
	__name: "Condition",
	props: {
		condition: Object,
		suggestableFields: Array,
		excludeHandle: String,
		excludeOperators: {
			type: Array,
			default: () => []
		},
		size: String
	},
	emits: ["update:condition"],
	setup(__props, { expose: __expose, emit: __emit }) {
		__expose();
		const emit = __emit;
		const props = __props;
		const operatorOptions = computed(() => [
			{
				label: __("Equals"),
				value: "equals"
			},
			{
				label: __("Does not equal"),
				value: "not"
			},
			{
				label: __("Contains"),
				value: "contains"
			},
			{
				label: __("Contains Any"),
				value: "contains_any"
			},
			{
				label: __("Includes Any"),
				value: "includes_any"
			},
			{
				label: "===",
				value: "==="
			},
			{
				label: "!==",
				value: "!=="
			},
			{
				label: ">",
				value: ">"
			},
			{
				label: ">=",
				value: ">="
			},
			{
				label: "<",
				value: "<"
			},
			{
				label: "<=",
				value: "<="
			},
			{
				label: __("Custom"),
				value: "custom"
			}
		].filter((op) => !props.excludeOperators.includes(op.value)));
		const selectedField = computed(() => props.suggestableFields.find((field) => field.handle === props.condition.field));
		const fieldOptions = computed(() => {
			return props.suggestableFields.filter((field) => field.handle !== props.excludeHandle && field.handle !== props.condition.field).map((field) => {
				let display = field.config.display;
				if (!display) display = field.handle.replace(/_/g, " ").replace(/(?:^|\s)\S/g, function(a) {
					return a.toUpperCase();
				});
				return {
					value: field.handle,
					label: display
				};
			});
		});
		const isToggleField = (field) => ["toggle", "revealer"].includes(field?.config?.type);
		const showValueToggle = computed(() => isToggleField(selectedField.value) && [
			"equals",
			"not",
			"===",
			"!=="
		].includes(props.condition.operator));
		const valueToggleLabel = computed(() => {
			const field = __(selectedField.value?.config.display) || props.condition.field;
			return field ? __("Value for :field", { field }) : __("Value");
		});
		const showValueDropdown = computed(() => hasValueOptions(selectedField.value, props.condition.operator));
		const showNumberInput = computed(() => {
			return [
				"number",
				"integer",
				"opinion_scale",
				"star_rating"
			].includes(selectedField.value?.config?.type) && [
				"equals",
				"not",
				"===",
				"!=="
			].includes(props.condition.operator);
		});
		const options = computed(() => valueOptions(selectedField.value, props.condition.operator));
		const onFieldBlur = (search) => search ? update("field", search) : null;
		const onValueBlur = (value) => value ? update("value", value) : null;
		const onValueToggle = (checked) => update("value", checked.toString());
		const update = (key, value) => {
			if (key === "value" && value != null) value = String(value);
			const condition = {
				...props.condition,
				[key]: value
			};
			if (key === "field" && isToggleField(props.suggestableFields.find((field) => field.handle === value)) && !condition.value) condition.value = "false";
			emit("update:condition", condition);
		};
		const __returned__ = {
			emit,
			props,
			operatorOptions,
			selectedField,
			fieldOptions,
			isToggleField,
			showValueToggle,
			valueToggleLabel,
			showValueDropdown,
			showNumberInput,
			options,
			onFieldBlur,
			onValueBlur,
			onValueToggle,
			update,
			get Combobox() {
				return Combobox_default;
			},
			get Input() {
				return Input_default;
			},
			get Switch() {
				return Switch_default;
			},
			computed,
			get hasValueOptions() {
				return hasValueOptions;
			},
			get valueOptions() {
				return valueOptions;
			}
		};
		Object.defineProperty(__returned__, "__isScriptSetup", {
			enumerable: false,
			value: true
		});
		return __returned__;
	}
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
	return openBlock(), createElementBlock(Fragment, null, [
		createBaseVNode("li", null, [createVNode($setup["Combobox"], {
			"model-value": $props.condition.field,
			options: $setup.fieldOptions,
			"option-label": "label",
			"option-value": "value",
			placeholder: _ctx.__("Field"),
			size: $props.size,
			searchable: "",
			"adaptive-width": "",
			taggable: "",
			"hide-input-when-closed": !!_ctx.$slots["field-selected"],
			"onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => $setup.update("field", $event)),
			"onSearch:blur": $setup.onFieldBlur
		}, createSlots({ _: 2 }, [_ctx.$slots["field-option"] ? {
			name: "option",
			fn: withCtx((optionProps) => [renderSlot(_ctx.$slots, "field-option", normalizeProps(guardReactiveProps(optionProps)))]),
			key: "0"
		} : void 0, _ctx.$slots["field-selected"] ? {
			name: "selected-option",
			fn: withCtx(({ option }) => [renderSlot(_ctx.$slots, "field-selected", {
				option,
				field: $setup.selectedField
			})]),
			key: "1"
		} : void 0]), 1032, [
			"model-value",
			"options",
			"placeholder",
			"size",
			"hide-input-when-closed"
		])]),
		createBaseVNode("li", null, [createVNode($setup["Combobox"], {
			"model-value": $props.condition.operator,
			options: $setup.operatorOptions,
			"option-label": "label",
			"option-value": "value",
			placeholder: _ctx.__("Operator"),
			searchable: false,
			size: $props.size,
			"adaptive-width": "",
			"onUpdate:modelValue": _cache[1] || (_cache[1] = ($event) => $setup.update("operator", $event))
		}, null, 8, [
			"model-value",
			"options",
			"placeholder",
			"size"
		])]),
		createBaseVNode("li", null, [$setup.showValueToggle ? (openBlock(), createBlock($setup["Switch"], {
			key: 0,
			label: $setup.valueToggleLabel,
			"model-value": $props.condition.value === "true",
			"onUpdate:modelValue": $setup.onValueToggle
		}, null, 8, ["label", "model-value"])) : $setup.showValueDropdown ? (openBlock(), createBlock($setup["Combobox"], {
			key: 1,
			"model-value": $props.condition.value,
			options: $setup.options,
			"option-label": "label",
			"option-value": "value",
			placeholder: _ctx.__("Value"),
			size: $props.size,
			searchable: "",
			"onUpdate:modelValue": _cache[2] || (_cache[2] = ($event) => $setup.update("value", $event)),
			"onSearch:blur": $setup.onValueBlur
		}, null, 8, [
			"model-value",
			"options",
			"placeholder",
			"size"
		])) : (openBlock(), createBlock($setup["Input"], {
			key: 2,
			"model-value": $props.condition.value,
			placeholder: _ctx.__("Value"),
			size: $props.size,
			type: $setup.showNumberInput ? "number" : "text",
			"onUpdate:modelValue": _cache[3] || (_cache[3] = ($event) => $setup.update("value", $event))
		}, null, 8, [
			"model-value",
			"placeholder",
			"size",
			"type"
		]))])
	], 64);
}
var Condition_default = /*#__PURE__*/ _plugin_vue_export_helper_default(_sfc_main, [["render", _sfc_render], ["__file", "Condition.vue"]]);
export { valueLabel as n, Condition_default as t };
