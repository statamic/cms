import { Z as Popout_default } from "./ui-CP2ED5br.js";
import Blank_default from "./Blank-FvNGYaAl.js";
import { G as openBlock, y as createBlock } from "./vue.esm-bundler-DFCUl5ut.js";
import { t as _plugin_vue_export_helper_default } from "./_plugin-vue_export-helper-DjkACiAr.js";
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
	return openBlock(), createBlock($setup["LivePreviewPopout"]);
}
var Preview_default = /*#__PURE__*/ _plugin_vue_export_helper_default(/* @__PURE__ */ Object.assign({ layout: Blank_default }, {
	__name: "Preview",
	setup(__props, { expose: __expose }) {
		__expose();
		const __returned__ = {
			get LivePreviewPopout() {
				return Popout_default;
			},
			Blank: Blank_default
		};
		Object.defineProperty(__returned__, "__isScriptSetup", {
			enumerable: false,
			value: true
		});
		return __returned__;
	}
}), [["render", _sfc_render], ["__file", "Preview.vue"]]);
export { Preview_default as default };
