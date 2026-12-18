import { $ as resolveDynamicComponent, F as mergeProps, G as openBlock, H as onMounted, Lt as toDisplayString, T as createVNode, X as renderSlot, Y as renderList, b as createCommentVNode, et as toHandlers, p as Fragment, v as createBaseVNode, x as createElementBlock, y as createBlock } from "./vue.esm-bundler-DFCUl5ut.js";
import { c as useBodyClasses, l as PortalTargets_default } from "./index-fZC4BYDa.js";
import { t as useStatamicPageProps } from "./page-props-C7-55JxM.js";
import { r as colorMode } from "./api-B9ALVUer.js";
import { t as _plugin_vue_export_helper_default } from "./_plugin-vue_export-helper-DjkACiAr.js";
// resources/svg/statamic-logo-lime.svg
var _hoisted_1$1 = {
	xmlns: "http://www.w3.org/2000/svg",
	"xml:space": "preserve",
	style: {
		"fill-rule": "evenodd",
		"clip-rule": "evenodd",
		"stroke-linejoin": "round",
		"stroke-miterlimit": "2"
	},
	viewBox: "0 0 615 113"
};
function render(_ctx, _cache) {
	return openBlock(), createElementBlock("svg", _hoisted_1$1, [..._cache[0] || (_cache[0] = [
		createBaseVNode("path", {
			d: "M173.7 73.84c.88-1.15 1.85-1.59 3-1.59s2.56.53 3.71 1.41c3.97 2.65 8.47 4.15 13.86 4.15 4.15 0 7.42-1.68 7.42-5.3 0-9.09-30.28-4.15-30.28-24.45 0-10.95 9-17.13 20.57-17.13 8.21 0 14.21 2.3 18.71 5.3 1.15.71 1.85 2.21 1.85 3.71 0 .88-.18 1.68-.71 2.56l-1.41 2.03c-.97 1.41-2.12 2.03-3.44 2.03-.97 0-2.03-.44-3.18-.88-3.35-1.68-6.89-2.65-11.03-2.65s-6.97 2.3-6.97 4.86c0 9.27 30.28 4.24 30.28 24.01 0 11.03-9 17.92-22.69 17.92-8.74 0-15.1-2.65-20.92-7.68a4.23 4.23 0 0 1-1.41-3.18c0-.88.18-1.85.88-2.65l1.77-2.47zm86.69 5.82c.44.62.62 1.41.62 2.12 0 1.59-.71 3.27-2.12 3.97-4.24 2.56-8.47 3.71-14.04 3.71-12.62 0-17.39-8.21-17.39-22.6V21.31c0-2.56 2.12-4.68 4.68-4.68h5.03c2.56 0 4.68 2.12 4.68 4.68v10.95h13.51c2.56 0 4.68 2.12 4.68 4.68v4.24c0 2.56-2.12 4.68-4.68 4.68h-13.51v20.48c0 6.09 2.03 10.15 6.71 10.15 1.5 0 2.82-.18 3.97-.62s2.03-.62 2.82-.62c1.59 0 2.82.71 3.88 2.56l1.15 1.85zm8.74-7.77c0-12.36 9.09-18.18 20.48-18.18 4.94 0 9.89 1.59 12.62 3.62v-1.68c0-8.21-2.65-12.62-10.42-12.62-4.24 0-6.97.62-9.62 1.5-.71.18-1.5.44-2.21.44-1.85 0-3.35-.88-4.24-2.65l-.71-1.5c-.18-.62-.53-1.24-.53-2.03 0-1.59 1.15-3.27 2.65-3.97 4.86-2.21 10.42-3.71 16.15-3.71 16.6 0 22.33 8.47 22.33 23.3v29.48c0 2.56-2.12 4.68-4.68 4.68h-3.27c-2.56 0-4.68-2.12-4.68-4.68v-1.85c-3 4.24-9 7.15-16.6 7.15-9.98-.09-17.3-6.44-17.3-17.3zm33.1-5.82c-2.56-1.85-5.74-2.74-9.8-2.74-4.77 0-9 2.21-9 6.97 0 4.24 3.44 6.62 8.03 6.62 6 0 9.09-2.65 10.86-5.03v-5.83h-.09zm59.85 13.59c.44.62.62 1.41.62 2.12 0 1.59-.71 3.27-2.12 3.97-4.24 2.56-8.47 3.71-14.04 3.71-12.62 0-17.39-8.21-17.39-22.6V21.31c0-2.56 2.12-4.68 4.68-4.68h5.03c2.56 0 4.68 2.12 4.68 4.68v10.95h13.51c2.56 0 4.68 2.12 4.68 4.68v4.24c0 2.56-2.12 4.68-4.68 4.68h-13.51v20.48c0 6.09 2.03 10.15 6.71 10.15 1.5 0 2.82-.18 3.97-.62s2.03-.62 2.82-.62c1.59 0 2.82.71 3.88 2.56l1.15 1.85zm8.74-7.77c0-12.36 9.09-18.18 20.48-18.18 4.94 0 9.89 1.59 12.62 3.62v-1.68c0-8.21-2.65-12.62-10.42-12.62-4.24 0-6.97.62-9.62 1.5-.71.18-1.5.44-2.21.44-1.85 0-3.35-.88-4.24-2.65l-.71-1.5c-.18-.62-.53-1.24-.53-2.03 0-1.59 1.15-3.27 2.65-3.97 4.86-2.21 10.42-3.71 16.15-3.71 16.6 0 22.33 8.47 22.33 23.3v29.48c0 2.56-2.12 4.68-4.68 4.68h-3.27c-2.56 0-4.68-2.12-4.68-4.68v-1.85c-3 4.24-9 7.15-16.6 7.15-9.89-.09-17.3-6.44-17.3-17.3zm33.1-5.82c-2.56-1.85-5.74-2.74-9.8-2.74-4.77 0-9 2.21-9 6.97 0 4.24 3.44 6.62 8.03 6.62 6 0 9.09-2.65 10.86-5.03v-5.83h-.09zm42.55-27.63c3.97-4.41 10.59-7.15 17.48-7.15 8.56 0 14.3 3.88 16.33 9 3.97-5.3 10.24-9 18.89-9 10.24 0 17.92 5.03 17.92 20.48v31.96c0 2.56-2.12 4.68-4.68 4.68h-5.03c-2.56 0-4.68-2.12-4.68-4.68V55.39c0-6.97-2.82-10.77-9.62-10.77-5.38 0-9.62 2.65-11.56 6.44 0 .88.09 2.82.09 4.15v28.34c0 2.56-2.12 4.68-4.68 4.68h-5.03c-2.56 0-4.68-2.12-4.68-4.68V54.42c0-5.91-3.27-9.71-9.27-9.71-5.03 0-9.18 2.21-11.74 6v33.02c0 2.56-2.12 4.68-4.68 4.68h-5.03c-2.56 0-4.68-2.12-4.68-4.68V36.86c0-2.56 2.12-4.68 4.68-4.68h5.03c2.56 0 4.68 2.12 4.68 4.68v1.59h.26zm103.02-26.4c0 5.74-4.15 9-8.21 9-4.86 0-9-3.27-9-9 0-5.03 4.15-8.3 9-8.3 4.06 0 8.21 3.27 8.21 8.3m-6 20.22c2.56 0 4.68 2.12 4.68 4.68v46.79c0 2.56-2.12 4.68-4.68 4.68h-5.03c-2.56 0-4.68-2.12-4.68-4.68V36.86c0-2.56 2.12-4.68 4.68-4.68h5.03v.09zm60.02 14.3c-3.35-1.59-6.27-2.21-9.89-2.21-8.03 0-15.62 6.09-15.62 15.89s7.68 16.07 16.15 16.07c4.41 0 7.59-1.15 10.86-3.27.97-.62 2.03-.97 3-.97 1.5 0 2.82.62 3.88 1.85l2.12 2.65c.62.62.88 1.59.88 2.56 0 1.5-.62 3.18-1.68 3.97-6.71 5.38-12.62 6.62-19.6 6.62-18.54 0-30.81-11.74-30.81-29.4 0-16.33 11.92-29.4 29.04-29.4 7.5 0 12.98 1.24 18.45 4.24 1.41.71 2.21 2.56 2.21 4.15 0 .71-.09 1.41-.53 2.03l-1.85 3.27c-.97 1.59-2.56 2.65-4.24 2.65-.71-.18-1.59-.26-2.38-.71z",
			style: {
				"fill": "currentColor",
				"fill-rule": "nonzero"
			}
		}, null, -1),
		createBaseVNode("path", {
			d: "M112.46 110.67c9.62-.6 13.78-5.17 14.72-15.49.73-8.04 1-12.06 1.36-20.11.43-9.6 5.28-15.13 9.96-17.7 1.41-.8 1.4-2.65 0-3.54-4.88-2.94-9.61-9.19-9.98-17.45-.36-7.9-.63-11.85-1.35-19.75-1.02-11.13-4.55-14.67-14.18-15.28a799 799 0 0 0-86.42.02c-9.62.61-13.16 4.15-14.18 15.28-.72 7.9-.99 11.85-1.35 19.75-.38 8.26-5.1 14.51-9.98 17.45a2.01 2.01 0 0 0-1.058 1.77c0 .739.408 1.42 1.058 1.77 4.69 2.49 9.53 8.01 9.96 17.7.36 8.04.63 12.06 1.36 20.11.94 10.32 5.1 14.89 14.72 15.49 28.52 1.53 56.85 1.53 85.36 0zM69.55 92.82c-8.77.49-19.7-3.8-25.95-9.95-1.23-1.13-1.73-2.53-1.76-3.92-.03-1.11.23-2.31 1.04-3.23.87-1.14 1.31-1.71 2.18-2.85 1.1-1.38 2.3-2.02 3.7-2.01 1.58.01 3.08.67 4.68 1.71 5.06 3.3 10.63 5.2 17.31 5.2 5.1 0 9.78-2.89 9.23-6.57-2.18-14.6-38.37-6.19-37.83-30.63C42.44 27.71 55.29 18.69 67.9 19c9.77.25 17.47 3.09 23.08 6.71 1.4.95 2.37 2.83 2.41 4.69.02 1.12-.23 2.13-.86 3.06-.65 1-.97 1.49-1.63 2.49-1.18 1.66-2.57 2.49-4.34 2.48-1.21 0-2.52-.48-3.92-1.14-4.2-2.17-8.56-3.31-13.85-3.31-5.47 0-9.15 3.52-8.76 6.1 2.18 14.47 37.35 5.97 37.84 30.07.3 14.88-15.58 22.52-28.34 22.68z",
			style: {
				"fill": "#191a1b",
				"fill-rule": "nonzero"
			}
		}, null, -1),
		createBaseVNode("path", {
			d: "M105.69 102.58c8.47-.62 12.23-4.7 13.2-13.82.75-7.1 1.03-10.65 1.4-17.76.44-8.48 4.75-13.37 8.92-15.64 1.25-.7 1.25-2.33 0-3.12-4.34-2.59-8.55-8.12-8.94-15.41-.37-6.98-.65-10.46-1.39-17.44-1.05-9.83-4.24-13-12.71-13.62a612 612 0 0 0-76.11 0c-8.47.62-11.67 3.79-12.71 13.62-.74 6.98-1.02 10.46-1.39 17.44-.39 7.29-4.59 12.82-8.94 15.41-1.25.71-1.25 2.41 0 3.12 4.17 2.19 8.48 7.08 8.92 15.64.37 7.1.65 10.65 1.4 17.76.96 9.12 4.72 13.2 13.2 13.82 25.18 1.54 50 1.54 75.18 0z",
			style: {
				"fill": "#d4ff4c",
				"fill-rule": "nonzero"
			}
		}, null, -1),
		createBaseVNode("path", {
			d: "M47.49 69.34c.93-1.21 2-1.74 3.21-1.74 1.34 0 2.67.54 4.01 1.48 4.27 2.82 9.08 4.43 14.83 4.43 4.41 0 7.88-1.88 7.88-5.63 0-9.79-32.46-4.43-32.46-26.43 0-11.81 9.62-18.38 22.04-18.38 8.82 0 15.23 2.55 20.04 5.63 1.2.8 2 2.41 2 4.02 0 .94-.27 1.88-.8 2.68l-1.47 2.15c-1.07 1.48-2.27 2.15-3.74 2.15-1.07 0-2.14-.4-3.34-.94-3.61-1.88-7.35-2.82-11.89-2.82s-7.48 2.55-7.48 5.23c0 10.06 32.46 4.56 32.46 25.89 0 11.94-9.62 19.32-24.31 19.32-9.35 0-16.16-2.82-22.44-8.32-1.07-.94-1.47-2.15-1.47-3.35 0-.94.27-2.01.94-2.82l2-2.55z",
			style: { "fill-rule": "nonzero" }
		}, null, -1)
	])]);
}
var statamic_logo_lime_default = { render };
// resources/js/pages/layout/Outside.vue
var _sfc_main = {
	__name: "Outside",
	setup(__props, { expose: __expose }) {
		__expose();
		useBodyClasses("bg-gray-50 dark:bg-gray-900 font-sans leading-normal scheme-light p-2 outside");
		const { logos, cmsName, isCpRoute } = useStatamicPageProps();
		const customLogo = logos?.light?.outside ?? logos?.dark?.outside ?? null;
		const lightCustomLogo = logos?.light?.outside ?? null;
		const darkCustomLogo = logos?.dark?.outside ?? logos?.light?.outside ?? null;
		const showLogo = customLogo || logos?.text || isCpRoute;
		onMounted(() => {
			let userMode = localStorage.getItem("statamic.color_mode");
			if (userMode === null || userMode === void 0 || userMode === "undefined") userMode = "auto";
			colorMode.initialize(userMode);
		});
		const __returned__ = {
			logos,
			cmsName,
			isCpRoute,
			customLogo,
			lightCustomLogo,
			darkCustomLogo,
			showLogo,
			get StatamicLogo() {
				return statamic_logo_lime_default;
			},
			get useBodyClasses() {
				return useBodyClasses;
			},
			get useStatamicPageProps() {
				return useStatamicPageProps;
			},
			onMounted,
			get colorMode() {
				return colorMode;
			},
			PortalTargets: PortalTargets_default
		};
		Object.defineProperty(__returned__, "__isScriptSetup", {
			enumerable: false,
			value: true
		});
		return __returned__;
	}
};
var _hoisted_1 = { class: "relative mx-auto max-w-[400px] items-center justify-center" };
var _hoisted_2 = {
	key: 0,
	class: "flex items-center justify-center py-6"
};
var _hoisted_3 = { class: "logo max-w-3/4 md:pt-18" };
var _hoisted_4 = ["src", "alt"];
var _hoisted_5 = ["src", "alt"];
var _hoisted_6 = ["textContent"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
	return openBlock(), createElementBlock("div", _hoisted_1, [
		$setup.showLogo ? (openBlock(), createElementBlock("div", _hoisted_2, [createBaseVNode("div", _hoisted_3, [$setup.customLogo ? (openBlock(), createElementBlock(Fragment, { key: 0 }, [createBaseVNode("img", {
			src: $setup.lightCustomLogo,
			alt: $setup.cmsName,
			class: "white-label-logo dark:hidden"
		}, null, 8, _hoisted_4), createBaseVNode("img", {
			src: $setup.darkCustomLogo,
			alt: $setup.cmsName,
			class: "white-label-logo hidden dark:block"
		}, null, 8, _hoisted_5)], 64)) : $setup.logos.text ? (openBlock(), createElementBlock("div", {
			key: 1,
			class: "mx-auto mb-8 max-w-xs text-center text-lg font-medium opacity-50",
			textContent: toDisplayString($setup.logos.text)
		}, null, 8, _hoisted_6)) : $setup.isCpRoute ? (openBlock(), createBlock($setup["StatamicLogo"], {
			key: 2,
			class: "h-6"
		})) : createCommentVNode("", true)])])) : createCommentVNode("", true),
		renderSlot(_ctx.$slots, "default"),
		createVNode($setup["PortalTargets"]),
		(openBlock(true), createElementBlock(Fragment, null, renderList(_ctx.$root.appendedComponents, (component) => {
			return openBlock(), createBlock(resolveDynamicComponent(component.name), mergeProps({ key: component.id }, { ref_for: true }, component.props, toHandlers(component.events)), null, 16);
		}), 128))
	]);
}
var Outside_default = /*#__PURE__*/ _plugin_vue_export_helper_default(_sfc_main, [["render", _sfc_render], ["__file", "Outside.vue"]]);
export { Outside_default as default };
