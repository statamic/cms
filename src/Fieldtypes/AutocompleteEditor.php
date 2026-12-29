<?php

namespace Statamic\Fieldtypes;

use Illuminate\Contracts\Support\Htmlable;
use Statamic\Facades\Markdown;
use Statamic\Fields\Fieldtype;
use Statamic\Fieldtypes\AutocompleteEditor\Mentions;
use Statamic\Fieldtypes\Link\LinkPicker;
use Statamic\Support\Arr;
use Statamic\Support\Str;

use function Statamic\trans as __;

class AutocompleteEditor extends Fieldtype
{
    protected $selectable = false;

    protected $rules = ['string', 'max:65535'];

    protected function configFieldItems(): array
    {
        return [
            'options' => [
                'display' => __('Options'),
                'instructions' => __('statamic::fieldtypes.autocomplete_editor.config.options'),
                'type' => 'array',
                'expand' => true,
                'value_header' => __('Label').' ('.__('Optional').')',
                'add_button' => __('Add Option'),
                'field' => [
                    'type' => 'text',
                ],
            ],
            'trigger' => [
                'display' => __('Trigger'),
                'instructions' => __('statamic::fieldtypes.autocomplete_editor.config.trigger'),
                'type' => 'text',
                'default' => '@',
                'width' => 50,
            ],
            'placeholder' => [
                'display' => __('Placeholder'),
                'instructions' => __('statamic::fieldtypes.autocomplete_editor.config.placeholder'),
                'type' => 'text',
                'width' => 50,
            ],
            'buttons' => [
                'display' => __('Buttons'),
                'instructions' => __('statamic::fieldtypes.autocomplete_editor.config.buttons'),
                'type' => 'checkboxes',
                'options' => [
                    'bold' => __('Bold'),
                    'italic' => __('Italic'),
                    'link' => __('Link'),
                    'h1' => __('Heading 1'),
                    'h2' => __('Heading 2'),
                    'h3' => __('Heading 3'),
                    'h4' => __('Heading 4'),
                    'h5' => __('Heading 5'),
                    'h6' => __('Heading 6'),
                    'bulletlist' => __('Unordered List'),
                    'orderedlist' => __('Ordered List'),
                ],
                'default' => ['bold', 'italic', 'link', 'h2', 'h3', 'bulletlist', 'orderedlist'],
                'if' => ['markdown' => 'equals true'],
            ],
            'container' => [
                'display' => __('Container'),
                'instructions' => __('statamic::fieldtypes.autocomplete_editor.config.container'),
                'type' => 'asset_container',
                'mode' => 'select',
                'max_items' => 1,
                'width' => 50,
                'if' => ['markdown' => 'equals true', 'buttons' => 'contains link'],
            ],
            'markdown' => [
                'display' => __('Markdown'),
                'instructions' => __('statamic::fieldtypes.autocomplete_editor.config.markdown'),
                'type' => 'toggle',
                'default' => true,
                'width' => 50,
            ],
            'inline' => [
                'display' => __('Inline'),
                'instructions' => __('statamic::fieldtypes.autocomplete_editor.config.inline'),
                'type' => 'toggle',
                'default' => false,
                'width' => 50,
                'if' => ['markdown' => 'equals true'],
            ],
            'enable_line_breaks' => [
                'display' => __('Enable Line Breaks'),
                'instructions' => __('statamic::fieldtypes.autocomplete_editor.config.enable_line_breaks'),
                'type' => 'toggle',
                'default' => false,
                'width' => 50,
                'if_any' => ['inline' => 'equals true', 'markdown' => 'equals false'],
            ],
        ];
    }

    public function preload(): array
    {
        if (! $this->config('markdown', true) || ! in_array('link', $this->config('buttons', []))) {
            return ['options' => $this->getOptions()];
        }

        return [
            'options' => $this->getOptions(),
            'linkTypes' => $this->linkPicker()->types(),
            'linkData' => (object) $this->getLinkData((string) $this->field->value()),
        ];
    }

    protected function getOptions(): array
    {
        $options = $this->config('options') ?? [];

        if (array_is_list($options) && ! is_array(Arr::first($options))) {
            $options = collect($options)->map(fn ($value) => ['key' => $value, 'value' => $value])->all();
        }

        if (Arr::isAssoc($options)) {
            $options = collect($options)->map(fn ($value, $key) => ['key' => $key, 'value' => $value])->all();
        }

        return collect($options)
            ->map(function ($item) {
                if (! Mentions::isValidValue($value = (string) $item['key'])) {
                    throw new \InvalidArgumentException(sprintf(
                        'Invalid autocomplete_editor option value [%s]. Values may only contain letters, numbers, underscores, hyphens and periods.',
                        $value
                    ));
                }

                return ['value' => $value, 'label' => $item['value']];
            })
            ->values()
            ->all();
    }

    private function linkPicker(): LinkPicker
    {
        return new LinkPicker(['container' => $this->config('container')]);
    }

    private function getLinkData(string $markdown): array
    {
        $html = Markdown::parser('default')->parse($markdown);

        preg_match_all('/href="(statamic:\/\/[^"]+)"/', $html, $matches);

        return collect($matches[1])
            ->mapWithKeys(fn ($href) => $this->linkPicker()->data(rawurldecode(html_entity_decode($href))))
            ->all();
    }

    public function process($value)
    {
        return $value ?: null;
    }

    public function augment($value)
    {
        if (! $this->config('markdown', true)) {
            return $value === '' ? null : $value;
        }

        return static::parseMarkdown($value, (bool) $this->config('inline'));
    }

    // Static so a consumer holding a raw string, rather than a Value, can get the
    // same HTML without needing a field to read the config from.
    public static function parseMarkdown($markdown, bool $inline = false): ?string
    {
        if ($markdown === null || $markdown === '') {
            return null;
        }

        $markdown = (string) $markdown;
        $mentions = [];

        // An author's literal `\[\[ x \]\]` renders to `[[ x ]]`, which would be
        // indistinguishable from a real mention in the HTML. Real tokens are swapped
        // for alphanumeric sentinels (inert to the markdown parser) and the literals
        // that remain get their brackets encoded so Mentions::replace() skips them.
        // Backslashes before a real token (or a bracket touching one) are encoded
        // too, since replace() would otherwise read them as the plain text escape.
        do {
            $nonce = bin2hex(random_bytes(8));
        } while (str_contains($markdown, $nonce));

        $markdown = preg_replace_callback(Mentions::TOKEN, function ($matches) use (&$mentions, $nonce) {
            $sentinel = 'mention'.$nonce.'n'.count($mentions).'e';
            $mentions[$sentinel] = $matches[0];

            return $sentinel;
        }, $markdown);

        $html = Markdown::parser('default')
            ->newInstance(['html_input' => 'escape', 'allow_unsafe_links' => false])
            ->parse($markdown);

        $html = static::resolveStatamicUrls($html);

        $html = str_replace('[[', '&#91;&#91;', $html);
        $html = preg_replace_callback(
            '/(?<!\\\\)\\\\++(?=\[*mention'.$nonce.'n\d+e)/',
            fn ($matches) => str_repeat('&#92;', strlen($matches[0])),
            $html
        );

        // Mentions only resolve in text. One inside a tag, such as a link or image
        // destination, is restored as a literal so a value can never end up in an
        // attribute, where escaping alone can't stop a `javascript:` URL.
        $literals = array_map(fn ($token) => str_replace('[[', '&#91;&#91;', $token), $mentions);
        $html = preg_replace_callback('/<[^>]*>/', fn ($matches) => strtr($matches[0], $literals), $html);

        $html = strtr($html, $mentions);

        return $inline ? static::unwrapParagraph($html) : $html;
    }

    // Links to entries and assets resolve to absolute URLs, since the content
    // is usually read away from the site, like in a form's email.
    private static function resolveStatamicUrls(string $html): string
    {
        return preg_replace_callback('/href="statamic:\/\/([^"]*)"/', function ($matches) {
            $href = html_entity_decode($matches[1]);
            $reference = Str::before(Str::before($href, '?'), '#');
            [$handle, $id] = explode('::', rawurldecode($reference), 2) + [1 => ''];

            $item = (Link::types()[$handle] ?? null)?->resolve($id);
            $url = is_object($item) ? $item->absoluteUrl() : $item;

            return 'href="'.e($url ? $url.Str::after($href, $reference) : '').'"';
        }, $html);
    }

    // The HTML-context convenience over Mentions::replace(), which stays raw and
    // context-free. Values are escaped because markdown output is always HTML.
    // Htmlable is the opt-out for values that are already HTML.
    public static function renderHtml(string $markdown, array $values, bool $inline = false, ?callable $using = null): string
    {
        if (($html = static::parseMarkdown($markdown, $inline)) === null) {
            return '';
        }

        $escaped = array_map(
            fn ($value) => $value instanceof Htmlable ? $value->toHtml() : nl2br(e((string) $value)),
            $values
        );

        return Mentions::replace($html, $escaped, $using);
    }

    private static function unwrapParagraph(string $html): string
    {
        $html = trim($html);

        if (! preg_match('/^<p>(.*)<\/p>$/s', $html, $matches)) {
            return $html;
        }

        return str_contains($matches[1], '<p>') ? $html : $matches[1];
    }
}
