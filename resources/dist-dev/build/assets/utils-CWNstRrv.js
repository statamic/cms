import { Ct as ref, D as defineComponent, G as openBlock, Mt as unref, V as onDeactivated, X as renderSlot, kt as toRefs, ut as withCtx, y as createBlock, z as onBeforeUnmount } from "./vue.esm-bundler-DFCUl5ut.js";
import { A as useVModel, W as createRekaContext, h as useForwardExpose, t as PopperRoot_default } from "./PopperRoot-CyBwR_P3.js";
// node_modules/reka-ui/dist/HoverCard/HoverCardRoot.js
var [injectHoverCardRootContext, provideHoverCardRootContext] = /*#__PURE__*/ createRekaContext("HoverCardRoot");
var HoverCardRoot_default = /* @__PURE__ */ defineComponent({
	__name: "HoverCardRoot",
	props: {
		defaultOpen: {
			type: Boolean,
			required: false,
			default: false
		},
		open: {
			type: Boolean,
			required: false,
			default: void 0
		},
		openDelay: {
			type: Number,
			required: false,
			default: 700
		},
		closeDelay: {
			type: Number,
			required: false,
			default: 300
		},
		enableTouch: {
			type: Boolean,
			required: false,
			default: false
		}
	},
	emits: ["update:open"],
	setup(__props, { emit: __emit }) {
		const props = __props;
		const emit = __emit;
		const { openDelay, closeDelay, enableTouch } = toRefs(props);
		useForwardExpose();
		const open = useVModel(props, "open", emit, {
			defaultValue: props.defaultOpen,
			passive: props.open === void 0
		});
		const openTimerRef = ref(0);
		const closeTimerRef = ref(0);
		const hasSelectionRef = ref(false);
		const isPointerDownOnContentRef = ref(false);
		const isPointerInTransitRef = ref(false);
		const triggerElement = ref();
		const openRequesters = /* @__PURE__ */ new Set();
		const anonymousRequester = {};
		function clearOpenTimer() {
			clearTimeout(openTimerRef.value);
			openTimerRef.value = 0;
			openRequesters.clear();
		}
		function handleOpen(owner = anonymousRequester) {
			clearTimeout(closeTimerRef.value);
			openRequesters.add(owner);
			if (openTimerRef.value) return;
			openTimerRef.value = window.setTimeout(() => {
				openTimerRef.value = 0;
				openRequesters.clear();
				open.value = true;
			}, openDelay.value);
		}
		function handleCancelOpen(owner) {
			openRequesters.delete(owner);
			if (!openRequesters.size) clearOpenTimer();
		}
		function handleClose() {
			clearOpenTimer();
			if (!hasSelectionRef.value && !isPointerDownOnContentRef.value) {
				clearTimeout(closeTimerRef.value);
				closeTimerRef.value = window.setTimeout(() => open.value = false, closeDelay.value);
			}
		}
		onBeforeUnmount(() => {
			clearOpenTimer();
			clearTimeout(closeTimerRef.value);
		});
		function handleDismiss() {
			clearOpenTimer();
			if (open.value) open.value = false;
		}
		onDeactivated(clearOpenTimer);
		provideHoverCardRootContext({
			open,
			onOpenChange(value) {
				open.value = value;
			},
			onOpen: handleOpen,
			onCancelOpen: handleCancelOpen,
			onClose: handleClose,
			onDismiss: handleDismiss,
			hasSelectionRef,
			isPointerDownOnContentRef,
			isPointerInTransitRef,
			triggerElement,
			enableTouch
		});
		return (_ctx, _cache) => {
			return openBlock(), createBlock(unref(PopperRoot_default), { scope: "hover-card" }, {
				default: withCtx(() => [renderSlot(_ctx.$slots, "default", { open: unref(open) })]),
				_: 3
			});
		};
	}
});
// node_modules/reka-ui/dist/HoverCard/utils.js
function excludeTouch(eventHandler) {
	return (event) => event.pointerType === "touch" ? void 0 : eventHandler();
}
/**
* Returns a list of nodes that can be in the tab sequence.
* @see: https://developer.mozilla.org/en-US/docs/Web/API/TreeWalker
*/
function getTabbableNodes(container) {
	const nodes = [];
	const walker = document.createTreeWalker(container, NodeFilter.SHOW_ELEMENT, { acceptNode: (node) => {
		return node.tabIndex >= 0 ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP;
	} });
	while (walker.nextNode()) nodes.push(walker.currentNode);
	return nodes;
}
export { injectHoverCardRootContext as i, getTabbableNodes as n, HoverCardRoot_default as r, excludeTouch as t };
