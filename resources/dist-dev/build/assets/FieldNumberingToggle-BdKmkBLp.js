import { Ct as ref, D as defineComponent, G as openBlock, T as createVNode, _ as computed, d as withModifiers, ot as watch, ut as withCtx, y as createBlock } from "./vue.esm-bundler-DFCUl5ut.js";
import { rt as Group_default, tt as Item_default } from "./ui-CP2ED5br.js";
import { b as preferences } from "./api-B9ALVUer.js";
import { t as _plugin_vue_export_helper_default } from "./_plugin-vue_export-helper-DjkACiAr.js";
// resources/js/composables/forms/field-numbering.js
var state = null;
function useFieldNumberingPreference() {
	if (!state) {
		const showFieldNumbers = ref(preferences.get("forms.field_numbering", false));
		watch(showFieldNumbers, (value) => preferences.set("forms.field_numbering", value));
		state = { showFieldNumbers };
	}
	return state;
}
// resources/js/components/forms/FieldNumberingToggle.vue
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
	return openBlock(), createBlock($setup["ToggleGroup"], {
		"model-value": $setup.showFieldNumbers ? "on" : null,
		size: "xs"
	}, {
		default: withCtx(() => [createVNode($setup["ToggleItem"], {
			value: "on",
			icon: "mail-sign-hashtag",
			tooltip: $setup.label,
			onClick: withModifiers($setup.toggle, ["prevent"])
		}, null, 8, ["tooltip"])]),
		_: 1
	}, 8, ["model-value"]);
}
var FieldNumberingToggle_default = /*#__PURE__*/ _plugin_vue_export_helper_default(/* @__PURE__ */ defineComponent({
	__name: "FieldNumberingToggle",
	setup(__props, { expose: __expose }) {
		__expose();
		const { showFieldNumbers } = useFieldNumberingPreference();
		const toggle = () => showFieldNumbers.value = !showFieldNumbers.value;
		const __returned__ = {
			showFieldNumbers,
			toggle,
			label: computed(() => showFieldNumbers.value ? __("Hide field numbers") : __("Show field numbers")),
			get ToggleGroup() {
				return Group_default;
			},
			get ToggleItem() {
				return Item_default;
			}
		};
		Object.defineProperty(__returned__, "__isScriptSetup", {
			enumerable: false,
			value: true
		});
		return __returned__;
	}
}), [["render", _sfc_render], ["__file", "FieldNumberingToggle.vue"]]);
export { useFieldNumberingPreference as n, FieldNumberingToggle_default as t };
