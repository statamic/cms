import { r as Head_default } from "./index-fZC4BYDa.js";
import Outside_default from "./Outside-Bqq5_K62.js";
import { Ri as AuthCard_default, ei as Button_default } from "./ui-CP2ED5br.js";
import { G as openBlock, T as createVNode, b as createCommentVNode, p as Fragment, ut as withCtx, x as createElementBlock } from "./vue.esm-bundler-DFCUl5ut.js";
import { t as _plugin_vue_export_helper_default } from "./_plugin-vue_export-helper-DjkACiAr.js";
// resources/js/pages/auth/Unauthorized.vue
var _sfc_main = /*@__PURE__*/ Object.assign({ layout: Outside_default }, {
	__name: "Unauthorized",
	props: [
		"isLoggedIn",
		"loginUrl",
		"logoutUrl"
	],
	setup(__props, { expose: __expose }) {
		__expose();
		const __returned__ = {
			Head: Head_default,
			Outside: Outside_default,
			get AuthCard() {
				return AuthCard_default;
			},
			get Button() {
				return Button_default;
			}
		};
		Object.defineProperty(__returned__, "__isScriptSetup", {
			enumerable: false,
			value: true
		});
		return __returned__;
	}
});
var _hoisted_1 = {
	key: 0,
	class: "flex justify-center"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
	return openBlock(), createElementBlock(Fragment, null, [createVNode($setup["Head"], { title: _ctx.__("Unauthorized") }, null, 8, ["title"]), createVNode($setup["AuthCard"], {
		icon: "key",
		title: _ctx.__("Unauthorized"),
		description: _ctx.__("You do not have permission to access this URL")
	}, {
		default: withCtx(() => [$props.isLoggedIn || $props.loginUrl ? (openBlock(), createElementBlock("div", _hoisted_1, [createVNode($setup["Button"], {
			as: "a",
			variant: "primary",
			href: $props.isLoggedIn ? $props.logoutUrl : $props.loginUrl,
			class: "w-full",
			text: $props.isLoggedIn ? _ctx.__("Log out") : _ctx.__("Log in")
		}, null, 8, ["href", "text"])])) : createCommentVNode("", true)]),
		_: 1
	}, 8, ["title", "description"])], 64);
}
var Unauthorized_default = /*#__PURE__*/ _plugin_vue_export_helper_default(_sfc_main, [["render", _sfc_render], ["__file", "Unauthorized.vue"]]);
export { Unauthorized_default as default };
