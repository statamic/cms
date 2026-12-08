<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { workflow, people, startAgain, focusOn, recordSuggestion, startThread, reply, submitForReview } from './use-workflow.js';

// Prototype: buttons at the bottom of the nav that play out a user interaction, for demoing this branch. Each one runs a scripted run of
// clicks, typing and waits against the real page, as if someone were using it. The last one run gets a purple dot.
//

// The demos are at the bottom of the nav, so once one is clicked, jump the nav back to the top, so it looks as it normally would.
// The demo starts a moment later, so you see the page settle first. Clicking another in the meantime starts that one instead.
let starting = null;
const delay = 1500;

// The demo run last, marked with a purple dot in the nav so you can see where you are in the list
const lastRun = ref(null);

// Scrolling back up shows the nav's scrollbar, which flashes in and out. So it's hidden for the length of the scroll, and back to normal after.
function hideScrollbarWhileScrolling(nav) {
    const done = () => nav.classList.remove('workflow-demos-scrolling');
    nav.classList.add('workflow-demos-scrolling');
    nav.addEventListener('scrollend', done, { once: true });
    setTimeout(done, 1000);
    nav.scrollTo({ top: 0 });
    // Already at the top, so there's no scroll to wait for
    if (nav.scrollTop === 0) done();
}

function play(event, item) {
    const nav = event.currentTarget.closest('.nav-main');
    if (nav) hideScrollbarWhileScrolling(nav);
    lastRun.value = item.label;
    clearTimeout(starting);
    starting = setTimeout(() => item.run(helpers), delay);
}

// For writing a run: wait, click, and type a letter at a time. They act on the real page, so the components do what they'd do for a user.
const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const helpers = {
    wait,
    // Waits for something to appear, then returns it
    async find(selector, timeout = 5000) {
        for (let waited = 0; waited < timeout; waited += 100) {
            const element = document.querySelector(selector);
            if (element) return element;
            await wait(100);
        }
        throw new Error(`Demo couldn't find ${selector}`);
    },
    // Waits for a button with this text, as the workflow's buttons have no ids
    async button(text, timeout = 5000) {
        for (let waited = 0; waited < timeout; waited += 100) {
            const match = [...document.querySelectorAll('button')].find((b) => b.textContent.trim() === text && !b.disabled);
            if (match) return match;
            await wait(100);
        }
        throw new Error(`Demo couldn't find the ${text} button`);
    },
    async click(selector) {
        const element = typeof selector === 'string' ? await helpers.find(selector) : selector;
        element.focus?.();
        element.click();
        await wait(300);
    },
    // Types on the end of what's in the input already
    async append(selector, text, perLetter = 45) {
        const input = typeof selector === 'string' ? await helpers.find(selector) : selector;
        focusOn(input);
        const setter = Object.getOwnPropertyDescriptor(Object.getPrototypeOf(input), 'value').set;
        for (const letter of text) {
            setter.call(input, input.value + letter);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            await wait(perLetter);
        }
    },
    // Selects some words in an input, as if dragged over
    async select(selector, words) {
        const input = typeof selector === 'string' ? await helpers.find(selector) : selector;
        const start = input.value.indexOf(words);
        focusOn(input);
        input.setSelectionRange(start, start + words.length);
        await wait(500);
    },
    // Selects some words in rich text (Bard), as if dragged over
    async selectRich(selector, words) {
        const editor = await helpers.find(selector);
        focusOn(editor);
        const walker = document.createTreeWalker(editor, NodeFilter.SHOW_TEXT);
        for (let node = walker.nextNode(); node; node = walker.nextNode()) {
            const i = node.data.indexOf(words);
            if (i < 0) continue;
            const range = new Range();
            range.setStart(node, i);
            range.setEnd(node, i + words.length);
            window.getSelection().removeAllRanges();
            window.getSelection().addRange(range);
            break;
        }
        await wait(700);
    },
    // Presses a key in whatever has focus
    async press(key) {
        document.activeElement.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true }));
        await wait(300);
    },
    async type(selector, text, perLetter = 45) {
        const input = typeof selector === 'string' ? await helpers.find(selector) : selector;
        focusOn(input);
        let value = '';
        for (const letter of text) {
            value += letter;
            // The native setter, so Vue's v-model sees the change
            Object.getOwnPropertyDescriptor(Object.getPrototypeOf(input), 'value').set.call(input, value);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            await wait(perLetter);
        }
    },
};

// Each section is a title and its demos. A demo is a label (short enough for one line, about 18 characters), a longer description for the
// tooltip, and run, which gets the helpers above.
// The demo entry, in statamic-cp's Prototype Workflow Articles collection: the autumn open day page, with a long title and six tabs, so the
// demos show the screen at its busiest
const entryId = '9d3e7a12-5c48-4f0b-8e61-3b2a7c9f1d04';
const entryReference = `entry::${entryId}`;
// The field's input sits in its [data-workflow-field] box; its label row is further up, in the field's root
const intro = '[data-workflow-field="intro"] textarea';
const title = '[data-workflow-field="title"] input';
const inField = (path, selector) => document.querySelector(`[data-workflow-field="${path}"]`)?.closest('[data-ui-input-group]')?.querySelector(selector);

// Switches who you're viewing as and opens the demo entry (or another one)
async function openAs(role, { wait }, id = entryId) {
    workflow.role = role;
    // Wait for the entry's form to be a new one, as the page you're on might already have an Intro
    const before = document.querySelector(intro);
    router.visit(cp_url(`collections/workflow_articles/entries/${id}`));
    for (let waited = 0; waited < 8000; waited += 100) {
        const now = document.querySelector(intro);
        if (now && now !== before && location.pathname.includes(id)) break;
        await wait(100);
    }
    await wait(500);
}

// Writes a comment, typing "@" and a few letters, then picking the person from the list
async function writeComment(h, before, name, after) {
    const box = await h.find('[data-workflow-comment-box]:not([aria-label="Reply"])');
    await h.type(box, before);
    await h.append(box, `@${name.slice(0, 2)}`);
    await h.wait(600);
    await h.press('Enter');
    await h.append(box, after);
    await h.wait(400);
    await h.press('Enter');
}

// A busy entry, for judging the screen at its worst: a long title, a draft, five reviewers, suggestions on every field and a pile of comments
const busyId = '9d3e7a12-5c48-4f0b-8e61-3b2a7c9f1d04';
const busyReference = `entry::${busyId}`;
function fillBusyEntry({ submitted }) {
    startAgain(busyReference);
    workflow.role = 'writer';
    const title = 'Everything you need to know about the community garden’s autumn open day, plant swap and volunteer evenings';
    recordSuggestion(busyReference, 'title', title, `${title}, plus the new beekeeping taster sessions`);
    const introText = 'The open day is on Saturday 18 October from ten till four. There’s a plant swap in the greenhouse, apple pressing by the orchard, and a stall from the beekeepers. Volunteer evenings carry on every Wednesday until the clocks go back.';
    recordSuggestion(busyReference, 'intro', introText, introText.replace('ten till four', 'ten till five'));
    const comments = [
        ['intro', 'Intro', 'ten till four', 'Is it four or five this year? The poster says five.'],
        ['intro', 'Intro', 'apple pressing by the orchard', 'Do we still have the press, or is it on loan again?'],
        ['title', 'Title', 'volunteer evenings', 'This title is getting very long. Can we cut it down?'],
        [null, null, null, 'Can we add a photo from last year’s open day?'],
        [null, null, null, 'Duncan, could you check the beekeepers are confirmed?'],
        ['body', 'Body', 'tea and cake', 'Who’s bringing the cake this time?'],
        [null, null, null, 'We should mention parking. It was a nightmare last year.'],
    ];
    for (const [path, label, quote, text] of comments) {
        const thread = startThread(busyReference, { path, label, quote, text });
        reply(thread, 'Good question, I’ll find out and come back to you.');
    }
    if (submitted) {
        submitForReview(busyReference, 'Updated the times and added the beekeeping sessions. A few questions for you in the comments.');
        workflow.role = 'approver';
    }
}

const sections = [
    {
        title: 'Workflow Demos',
        demos: [
            {
                label: 'Suggest changes',
                text: `${people.writer} edits the autumn open day page. Her changes become suggestions, and the badge shows what changed in the field, word by word`,
                run: async (h) => {
                    startAgain(entryReference);
                    await openAs('writer', h);
                    await h.append(title, ', 18 October');
                    await h.wait(500);
                    await h.append(intro, ' Entry is free.');
                    await h.wait(800);
                    // Her badge shows what changed, laid over the field
                    await h.click(inField('intro', 'button[aria-expanded]'));
                },
            },
            {
                label: 'Comment on words',
                text: `${people.writer} selects words in the Intro and asks ${people.approver} about them`,
                run: async (h) => {
                    await openAs('writer', h);
                    await h.select(intro, 'a plant swap in the greenhouse');
                    await h.click(inField('intro', '[aria-label^="Comment on"]'));
                    await h.wait(400);
                    await writeComment(h, 'Is this still on? ', people.approver, 'can you check with the greenhouse team?');
                },
            },
            {
                label: 'Comment on rich text',
                text: `${people.writer} selects words in the Body and comments on them from the bubble by the selection`,
                run: async (h) => {
                    await openAs('writer', h);
                    await h.selectRich('[data-workflow-field="body"] [contenteditable="true"]', 'tea and cake');
                    await h.click('[data-workflow-selection-button]');
                    await h.wait(400);
                    await writeComment(h, 'Last year we ran out by seven. ', people.approver, 'should we bake more?');
                },
            },
            {
                label: 'Submit for review',
                text: `${people.writer} sends her suggestions to ${people.approver} with a note`,
                run: async (h) => {
                    await openAs('writer', h);
                    await h.click(await h.button(__('Submit for review')));
                    await h.wait(500);
                    await h.type('[data-ui-confirmation-modal] textarea', 'Added the date to the title, and that entry is free. One question for you in the comments.');
                    await h.wait(600);
                    await h.click(await h.button(__('Submit')));
                },
            },
            {
                label: 'Review it',
                text: `${people.approver} replies to the comment, rejects the Title change and accepts the Intro`,
                run: async (h) => {
                    await openAs('approver', h);
                    await h.wait(600);
                    // A field's comments open from its comment control
                    await h.click(inField('intro', '[aria-label^="Comment on"]'));
                    await h.type(await h.find('[data-workflow-comment-box][aria-label="Reply"]'), 'Yes, it’s still on. Same place as last year.');
                    await h.wait(400);
                    await h.press('Enter');
                    await h.wait(800);
                    // Accept and Reject only show once the suggestion's badge is open
                    await h.click(inField('title', '[aria-label="Show the suggestion"]'));
                    await h.wait(600);
                    await h.click(inField('title', '[data-workflow-reject]'));
                    await h.wait(800);
                    await h.click(inField('intro', '[aria-label="Show the suggestion"]'));
                    await h.wait(600);
                    await h.click(inField('intro', '[data-workflow-accept]'));
                },
            },
            {
                label: 'Send it back',
                text: `${people.approver} sends it back to ${people.writer} with what needs changing`,
                run: async (h) => {
                    await openAs('approver', h);
                    await h.click(await h.button(__('Send back')));
                    await h.wait(500);
                    await h.type('[data-ui-confirmation-modal] textarea', 'Keep the title as it was, please.');
                    await h.wait(600);
                    await h.click([...document.querySelectorAll('[data-ui-confirmation-modal] button')].find((b) => b.textContent.trim() === __('Send back')));
                },
            },
            {
                label: 'Approve',
                text: `${people.approver} approves: the suggestions left are accepted and saved, then the usual publish panel opens`,
                run: async (h) => {
                    await openAs('approver', h);
                    await h.click(await h.button(__('Approve & Publish')));
                },
            },
            {
                label: 'Workflow settings',
                text: 'Opens the collection’s settings at Editorial Workflow, where it’s switched on and the reviewers are picked',
                run: async (h) => {
                    router.visit(cp_url('collections/workflow_articles/edit'));
                    for (let waited = 0; waited < 8000; waited += 100) {
                        const heading = [...document.querySelectorAll('h1, h2, h3, [data-ui-heading]')].find((el) => el.textContent.trim() === __('Editorial Workflow'));
                        if (heading) return heading.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        await h.wait(100);
                    }
                },
            },
            {
                label: 'View as writer',
                text: `Opens the autumn open day page as ${people.writer}, who suggests changes but can't publish`,
                run: (h) => openAs('writer', h),
            },
            {
                label: 'View as approver',
                text: `Opens the autumn open day page as ${people.approver}, who reviews and publishes`,
                run: (h) => openAs('approver', h),
            },
            {
                label: 'Busy entry',
                text: `A worst case: a long title, a draft, five reviewers, suggestions and seven comment threads, seen by ${people.writer}`,
                run: async (h) => {
                    fillBusyEntry({ submitted: false });
                    await openAs('writer', h, busyId);
                },
            },
            {
                label: 'Busy, in review',
                text: `The busy entry once it's been submitted, seen by ${people.approver}`,
                run: async (h) => {
                    fillBusyEntry({ submitted: true });
                    await openAs('approver', h, busyId);
                },
            },
            {
                label: 'Start again',
                text: 'Clears the suggestions, comments and review, and goes back to viewing as the writer',
                run: async (h) => {
                    startAgain(entryReference);
                    await openAs('writer', h);
                },
            },
        ],
    },
];
</script>

<template>
    <!-- At the very bottom of the nav (mt-auto), under everything else. Styled like the nav's own sections and links, with the same 24px between sections. -->
    <div class="mt-auto flex flex-col gap-6">
        <div v-for="section in sections" :key="section.title">
            <div class="section-title">{{ __(section.title) }}</div>
            <!-- Who the entry screen is showing it as, as the demos switch between them -->
            <p class="px-2 pb-1 text-xs text-gray-500 dark:text-gray-400">
                {{ __('Viewing as :name, the :role', { name: people[workflow.role], role: workflow.role }) }}
            </p>
            <ul>
                <li v-for="item in section.demos" :key="item.label">
                    <a href="#" role="button" :title="item.text" @click.prevent="play($event, item)">
                        <span class="min-w-0 truncate">{{ __(item.label) }}</span>
                        <!-- 6px purple dot at the end of the link, on the one run last -->
                        <template v-if="lastRun === item.label">
                            <span class="ms-auto size-1.5 shrink-0 rounded-full bg-purple-600" aria-hidden="true" />
                            <span class="sr-only">{{ __('Last run') }}</span>
                        </template>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</template>

<style>
.nav-main.workflow-demos-scrolling {
    scrollbar-width: none;
    &::-webkit-scrollbar {
        display: none;
    }
}
</style>
