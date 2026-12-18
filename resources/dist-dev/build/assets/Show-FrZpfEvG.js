import { Y as DynamicHtmlRenderer_default, r as Head_default } from "./index-fZC4BYDa.js";
import { G as openBlock, T as createVNode, p as Fragment, x as createElementBlock } from "./vue.esm-bundler-DFCUl5ut.js";
import { t as _plugin_vue_export_helper_default } from "./_plugin-vue_export-helper-DjkACiAr.js";
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
	return openBlock(), createElementBlock(Fragment, null, [createVNode($setup["Head"], { title: [_ctx.__($props.title), _ctx.__("Utilities")] }, null, 8, ["title"]), createVNode($setup["DynamicHtmlRenderer"], { html: $props.html }, null, 8, ["html"])], 64);
}
var Show_default = /*#__PURE__*/ _plugin_vue_export_helper_default({
	__name: "Show",
	props: ["title", "html"],
	setup(__props, { expose: __expose }) {
		__expose();
		const __returned__ = {
			Head: Head_default,
			DynamicHtmlRenderer: DynamicHtmlRenderer_default
		};
		Object.defineProperty(__returned__, "__isScriptSetup", {
			enumerable: false,
			value: true
		});
		return __returned__;
	}
}, [["render", _sfc_render], ["__file", "Show.vue"]]);
export { Show_default as default };
