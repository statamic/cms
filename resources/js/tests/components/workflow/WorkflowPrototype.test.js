import { mount } from '@vue/test-utils';
import { beforeEach, expect, test, vi } from 'vitest';
import { nextTick } from 'vue';
import * as Globals from '@/bootstrap/globals';
import {
    workflow,
    recordSuggestion,
    resolveSuggestion,
    suggestionsFor,
    startThread,
    activeThread,
    threadsFor,
    startAgain,
    selection,
    watchSelections,
    stopWatchingSelections,
    commentOnSelection,
    allSuggestionsFor,
    forgetAccepted,
    suggesting,
    reply,
    editComment,
    deleteComment,
    setResolved,
    clearResolved,
} from '@/components/workflow/use-workflow.js';
import WorkflowCommentBox from '@/components/workflow/WorkflowCommentBox.vue';
import WorkflowThread from '@/components/workflow/WorkflowThread.vue';
import WorkflowFieldControls from '@/components/workflow/WorkflowFieldControls.vue';
import WorkflowComments from '@/components/workflow/WorkflowComments.vue';

// jsdom has no CSS.escape or scrollIntoView, which the components use
globalThis.CSS ??= {};
CSS.escape ??= (value) => value;
Element.prototype.scrollIntoView ??= () => {};

// Prototype: the review workflow's mocked state and its pieces

Object.keys(Globals).forEach((fn) => (window[fn] = Globals[fn]));
const translate = (key, replace = {}) => Object.entries(replace).reduce((text, [k, v]) => text.replace(`:${k}`, v), key);

const ref = 'entry::test';
const global = { directives: { tooltip: {} }, mocks: { __: (...args) => translate(...args) } };

beforeEach(() => {
    globalThis.__ = translate;
    startAgain(ref);
    workflow.role = 'writer';
    workflow.composing = null;
});

test('a suggestion keeps the first value, and goes once typed back', () => {
    recordSuggestion(ref, 'intro', 'Old', 'New');
    recordSuggestion(ref, 'intro', 'New', 'Newer');
    expect(suggestionsFor(ref).intro).toMatchObject({ before: 'Old', after: 'Newer', by: 'Erin' });

    recordSuggestion(ref, 'intro', 'Newer', 'Old');
    expect(suggestionsFor(ref).intro).toBeUndefined();
});

test('resolving a suggestion removes it and logs it', () => {
    recordSuggestion(ref, 'title', 'A', 'B');
    workflow.role = 'approver';
    expect(resolveSuggestion(ref, 'title', false)).toMatchObject({ before: 'A' });
    expect(suggestionsFor(ref).title).toBeUndefined();
    expect(workflow.activity[ref].at(-1)).toMatchObject({ type: 'rejected', by: 'Jason', text: 'title' });
});

test('typing @ lists people, Enter picks one, Enter again sends', async () => {
    const wrapper = mount(WorkflowCommentBox, { global, attachTo: document.body });
    const textarea = wrapper.find('textarea');

    textarea.element.value = 'Can you check @Ja';
    textarea.element.setSelectionRange(17, 17);
    await textarea.trigger('input');
    expect(wrapper.findAll('[role="option"]').map((o) => o.text())).toEqual(['@Jason', '@Jack']);

    await textarea.trigger('keydown', { key: 'ArrowDown' });
    await textarea.trigger('keydown', { key: 'Enter' });
    expect(textarea.element.value).toBe('Can you check @Jack ');
    expect(wrapper.find('[role="listbox"]').exists()).toBe(false);

    await textarea.trigger('keydown', { key: 'Enter' });
    expect(wrapper.emitted('send')[0]).toEqual(['Can you check @Jack']);
    wrapper.unmount();
});

test('Esc in the comment box cancels, but first closes the mention list', async () => {
    const wrapper = mount(WorkflowCommentBox, { global, attachTo: document.body });
    const textarea = wrapper.find('textarea');
    textarea.element.value = '@';
    textarea.element.setSelectionRange(1, 1);
    await textarea.trigger('input');
    await textarea.trigger('keydown', { key: 'Escape' });
    expect(wrapper.emitted('cancel')).toBeUndefined();
    await textarea.trigger('keydown', { key: 'Escape' });
    expect(wrapper.emitted('cancel')).toHaveLength(1);
    wrapper.unmount();
});

test('a thread picks out @mentions, takes replies, and folds when resolved', async () => {
    const thread = startThread(ref, { path: 'intro', label: 'Intro', quote: 'pruning', text: 'Is this on @Jason?' });
    const wrapper = mount(WorkflowThread, { props: { thread: threadsFor(ref)[0] }, global });

    expect(wrapper.text()).toContain('pruning');
    expect(wrapper.find('.text-blue-700').text()).toBe('@Jason');

    await wrapper.find('button[aria-label="Resolve"]').trigger('click');
    expect(threadsFor(ref)[0].resolved).toBe(true);
    expect(wrapper.text()).toContain('Reopen');
    expect(thread.id).toBeTruthy();
});

test('the approver can accept or reject a field’s suggestion, and rejecting puts the old value back', async () => {
    recordSuggestion(ref, 'title', 'Spring newsletter', 'Spring newsletter: April');
    workflow.role = 'approver';
    const wrapper = mount(WorkflowFieldControls, { props: { part: 'label', reference: ref, path: 'title', label: 'Title' }, global });

    expect(wrapper.text()).toContain('Suggested by Erin');
    // Accept and Reject only show once the badge is open
    expect(wrapper.find('[data-workflow-reject]').exists()).toBe(false);
    await wrapper.find('button[aria-expanded]').trigger('click');
    await wrapper.find('[data-workflow-reject]').trigger('click');
    expect(wrapper.emitted('set-value')[0]).toEqual(['Spring newsletter']);
    expect(suggestionsFor(ref).title).toBeUndefined();
});

test('the writer sees their own suggestion with Undo, and a word diff under the field', async () => {
    recordSuggestion(ref, 'intro', 'New seeds are in', 'New seeds are in. Booking opens Monday.');
    const label = mount(WorkflowFieldControls, { props: { part: 'label', reference: ref, path: 'intro' }, global });
    expect(label.text()).toContain('Your suggestion');
    expect(label.text()).not.toContain('Undo');

    // Closed to start with; the badge opens it, under the field when there's no text box to lay it over, and shows Undo
    const below = mount(WorkflowFieldControls, { props: { part: 'below', reference: ref, path: 'intro' }, global });
    expect(below.findAll('.bg-green-100')).toHaveLength(0);
    await label.find('button[aria-expanded]').trigger('click');
    expect(label.text()).toContain('Undo');
    expect(label.find('[data-workflow-accept]').exists()).toBe(false);
    expect(below.findAll('.bg-green-100').map((s) => s.text())).toEqual(['Booking opens Monday.']);
    expect(below.find('.line-through').exists()).toBe(false);
});

test('a field’s comment button starts a thread, quoting what’s selected', async () => {
    document.body.innerHTML = '<div id="field_base_intro"><textarea>New seeds are in</textarea></div>';
    const textarea = document.querySelector('textarea');
    textarea.setSelectionRange(4, 9);
    const wrapper = mount(WorkflowFieldControls, { props: { part: 'tab', reference: ref, path: 'intro', label: 'Intro', fieldId: 'field_base_intro' }, global });

    await wrapper.find('button[aria-label="Comment on Intro"]').trigger('click');
    expect(workflow.composing).toMatchObject({ path: 'intro', label: 'Intro', quote: 'seeds' });

    const list = mount(WorkflowComments, { props: { reference: ref, path: 'intro' }, global, attachTo: document.body });
    await nextTick();
    expect(list.text()).toContain('On Intro');
    list.findComponent(WorkflowCommentBox).vm.$emit('send', 'Which seeds?');
    await nextTick();
    expect(threadsFor(ref)[0]).toMatchObject({ path: 'intro', quote: 'seeds', comments: [{ text: 'Which seeds?', by: 'Erin' }] });
    expect(workflow.composing).toBe(null);
    list.unmount();
});

test('selecting words in a field offers a Comment button there, which starts a quoting thread', async () => {
    document.body.innerHTML = '<div data-workflow-field="intro" data-workflow-label="Intro"><textarea>New seeds are in</textarea></div>';
    const textarea = document.querySelector('textarea');
    // jsdom doesn't lay text out, so give the measured copy's selected words a box
    const rects = HTMLElement.prototype.getClientRects;
    HTMLElement.prototype.getClientRects = function () {
        return this.tagName === 'SPAN' ? [{ left: 40, right: 80, top: 10, width: 40 }] : [];
    };
    watchSelections();
    textarea.focus();
    textarea.setSelectionRange(4, 9);
    document.dispatchEvent(new Event('selectionchange'));
    expect(selection.value).toMatchObject({ path: 'intro', label: 'Intro', quote: 'seeds', end: { x: 80, y: 10 } });

    const wrapper = mount(WorkflowFieldControls, { props: { part: 'selection', reference: ref, path: 'intro', label: 'Intro' }, global });
    expect(wrapper.find('[data-workflow-selection-button]').exists()).toBe(true);

    commentOnSelection();
    expect(workflow.composing).toMatchObject({ path: 'intro', quote: 'seeds', trigger: textarea });
    expect(selection.value).toBe(null);

    // Collapsing the selection takes the button away
    textarea.setSelectionRange(2, 2);
    document.dispatchEvent(new Event('selectionchange'));
    expect(selection.value).toBe(null);
    stopWatchingSelections();
    HTMLElement.prototype.getClientRects = rects;
});

test('the sidebar cards list suggestions and what has happened', async () => {
    const { default: WorkflowSuggestions } = await import('@/components/workflow/WorkflowSuggestions.vue');
    const { default: WorkflowActivity } = await import('@/components/workflow/WorkflowActivity.vue');
    recordSuggestion(ref, 'title', 'A', 'B');
    recordSuggestion(ref, 'intro', 'C', 'D');
    startThread(ref, { path: 'intro', label: 'Intro', text: 'Hmm' });
    workflow.role = 'approver';

    const suggestions = mount(WorkflowSuggestions, { props: { reference: ref, labels: { title: 'Title', intro: 'Intro' } }, global });
    expect(suggestions.text()).toContain('Title');
    expect(suggestions.text()).toContain('Accept all');
    await suggestions.findAll('button').find((b) => b.text() === 'Reject all').trigger('click');
    expect(suggestions.emitted('set-value')).toEqual([['title', 'A'], ['intro', 'C']]);

    const activity = mount(WorkflowActivity, { props: { reference: ref, labels: { title: 'Title', intro: 'Intro' } }, global });
    expect(activity.text()).toContain('Jason rejected the suggestion on Title');
    expect(activity.text()).toContain('Erin commented on Intro');
});

test('an accepted suggestion stays in the form until it’s saved', () => {
    recordSuggestion(ref, 'intro', 'A', 'B');
    workflow.role = 'approver';
    resolveSuggestion(ref, 'intro', true);
    expect(suggestionsFor(ref).intro).toBeUndefined();
    expect(allSuggestionsFor(ref).intro).toMatchObject({ after: 'B', accepted: true });
    expect(resolveSuggestion(ref, 'intro', false)).toBeUndefined();

    forgetAccepted(ref);
    expect(allSuggestionsFor(ref).intro).toBeUndefined();
});

test('the badge lays the suggestion over the field’s text box, and editing the field puts it away', async () => {
    recordSuggestion(ref, 'title', 'Spring newsletter', 'Spring newsletter: April');
    const host = document.createElement('div');
    host.dataset.workflowField = 'title';
    host.innerHTML = '<input value="Spring newsletter: April">';
    document.body.append(host);
    const label = mount(WorkflowFieldControls, { props: { part: 'label', reference: ref, path: 'title' }, global });
    const field = mount(WorkflowFieldControls, { props: { part: 'field', reference: ref, path: 'title' }, global, attachTo: host });
    const below = mount(WorkflowFieldControls, { props: { part: 'below', reference: ref, path: 'title' }, global });

    await label.find('button[aria-expanded]').trigger('click');
    await nextTick();
    await nextTick();
    expect(host.querySelector('[aria-hidden="true"]')?.textContent).toContain('April');
    expect(below.find('.bg-green-100').exists()).toBe(false);

    host.querySelector('input').dispatchEvent(new FocusEvent('focusin', { bubbles: true }));
    await nextTick();
    expect(host.querySelector('[aria-hidden="true"]')).toBe(null);
    expect(label.find('button[aria-expanded]').attributes('aria-expanded')).toBe('false');
    field.unmount();
    host.remove();
});

test('a writer suggests, and a reviewer edits directly', () => {
    workflow.role = 'writer';
    expect(suggesting()).toBe(true);
    workflow.role = 'approver';
    expect(suggesting()).toBe(false);
});

test('clicking a thread lights up its words until you click elsewhere, and its quote scrolls to them and puts you in the reply box', async () => {
    document.body.innerHTML = '<div data-workflow-field="intro"><textarea>New seeds are in</textarea></div>';
    const thread = startThread(ref, { path: 'intro', label: 'Intro', quote: 'seeds', text: 'Which seeds?' });
    const wrapper = mount(WorkflowThread, { props: { thread }, global, attachTo: document.body });

    activeThread.value = null;
    await wrapper.trigger('mouseenter');
    expect(activeThread.value).toBe(null);
    await wrapper.trigger('click');
    expect(activeThread.value).toBe(thread.id);
    await wrapper.trigger('pointerdown');
    expect(activeThread.value).toBe(thread.id);
    document.body.dispatchEvent(new Event('pointerdown', { bubbles: true }));
    expect(activeThread.value).toBe(null);

    const field = document.querySelector('[data-workflow-field]');
    field.scrollIntoView = vi.fn();
    const quote = wrapper.find('button');
    quote.element.focus();
    await quote.trigger('click');
    expect(field.scrollIntoView).toHaveBeenCalledWith({ block: 'center', behavior: 'smooth' });
    expect(document.activeElement).toBe(wrapper.find('[data-workflow-comment-box]').element);
    wrapper.unmount();
});

test('clearing resolved threads leaves open ones, and other fields’, alone', () => {
    const open = startThread(ref, { path: 'intro', label: 'Intro', text: 'Open' });
    const resolved = startThread(ref, { path: 'intro', label: 'Intro', text: 'Resolved' });
    const elsewhere = startThread(ref, { path: 'title', label: 'Title', text: 'Resolved elsewhere' });
    setResolved(resolved, true);
    setResolved(elsewhere, true);

    clearResolved(ref, 'intro');
    expect(threadsFor(ref).map((t) => t.id).sort()).toEqual([open.id, elsewhere.id].sort());
});

test('editing a comment marks it edited, and deleting a thread’s last comment deletes the thread', () => {
    const thread = startThread(ref, { path: 'intro', label: 'Intro', text: 'First' });
    reply(thread, 'Second');

    editComment(thread.comments[0], 'First, fixed');
    expect(thread.comments[0]).toMatchObject({ text: 'First, fixed', edited: true });

    expect(deleteComment(thread, thread.comments[1])).toBe(false);
    expect(threadsFor(ref)).toHaveLength(1);
    expect(deleteComment(thread, thread.comments[0])).toBe(true);
    expect(threadsFor(ref)).toHaveLength(0);
});

test('neighbouring words changed the same way come as one part of a diff', async () => {
    const { default: diffWords } = await import('@/components/workflow/diff-words.js');

    expect(diffWords('Volunteer evenings carry on.', 'evenings carry on. This is an edit')).toEqual([
        { text: 'Volunteer', type: 'removed' },
        { text: 'evenings carry on.', type: 'same' },
        { text: 'This is an edit', type: 'added' },
    ]);
});
