import { At as toValue, B as onBeforeUpdate, Ct as ref, D as defineComponent, G as openBlock, H as onMounted, I as nextTick, L as onActivated, M as inject, Mt as unref, Nt as camelize, O as getCurrentInstance, R as onBeforeMount, Rt as toHandlerKey, V as onDeactivated, W as onUpdated, X as renderSlot, _ as computed, kt as toRefs, ot as watch, q as provide, st as watchEffect, tt as useAttrs, ut as withCtx, xt as reactive, y as createBlock, z as onBeforeUnmount } from "./vue.esm-bundler-DFCUl5ut.js";
import { A as useVModel, M as createGlobalState, P as isClient, W as createRekaContext, d as Primitive, h as useForwardExpose, m as useForwardProps, t as PopperRoot_default } from "./PopperRoot-CyBwR_P3.js";
// node_modules/reka-ui/dist/shared/getActiveElement.js
function getActiveElement() {
	let activeElement = document.activeElement;
	if (activeElement == null) return null;
	while (activeElement != null && activeElement.shadowRoot != null && activeElement.shadowRoot.activeElement != null) activeElement = activeElement.shadowRoot.activeElement;
	return activeElement;
}
// node_modules/reka-ui/dist/shared/useEmitAsProps.js
/**
* The `useEmitAsProps` function is a TypeScript utility that converts emitted events into props for a
* Vue component.
*
* @template Name - The event name string union type.
* @template Fn - The emit function type.
*
* @param emit - The `emit` parameter is a function that is used to emit events from a component. It
*
* takes two parameters: `name` which is the name of the event to be emitted, and `...args` which are
* the arguments to be passed along with the event.
* @returns The function `useEmitAsProps` returns an object that maps event names to functions that
* call the `emit` function with the corresponding event name and arguments.
*/
function useEmitAsProps(emit) {
	const vm = getCurrentInstance();
	const events = vm?.type.emits;
	const result = {};
	if (!events?.length) console.warn(`No emitted event found. Please check component: ${vm?.type.__name}`);
	events?.forEach((ev) => {
		result[toHandlerKey(camelize(ev))] = (...arg) => emit(ev, ...arg);
	});
	return result;
}
// node_modules/reka-ui/dist/shared/useFocusGuards.js
/** Number of components which have requested interest to have focus guards */
var count = 0;
/**
* Injects a pair of focus guards at the edges of the whole DOM tree
* to ensure `focusin` & `focusout` events can be caught consistently.
*
* @param enabled Whether the caller needs the guards, e.g. only while a content kept
* mounted when closed is shown, as the guards are tab stops of their own.
*/
function useFocusGuards(enabled = true) {
	watchEffect((cleanupFn) => {
		if (!isClient || !toValue(enabled)) return;
		const edgeGuards = document.querySelectorAll("[data-reka-focus-guard]");
		document.body.insertAdjacentElement("afterbegin", edgeGuards[0] ?? createFocusGuard());
		document.body.insertAdjacentElement("beforeend", edgeGuards[1] ?? createFocusGuard());
		count++;
		cleanupFn(() => {
			if (count === 1) document.querySelectorAll("[data-reka-focus-guard]").forEach((node) => node.remove());
			count--;
		});
	});
}
function createFocusGuard() {
	const element = document.createElement("span");
	element.setAttribute("data-reka-focus-guard", "");
	element.tabIndex = 0;
	element.style.outline = "none";
	element.style.opacity = "0";
	element.style.position = "fixed";
	element.style.pointerEvents = "none";
	return element;
}
// node_modules/reka-ui/dist/shared/useForwardPropsEmits.js
function useForwardPropsEmits(props, emit) {
	const parsedProps = useForwardProps(props);
	const emitsAsProps = emit ? useEmitAsProps(emit) : {};
	return computed(() => ({
		...parsedProps.value,
		...emitsAsProps
	}));
}
// node_modules/reka-ui/dist/shared/useAgentRegistration.js
var KEY = Symbol.for("reka-ui:agent");
var agentRegistrar = globalThis[KEY] ||= {};
function useAgentRegistration(kind, context, props, element, extra) {
	agentRegistrar.root?.(kind, context, props, element, extra);
}
function useAgentItem(rootContext, props, element, part) {
	agentRegistrar.item?.(rootContext, props, element, part);
}
// node_modules/reka-ui/dist/shared/useTriggerId.js
var mountedContents = /* @__PURE__ */ new WeakMap();
function useMountedContents(context) {
	let count = mountedContents.get(context);
	if (!count) {
		count = ref(0);
		mountedContents.set(context, count);
	}
	return count;
}
/**
* Backs the given string properties of a context object with refs, so the context
* keeps its plain `string` types while templates that read those properties
* re-render when they change.
*/
function defineReactiveIds(context, keys) {
	for (const key of keys) {
		const id = ref(context[key]);
		Object.defineProperty(context, key, {
			enumerable: true,
			get: () => id.value,
			set: (value) => {
				id.value = value;
			}
		});
	}
	return context;
}
/**
* Resolves the id a trigger renders and stores it on `context.triggerId`, which the
* related content reads for `aria-labelledby`.
*
* - An `id` the consumer passes to the trigger wins.
* - Otherwise the id already on the context is kept, or `generate` fills it.
* - Once mounted, and after every update, the id the element really rendered wins:
*   with `asChild`, an `id` on the child element overrides the one passed down, and a
*   consumer `id` that changes after mount is picked up.
*/
function useTriggerId(context, element, generate) {
	const attrs = useAttrs();
	let consumerId = attrs.id;
	if (typeof consumerId === "string" && consumerId) context.triggerId = consumerId;
	else if (!context.triggerId && generate) context.triggerId = generate();
	onBeforeUpdate(() => {
		if (attrs.id === consumerId) return;
		consumerId = attrs.id;
		if (typeof consumerId === "string" && consumerId) context.triggerId = consumerId;
	});
	const syncRendered = () => {
		const renderedId = element.value?.id;
		if (renderedId && renderedId !== context.triggerId) context.triggerId = renderedId;
	};
	onMounted(syncRendered);
	onUpdated(syncRendered);
}
/**
* The content-side counterpart of `useTriggerId`: resolves the id a content renders and
* stores it on `context.contentId`, which the related trigger reads for `aria-controls`.
* An element hydrated from server HTML keeps the id of the server render, which wins
* here over an id the client generated differently.
*/
function useContentId(context, element) {
	useTriggerId({
		get triggerId() {
			return context.contentId;
		},
		set triggerId(id) {
			context.contentId = id;
		}
	}, element);
	useContentElement(context, element);
}
/**
* Keeps `context.contentId` on the id `element` rendered, for an element that comes and
* goes while the caller stays mounted. Part of `useContentId`; called on its own when
* the element that carries the id is not the one the caller's own `id` attribute lands on.
*/
function useContentElement(context, element) {
	watch(element, (el) => {
		if (el?.id && el.id !== context.contentId) context.contentId = el.id;
	}, { flush: "post" });
}
/**
* Records that the calling content has rendered `element`, which `useRenderedContentId`
* reads on the trigger side. `key` is an object both sides share: the context that holds
* `contentId`, unless the trigger passes another one.
*
* A mounted content counts while its element is rendered. It stops counting while it
* renders none (an `asChild` content whose slot is empty) and while `KeepAlive` holds it
* deactivated, unless its element stayed in the document, as teleported content does.
*
* The count first changes right before the caller mounts and unmounts, not in
* `onMounted`: the trigger then updates in the same pass that adds or removes the
* content. A write from a mounted hook would re-render the trigger in a second pass,
* which reorders whatever else waits on `nextTick` around an opening content, such as
* moving focus into it. The later checks only write when the content turns out to have
* no element, or gains or loses it while mounted.
*/
function useContentMounted(key, element) {
	const count = useMountedContents(key);
	const instance = getCurrentInstance();
	let isCounted = false;
	const setCounted = (value) => {
		if (value === isCounted) return;
		isCounted = value;
		count.value += value ? 1 : -1;
	};
	let isDeactivated = false;
	const isRendered = () => {
		const el = element.value;
		return !!el && (isDeactivated ? el.isConnected : !!el.parentNode);
	};
	let observer;
	let parent;
	const observe = () => {
		observer ??= new MutationObserver(() => {
			if (!isRendered()) {
				setCounted(false);
				if (isDeactivated) observer.disconnect();
				else instance.proxy?.$forceUpdate();
			} else if (!isDeactivated && element.value.parentNode !== parent) observe();
		});
		observer.disconnect();
		if (isDeactivated) {
			if (isCounted) observer.observe(element.value.getRootNode(), {
				childList: true,
				subtree: true
			});
			return;
		}
		parent = element.value?.parentNode;
		const root = instance.vnode.el;
		for (const node of parent ? [parent] : [root, root?.parentNode]) if (node) observer.observe(node, { childList: true });
	};
	const syncElement = () => {
		setCounted(isRendered());
		observe();
	};
	onBeforeMount(() => {
		for (let parent$1 = instance.parent; parent$1 && !isDeactivated; parent$1 = parent$1.parent) isDeactivated = !!parent$1.isDeactivated;
		setCounted(!isDeactivated);
	});
	onMounted(syncElement);
	watch(element, syncElement, { flush: "post" });
	onActivated(() => {
		isDeactivated = false;
		syncElement();
	});
	onDeactivated(() => {
		isDeactivated = true;
		syncElement();
	});
	onBeforeUnmount(() => {
		observer?.disconnect();
		setCounted(false);
	});
}
/**
* The id a trigger may reference (`aria-controls`, `aria-describedby`): the id the
* content rendered, while a content has its element rendered. `undefined` otherwise, which
* includes the server render and the first render of a hydrating trigger, so that the
* reference is patched onto the trigger once the content exists instead of being left
* as the server wrote it. Needs `useContentMounted` on the content side.
*/
function useRenderedContentId(context, key = context) {
	const count = useMountedContents(key);
	return computed(() => count.value > 0 && context.contentId || void 0);
}
// node_modules/reka-ui/dist/FocusScope/utils.js
var AUTOFOCUS_ON_MOUNT = "focusScope.autoFocusOnMount";
var AUTOFOCUS_ON_UNMOUNT = "focusScope.autoFocusOnUnmount";
var EVENT_OPTIONS = {
	bubbles: false,
	cancelable: true
};
var focusScopeNodes = /* @__PURE__ */ new WeakMap();
/**
* Whether focus has moved on from a scope that is unmounting, given by its container (the
* target of its unmount auto-focus event; read it while the event is dispatched). Focus is
* then on an element that is neither in that scope nor in a scope nested in it: something
* else took it while the scope was closing, typically another layer opened by the same
* interaction, and returning focus to the trigger would take it back from there.
*
* Focus that was merely dropped (on `body`, as when the focused element is removed) has not
* moved on. While a scope around this one is unmounting with it, focus is wherever that
* scope's own handler has just put it, so the answer is the one that scope got beforehand.
*/
function hasFocusLeftScope(container) {
	const ownerDocument = container?.ownerDocument;
	if (!ownerDocument) return false;
	const scope = focusScopeNodes.get(container);
	for (let parent = scope?.parent; parent; parent = parent.parent) if (parent.focusLeftAtUnmount !== void 0) return parent.focusLeftAtUnmount;
	let activeElement = ownerDocument.activeElement;
	while (activeElement?.shadowRoot?.activeElement) activeElement = activeElement.shadowRoot.activeElement;
	if (!activeElement || activeElement === ownerDocument.body || activeElement === ownerDocument.documentElement) return false;
	for (let node = activeElement; node; node = node.parentElement ?? node.getRootNode().host ?? null) {
		if (node === container) return false;
		for (let nested = focusScopeNodes.get(node); nested; nested = nested.parent) if (nested === scope) return false;
	}
	return true;
}
/** Like `Node.contains`, but crosses shadow boundaries by walking up through host elements. */
function containsComposed(container, node) {
	let current = node;
	while (current) {
		if (container.contains(current)) return true;
		current = current.getRootNode().host ?? null;
	}
	return false;
}
/**
* Attempts focusing the first element in a list of candidates.
* Stops when focus has actually moved.
*/
function focusFirst(candidates, { select = false } = {}) {
	const previouslyFocusedElement = getActiveElement();
	for (const candidate of candidates) {
		focus(candidate, { select });
		if (getActiveElement() !== previouslyFocusedElement) return true;
	}
}
/**
* Returns the first and last tabbable elements inside a container.
*/
function getTabbableEdges(container, candidates = getTabbableCandidates(container)) {
	return [findVisible(candidates, container), findVisible([...candidates].reverse(), container)];
}
/**
* Returns a list of potential tabbable candidates.
*
* NOTE: This is only a close approximation. For example it doesn't take into account cases like when
* elements are not visible. This cannot be worked out easily by just reading a property, but rather
* necessitate runtime knowledge (computed styles, etc). We deal with these cases separately.
*
* See: https://developer.mozilla.org/en-US/docs/Web/API/TreeWalker
* Credit: https://github.com/discord/focus-layers/blob/master/src/util/wrapFocus.tsx#L1
*/
function getTabbableCandidates(container) {
	const nodes = [];
	const walker = document.createTreeWalker(container, NodeFilter.SHOW_ELEMENT, { acceptNode: (node) => {
		const isHiddenInput = node.tagName === "INPUT" && node.type === "hidden";
		if (isDisabled(node) || node.hidden || isHiddenInput) return NodeFilter.FILTER_SKIP;
		return node.tabIndex >= 0 ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP;
	} });
	while (walker.nextNode()) nodes.push(walker.currentNode);
	return keepRadioTabStops(nodes, container).sort((a, b) => {
		if (a.tabIndex === b.tabIndex) return 0;
		if (a.tabIndex === 0) return 1;
		if (b.tabIndex === 0) return -1;
		return a.tabIndex - b.tabIndex;
	});
}
/**
* Whether a control is disabled, by its own `disabled` or by a `<fieldset disabled>` around it.
* The `disabled` property does not report the latter, and such a control keeps `tabIndex` 0.
*/
function isDisabled(node) {
	return !!node.disabled || node.matches(":disabled");
}
function isRadioInput(node) {
	return node?.tagName === "INPUT" && node.type === "radio";
}
/** Whether `a` and `b` are radios of the same named group: same `name`, form owner and root. */
function isSameRadioGroup(a, b) {
	return isRadioInput(a) && isRadioInput(b) && a.name !== "" && a.name === b.name && a.form === b.form && a.getRootNode() === b.getRootNode();
}
/**
* A native radio group is a single tab stop: its checked radio, or any of its radios when
* none is checked. The other radios still report `tabIndex` 0, so drop them from `candidates`.
* Only a checked radio that is itself a visible candidate counts, so a group whose checked
* radio can't be tabbed to (or sits outside the container) keeps its other radios.
* The focused radio is kept even when it is not its group's tab stop (it can be focused
* from script), so that Tab is worked out from where focus actually is.
*/
function keepRadioTabStops(candidates, container) {
	const checkedRadios = candidates.filter((candidate) => isRadioInput(candidate) && candidate.checked && candidate.name !== "" && !isHidden(candidate, { upTo: container }));
	if (!checkedRadios.length) return candidates;
	const focusedElement = getActiveElement();
	return candidates.filter((candidate) => !isRadioInput(candidate) || candidate === focusedElement || checkedRadios.includes(candidate) || !checkedRadios.some((checked) => isSameRadioGroup(checked, candidate)));
}
/**
* Returns the tab stops that follow `element` in `candidates`, which are given in tabbing order.
* A native radio group is entered at its checked radio or, with nothing checked, at its first
* radio in tabbing order that can be seen. Its other radios are not tab stops, so Tab from a
* radio never lands on an unchecked radio of the same group. A radio that is not a candidate
* itself (e.g. `tabindex="-1"`) is placed at the radio of its group that is.
*/
function getTabStopsAfter(candidates, element) {
	let index = candidates.indexOf(element);
	if (index === -1) index = candidates.findIndex((candidate) => isSameRadioGroup(candidate, element));
	const groups = isRadioInput(element) ? [element] : [];
	return candidates.filter((candidate, i) => {
		if (!isRadioInput(candidate) || candidate.name === "") return i > index;
		if (isHidden(candidate, {})) return false;
		if (!candidate.checked && groups.some((radio) => isSameRadioGroup(radio, candidate))) return false;
		groups.push(candidate);
		return i > index;
	});
}
/**
* Returns the first visible element in a list.
* NOTE: Only checks visibility up to the `container`.
*/
function findVisible(elements, container) {
	for (const element of elements) if (!isHidden(element, { upTo: container })) return element;
}
function isHidden(node, { upTo }) {
	if (getComputedStyle(node).visibility === "hidden") return true;
	while (node) {
		if (upTo !== void 0 && node === upTo) return false;
		if (getComputedStyle(node).display === "none") return true;
		node = node.parentElement;
	}
	return false;
}
function isSelectableInput(element) {
	return element instanceof HTMLInputElement && "select" in element;
}
function focus(element, { select = false } = {}) {
	if (element && element.focus) {
		const previouslyFocusedElement = getActiveElement();
		element.focus({ preventScroll: true });
		if (element !== previouslyFocusedElement && isSelectableInput(element) && select) element.select();
	}
}
// node_modules/reka-ui/dist/FocusScope/stack.js
var useFocusStackState = createGlobalState(() => {
	return ref([]);
});
function createFocusScopesStack() {
	/** A stack of focus scopes, with the active one at the top */
	const stack = useFocusStackState();
	return {
		add(focusScope) {
			const activeFocusScope = stack.value[0];
			if (focusScope !== activeFocusScope) activeFocusScope?.pause();
			stack.value = arrayRemove(stack.value, focusScope);
			stack.value.unshift(focusScope);
			focusScope.resume();
		},
		remove(focusScope) {
			stack.value = arrayRemove(stack.value, focusScope);
			stack.value[0]?.resume();
		}
	};
}
function arrayRemove(array, item) {
	const updatedArray = [...array];
	const index = updatedArray.indexOf(item);
	if (index !== -1) updatedArray.splice(index, 1);
	return updatedArray;
}
// node_modules/reka-ui/dist/FocusScope/FocusScope.js
var FOCUS_SCOPE_NODE_KEY = Symbol("FocusScopeNode");
var FocusScope_default = /* @__PURE__ */ defineComponent({
	__name: "FocusScope",
	props: {
		loop: {
			type: Boolean,
			required: false,
			default: false
		},
		trapped: {
			type: Boolean,
			required: false,
			default: false
		},
		present: {
			type: Boolean,
			required: false,
			default: true
		},
		asChild: {
			type: Boolean,
			required: false
		},
		as: {
			type: [
				String,
				Object,
				Function
			],
			required: false
		}
	},
	emits: ["mountAutoFocus", "unmountAutoFocus"],
	setup(__props, { emit: __emit }) {
		const props = __props;
		const emits = __emit;
		const { currentRef, currentElement } = useForwardExpose();
		const lastFocusedElementRef = ref(null);
		const focusScopesStack = createFocusScopesStack();
		const scopeNode = { parent: inject(FOCUS_SCOPE_NODE_KEY, void 0) };
		provide(FOCUS_SCOPE_NODE_KEY, scopeNode);
		watch(currentElement, (container) => {
			if (container) focusScopeNodes.set(container, scopeNode);
		}, { immediate: true });
		const focusScope = /*#__PURE__*/ reactive({
			paused: false,
			pause() {
				this.paused = true;
			},
			resume() {
				this.paused = false;
				recoverRemovedFocus();
			}
		});
		function recoverRemovedFocus() {
			const container = currentElement.value;
			const lastFocusedElement = lastFocusedElementRef.value;
			if (!props.trapped || focusScope.paused || !container || lastFocusedElement === null) return;
			const activeElement = getActiveElement();
			if (activeElement && containsComposed(container, activeElement)) {
				lastFocusedElementRef.value = activeElement;
				return;
			}
			if (!container.contains(lastFocusedElement)) focus(container);
		}
		watchEffect((cleanupFn) => {
			if (!isClient) return;
			const container = currentElement.value;
			if (!props.trapped) return;
			const ownerDocument = container?.ownerDocument ?? document;
			const root = container ? container.getRootNode() : ownerDocument;
			function handleFocusIn(event) {
				if (focusScope.paused || !container) return;
				const target = event.target;
				if (container.contains(target)) lastFocusedElementRef.value = target;
				else focus(lastFocusedElementRef.value, { select: true });
			}
			function handleFocusOut(event) {
				if (focusScope.paused || !container) return;
				const relatedTarget = event.relatedTarget;
				if (relatedTarget === null) return;
				if (!container.contains(relatedTarget)) focus(lastFocusedElementRef.value, { select: true });
			}
			function handleMutations(mutations) {
				if (mutations.some((m) => m.removedNodes.length > 0)) recoverRemovedFocus();
			}
			function handleDocumentFocusIn(event) {
				if (focusScope.paused || !container) return;
				const target = event.composedPath()[0];
				if (!containsComposed(container, target)) focus(lastFocusedElementRef.value, { select: true });
			}
			root.addEventListener("focusin", handleFocusIn);
			root.addEventListener("focusout", handleFocusOut);
			if (root !== ownerDocument) ownerDocument.addEventListener("focusin", handleDocumentFocusIn);
			const mutationObserver = new MutationObserver(handleMutations);
			if (container) mutationObserver.observe(container, {
				childList: true,
				subtree: true
			});
			cleanupFn(() => {
				root.removeEventListener("focusin", handleFocusIn);
				root.removeEventListener("focusout", handleFocusOut);
				if (root !== ownerDocument) ownerDocument.removeEventListener("focusin", handleDocumentFocusIn);
				mutationObserver.disconnect();
			});
		});
		function dispatchMountAutoFocus(container, previouslyFocusedElement) {
			const mountEvent = new CustomEvent(AUTOFOCUS_ON_MOUNT, EVENT_OPTIONS);
			const handleMountAutoFocus = (ev) => emits("mountAutoFocus", ev);
			container.addEventListener(AUTOFOCUS_ON_MOUNT, handleMountAutoFocus);
			container.dispatchEvent(mountEvent);
			container.removeEventListener(AUTOFOCUS_ON_MOUNT, handleMountAutoFocus);
			if (!mountEvent.defaultPrevented) {
				focusFirst(getTabbableCandidates(container), { select: true });
				if (getActiveElement() === previouslyFocusedElement) focus(container);
			}
		}
		watchEffect(async (cleanupFn) => {
			const container = currentElement.value;
			let isStale = false;
			cleanupFn(() => {
				isStale = true;
			});
			await nextTick();
			if (!container || isStale) return;
			if (props.present !== false) focusScopesStack.add(focusScope);
			const previouslyFocusedElement = getActiveElement();
			if (!container.contains(previouslyFocusedElement) && props.present !== false) dispatchMountAutoFocus(container, previouslyFocusedElement);
			cleanupFn(() => {
				const unmountEvent = new CustomEvent(AUTOFOCUS_ON_UNMOUNT, EVENT_OPTIONS);
				const unmountEventHandler = (ev) => {
					emits("unmountAutoFocus", ev);
				};
				container.addEventListener(AUTOFOCUS_ON_UNMOUNT, unmountEventHandler);
				scopeNode.focusLeftAtUnmount = hasFocusLeftScope(container);
				container.dispatchEvent(unmountEvent);
				container.setAttribute("data-focus-scope-unmounting", "");
				setTimeout(() => {
					if (!unmountEvent.defaultPrevented && !hasFocusLeftScope(container)) focus(previouslyFocusedElement ?? document.body, { select: true });
					container.removeEventListener(AUTOFOCUS_ON_UNMOUNT, unmountEventHandler);
					focusScopesStack.remove(focusScope);
					container.removeAttribute("data-focus-scope-unmounting");
					scopeNode.focusLeftAtUnmount = void 0;
				}, 0);
			});
		});
		watch(() => props.present, async (present, prevPresent) => {
			if (!isClient) return;
			if (present === false && prevPresent === true) {
				focusScopesStack.remove(focusScope);
				return;
			}
			if (present !== true || prevPresent !== false) return;
			focusScopesStack.add(focusScope);
			await nextTick();
			const container = currentElement.value;
			if (!container) return;
			const previouslyFocusedElement = getActiveElement();
			if (!container.contains(previouslyFocusedElement)) dispatchMountAutoFocus(container, previouslyFocusedElement);
		});
		function handleKeyDown(event) {
			if (!props.loop && !props.trapped) return;
			if (focusScope.paused) return;
			const isTabKey = event.key === "Tab" && !event.altKey && !event.ctrlKey && !event.metaKey;
			const focusedElement = getActiveElement();
			if (isTabKey && focusedElement) {
				const container = event.currentTarget;
				const candidates = getTabbableCandidates(container);
				const [first, last] = getTabbableEdges(container, candidates);
				if (!(first && last)) {
					if (focusedElement === container) event.preventDefault();
				} else if (!findVisible(getTabStopsAfter(event.shiftKey ? [...candidates].reverse() : candidates, focusedElement), container)) {
					event.preventDefault();
					if (props.loop) focus(event.shiftKey ? last : first, { select: true });
				}
			}
		}
		return (_ctx, _cache) => {
			return openBlock(), createBlock(unref(Primitive), {
				ref_key: "currentRef",
				ref: currentRef,
				tabindex: "-1",
				"as-child": __props.asChild,
				as: __props.as,
				onKeydown: handleKeyDown
			}, {
				default: withCtx(() => [renderSlot(_ctx.$slots, "default")]),
				_: 3
			}, 8, ["as-child", "as"]);
		};
	}
});
// node_modules/reka-ui/dist/Popover/PopoverRoot.js
var [injectPopoverRootContext, providePopoverRootContext] = /*#__PURE__*/ createRekaContext("PopoverRoot");
var PopoverRoot_default = /* @__PURE__ */ defineComponent({
	__name: "PopoverRoot",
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
		modal: {
			type: Boolean,
			required: false,
			default: false
		},
		unmountOnHide: {
			type: Boolean,
			required: false,
			default: true
		}
	},
	emits: ["update:open"],
	setup(__props, { emit: __emit }) {
		const props = __props;
		const emit = __emit;
		const { modal, unmountOnHide } = toRefs(props);
		const open = useVModel(props, "open", emit, {
			defaultValue: props.defaultOpen,
			passive: props.open === void 0
		});
		useAgentRegistration("popover", providePopoverRootContext(defineReactiveIds({
			contentId: "",
			triggerId: "",
			modal,
			open,
			unmountOnHide,
			onOpenChange: (value) => {
				open.value = value;
			},
			onOpenToggle: () => {
				open.value = !open.value;
			},
			triggerElement: ref(),
			hasCustomAnchor: ref(false)
		}, ["triggerId", "contentId"])), props);
		return (_ctx, _cache) => {
			return openBlock(), createBlock(unref(PopperRoot_default), { scope: "popover" }, {
				default: withCtx(() => [renderSlot(_ctx.$slots, "default", {
					open: unref(open),
					close: () => open.value = false
				})]),
				_: 3
			});
		};
	}
});
export { getActiveElement as _, hasFocusLeftScope as a, useContentMounted as c, agentRegistrar as d, useAgentItem as f, useEmitAsProps as g, useFocusGuards as h, containsComposed as i, useRenderedContentId as l, useForwardPropsEmits as m, injectPopoverRootContext as n, defineReactiveIds as o, useAgentRegistration as p, FocusScope_default as r, useContentId as s, PopoverRoot_default as t, useTriggerId as u };
