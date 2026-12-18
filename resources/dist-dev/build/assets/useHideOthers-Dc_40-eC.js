import { Ct as ref, I as nextTick, _ as computed, ot as watch, z as onBeforeUnmount } from "./vue.esm-bundler-DFCUl5ut.js";
import { B as tryOnBeforeUnmount, E as useEventListener, I as isIOS, N as createSharedComposable, P as isClient, T as unrefElement, v as acquireBodyPointerEvents, x as injectConfigProviderContext, y as releaseBodyPointerEvents } from "./PopperRoot-CyBwR_P3.js";
import { d as agentRegistrar } from "./PopoverRoot-VwKvURk7.js";
// node_modules/reka-ui/dist/shared/useBodyScrollLock.js
var pointerEventsOwner = Symbol("useBodyScrollLock");
var useBodyLockStackCount = createSharedComposable(() => {
	const map = ref(/* @__PURE__ */ new Map());
	const initialOverflow = ref();
	let initialInlineStyle;
	const locked = computed(() => {
		for (const value of map.value.values()) if (value) return true;
		return false;
	});
	const context = injectConfigProviderContext({ scrollBody: ref(true) });
	let stopTouchListeners = null;
	const resetBodyStyle = () => {
		if (initialInlineStyle) {
			document.body.style.paddingRight = initialInlineStyle.paddingRight;
			document.body.style.marginRight = initialInlineStyle.marginRight;
			initialInlineStyle = void 0;
		}
		releaseBodyPointerEvents(document, pointerEventsOwner);
		document.documentElement.style.removeProperty("--scrollbar-width");
		document.body.style.overflow = initialOverflow.value ?? "";
		isIOS && stopTouchListeners?.();
		initialOverflow.value = void 0;
	};
	watch(locked, (val, oldVal) => {
		if (!isClient) return;
		if (!val) {
			if (oldVal) resetBodyStyle();
			return;
		}
		if (initialOverflow.value === void 0) initialOverflow.value = document.body.style.overflow;
		const verticalScrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
		if (verticalScrollbarWidth > 0) {
			const { style } = document.body;
			initialInlineStyle ??= {
				paddingRight: style.paddingRight,
				marginRight: style.marginRight
			};
			const scrollBody = context.scrollBody?.value;
			if (scrollBody) {
				const option = typeof scrollBody === "object" ? scrollBody : {};
				const { padding = option.margin !== true, margin = false } = option;
				const computedStyle = getComputedStyle(document.body);
				const resolve = (value, existing) => value === true ? `${(Number.parseFloat(existing) || 0) + verticalScrollbarWidth}px` : typeof value === "number" ? `${value}px` : String(value);
				const paddingRight = padding === false ? void 0 : resolve(padding, computedStyle.paddingRight);
				const marginRight = margin === false ? void 0 : resolve(margin, computedStyle.marginRight);
				if (paddingRight !== void 0) style.paddingRight = paddingRight;
				if (marginRight !== void 0) style.marginRight = marginRight;
			}
			document.documentElement.style.setProperty("--scrollbar-width", `${verticalScrollbarWidth}px`);
			document.body.style.overflow = "hidden";
		}
		if (isIOS) {
			let touchStart;
			const stopTrackingListener = useEventListener(document, [
				"touchstart",
				"touchend",
				"touchcancel"
			], (e) => {
				const touch = e.touches[0];
				touchStart = e.type === "touchstart" && e.touches.length === 1 ? {
					identifier: touch.identifier,
					x: touch.clientX,
					y: touch.clientY
				} : void 0;
			}, { passive: true });
			const stopTouchMoveListener = useEventListener(document, "touchmove", (e) => {
				const touch = e.touches[0];
				if (touchStart && e.touches.length === 1 && touch.identifier === touchStart.identifier && Math.hypot(touch.clientX - touchStart.x, touch.clientY - touchStart.y) <= .01) return;
				touchStart = void 0;
				preventDefault(e);
			}, { passive: false });
			stopTouchListeners = () => {
				stopTrackingListener();
				stopTouchMoveListener();
			};
		}
		nextTick(() => {
			if (!locked.value) return;
			acquireBodyPointerEvents(document, pointerEventsOwner);
			document.body.style.overflow = "hidden";
		});
	}, {
		immediate: true,
		flush: "sync"
	});
	return map;
});
function useBodyScrollLock(initialState) {
	const id = Math.random().toString(36).substring(2, 7);
	const map = useBodyLockStackCount();
	map.value.set(id, initialState ?? false);
	const locked = computed({
		get: () => map.value.get(id) ?? false,
		set: (value) => map.value.set(id, value)
	});
	tryOnBeforeUnmount(() => {
		map.value.delete(id);
	});
	return locked;
}
function checkOverflowScroll(ele) {
	const style = window.getComputedStyle(ele);
	if (style.overflowX === "scroll" || style.overflowY === "scroll" || style.overflowX === "auto" && ele.clientWidth < ele.scrollWidth || style.overflowY === "auto" && ele.clientHeight < ele.scrollHeight) return true;
	else {
		const parent = ele.parentNode;
		if (!(parent instanceof Element) || parent.tagName === "BODY") return false;
		return checkOverflowScroll(parent);
	}
}
function preventDefault(rawEvent) {
	const e = rawEvent || window.event;
	const _target = e.target;
	if (_target instanceof Element && checkOverflowScroll(_target)) return false;
	if (e.touches.length > 1) return true;
	if (e.preventDefault && e.cancelable) e.preventDefault();
	return false;
}
// node_modules/aria-hidden/dist/es2015/index.js
var getDefaultParent = function(originalTarget) {
	if (typeof document === "undefined") return null;
	return (Array.isArray(originalTarget) ? originalTarget[0] : originalTarget).ownerDocument.body;
};
var counterMap = /* @__PURE__ */ new WeakMap();
var uncontrolledNodes = /* @__PURE__ */ new WeakMap();
var markerMap = {};
var lockCount = 0;
var unwrapHost = function(node) {
	return node && (node.host || unwrapHost(node.parentNode));
};
var correctTargets = function(parent, targets) {
	return targets.map(function(target) {
		if (parent.contains(target)) return target;
		var correctedTarget = unwrapHost(target);
		if (correctedTarget && parent.contains(correctedTarget)) return correctedTarget;
		console.error("aria-hidden", target, "in not contained inside", parent, ". Doing nothing");
		return null;
	}).filter(function(x) {
		return Boolean(x);
	});
};
/**
* Marks everything except given node(or nodes) as aria-hidden
* @param {Element | Element[]} originalTarget - elements to keep on the page
* @param [parentNode] - top element, defaults to document.body
* @param {String} [markerName] - a special attribute to mark every node
* @param {String} [controlAttribute] - html Attribute to control
* @return {Undo} undo command
*/
var applyAttributeToOthers = function(originalTarget, parentNode, markerName, controlAttribute) {
	var targets = correctTargets(parentNode, Array.isArray(originalTarget) ? originalTarget : [originalTarget]);
	if (!markerMap[markerName]) markerMap[markerName] = /* @__PURE__ */ new WeakMap();
	var markerCounter = markerMap[markerName];
	var hiddenNodes = [];
	var elementsToKeep = /* @__PURE__ */ new Set();
	var elementsToStop = new Set(targets);
	var keep = function(el) {
		if (!el || elementsToKeep.has(el)) return;
		elementsToKeep.add(el);
		keep(el.parentNode);
	};
	targets.forEach(keep);
	var deep = function(parent) {
		if (!parent || elementsToStop.has(parent)) return;
		Array.prototype.forEach.call(parent.children, function(node) {
			if (elementsToKeep.has(node)) deep(node);
			else try {
				var attr = node.getAttribute(controlAttribute);
				var alreadyHidden = attr !== null && attr !== "false";
				var counterValue = (counterMap.get(node) || 0) + 1;
				var markerValue = (markerCounter.get(node) || 0) + 1;
				counterMap.set(node, counterValue);
				markerCounter.set(node, markerValue);
				hiddenNodes.push(node);
				if (counterValue === 1 && alreadyHidden) uncontrolledNodes.set(node, true);
				if (markerValue === 1) node.setAttribute(markerName, "true");
				if (!alreadyHidden) node.setAttribute(controlAttribute, "true");
			} catch (e) {
				console.error("aria-hidden: cannot operate on ", node, e);
			}
		});
	};
	deep(parentNode);
	elementsToKeep.clear();
	lockCount++;
	return function() {
		hiddenNodes.forEach(function(node) {
			var counterValue = counterMap.get(node) - 1;
			var markerValue = markerCounter.get(node) - 1;
			counterMap.set(node, counterValue);
			markerCounter.set(node, markerValue);
			if (!counterValue) {
				if (!uncontrolledNodes.has(node)) node.removeAttribute(controlAttribute);
				uncontrolledNodes.delete(node);
			}
			if (!markerValue) node.removeAttribute(markerName);
		});
		lockCount--;
		if (!lockCount) {
			counterMap = /* @__PURE__ */ new WeakMap();
			counterMap = /* @__PURE__ */ new WeakMap();
			uncontrolledNodes = /* @__PURE__ */ new WeakMap();
			markerMap = {};
		}
	};
};
/**
* Marks everything except given node(or nodes) as aria-hidden
* @param {Element | Element[]} originalTarget - elements to keep on the page
* @param [parentNode] - top element, defaults to document.body
* @param {String} [markerName] - a special attribute to mark every node
* @return {Undo} undo command
*/
var hideOthers = function(originalTarget, parentNode, markerName) {
	if (markerName === void 0) markerName = "data-aria-hidden";
	var targets = Array.from(Array.isArray(originalTarget) ? originalTarget : [originalTarget]);
	var activeParentNode = parentNode || getDefaultParent(originalTarget);
	if (!activeParentNode) return function() {
		return null;
	};
	targets.push.apply(targets, Array.from(activeParentNode.querySelectorAll("[aria-live], script")));
	return applyAttributeToOthers(targets, activeParentNode, markerName, "aria-hidden");
};
// node_modules/reka-ui/dist/shared/useHideOthers.js
/**
* Hides other elements from assistive technology after the target's auto-focus.
* Restores them when the target clears or its owner starts unmounting, before
* focus can return to the background.
*/
function useHideOthers(target) {
	let undo;
	function release() {
		undo?.();
		undo = void 0;
	}
	watch(() => unrefElement(target), async (el, _, onCleanup) => {
		release();
		if (!el) return;
		let cancelled = false;
		onCleanup(() => {
			cancelled = true;
		});
		await nextTick();
		await nextTick();
		if (cancelled) return;
		let isInsideClosedPopover = false;
		try {
			isInsideClosedPopover = !!el?.closest("[popover]:not(:popover-open)");
		} catch {}
		if (!isInsideClosedPopover) {
			agentRegistrar.hiding?.();
			undo = hideOthers(el);
		}
	}, { flush: "sync" });
	onBeforeUnmount(release);
}
export { hideOthers as n, useBodyScrollLock as r, useHideOthers as t };
