<?php

namespace Statamic\Fieldtypes;

use Statamic\Facades\GraphQL;
use Statamic\Fields\Fieldtype;
use Statamic\Fieldtypes\Bard\Marks\Small;
use Statamic\GraphQL\Types\TableRowType;
use Tiptap\Core\DOMParser;
use Tiptap\Editor;
use Tiptap\Marks;
use Tiptap\Nodes;
use TypeError;

use function Statamic\trans as __;

class Table extends Fieldtype
{
    // Links in rich text cells. Relative URLs and anchors are always allowed.
    private const LINK_PROTOCOLS = ['http', 'https', 'mailto', 'tel'];

    protected $categories = ['structured'];

    protected function configFieldItems(): array
    {
        return [
            [
                'display' => __('Data & Format'),
                'fields' => [
                    'default' => [
                        'display' => __('Default Value'),
                        'instructions' => __('statamic::messages.fields_default_instructions'),
                        'type' => 'table',
                    ],
                    'rich_text' => [
                        'display' => __('Rich Text'),
                        'instructions' => __('statamic::fieldtypes.table.config.rich_text'),
                        'type' => 'toggle',
                        'default' => false,
                    ],
                    'buttons' => [
                        'display' => __('Buttons'),
                        'instructions' => __('statamic::fieldtypes.table.config.buttons'),
                        'type' => 'bard_buttons_setting',
                        'full_width_setting' => true,
                        'options' => ['bold', 'italic', 'underline', 'strikethrough', 'small', 'superscript', 'subscript', 'code', 'anchor'],
                        'default' => ['bold', 'italic', 'underline', 'strikethrough', 'anchor'],
                        'if' => ['rich_text' => true],
                    ],
                ],
            ],
            [
                'display' => __('Boundaries & Limits'),
                'fields' => [
                    'max_rows' => [
                        'display' => __('Max Rows'),
                        'instructions' => __('statamic::fieldtypes.table.config.max_rows'),
                        'type' => 'integer',
                        'width' => '50',
                    ],
                    'max_columns' => [
                        'display' => __('Max Columns'),
                        'instructions' => __('statamic::fieldtypes.table.config.max_columns'),
                        'type' => 'integer',
                        'width' => '50',
                    ],
                ],
            ],
            [
                'display' => __('Appearance'),
                'fields' => [
                    'fullscreen' => [
                        'display' => __('Allow Fullscreen Mode'),
                        'instructions' => __('statamic::fieldtypes.grid.config.fullscreen'),
                        'type' => 'toggle',
                        'default' => true,
                        'width' => 50,
                    ],
                ],
            ],
        ];
    }

    public function process($data)
    {
        if (! $this->config('rich_text') || ! is_array($data)) {
            return $data;
        }

        $editor = $this->richTextEditor();

        return collect($data)->map(function ($row) use ($editor) {
            if (isset($row['cells']) && is_array($row['cells'])) {
                $row['cells'] = array_map(fn ($cell) => $this->sanitizeCell($editor, $cell), $row['cells']);
            }

            return $row;
        })->all();
    }

    // Cells are printed raw, so keep only the marks of the enabled buttons and links with safe protocols, as the editor does.
    private function sanitizeCell(Editor $editor, $cell)
    {
        if (! is_string($cell) || trim($cell) === '') {
            return $cell;
        }

        try {
            // Parse as HTML directly. Editor::setContent() would read a cell such as "0" or "[1]" as JSON.
            $document = (new DOMParser($editor->schema))->process($cell);
        } catch (TypeError) {
            // libxml builds no body for a cell that holds only head content, such as a script or a comment.
            return '';
        }

        return $this->editorHtml($editor->setContent($document)->getHTML());
    }

    // Escapes like the editor's getHTML(), so saving doesn't rewrite cells the editor wrote. tiptap-php
    // also escapes quotes in text and writes attribute values as entities. Attribute values never hold a raw ">".
    private function editorHtml(string $html): string
    {
        return preg_replace_callback('/<[^>]*>|[^<]+/', function ($match) {
            if ($match[0][0] !== '<') {
                return str_replace(['&quot;', '&#039;', "\u{A0}"], ['"', "'", '&nbsp;'], $match[0]);
            }

            return preg_replace_callback('/="([^"]*)"/', fn ($attribute) => '="'.strtr(
                html_entity_decode($attribute[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                ['&' => '&amp;', '"' => '&quot;', "\u{A0}" => '&nbsp;', '<' => '&lt;', '>' => '&gt;'],
            ).'"', $match[0]);
        }, $html);
    }

    private function richTextEditor(): Editor
    {
        $marks = [
            'bold' => fn () => new Marks\Bold,
            'italic' => fn () => new Marks\Italic,
            'underline' => fn () => new Marks\Underline,
            'strikethrough' => fn () => new Marks\Strike,
            'small' => fn () => new Small,
            'superscript' => fn () => new Marks\Superscript,
            'subscript' => fn () => new Marks\Subscript,
            'code' => fn () => new Marks\Code,
            'anchor' => fn () => new class(['HTMLAttributes' => [], 'allowedProtocols' => self::LINK_PROTOCOLS]) extends Marks\Link
            {
                public function addAttributes()
                {
                    // In the editor's order, so the HTML matches what it wrote.
                    return ['href' => [], 'rel' => [], 'target' => [], 'title' => []];
                }
            },
        ];

        $buttons = array_intersect(array_keys($marks), (array) $this->config('buttons', []));

        return new Editor(['extensions' => [
            new Nodes\Document,
            new Nodes\Text,
            new Nodes\HardBreak,
            ...array_map(fn ($button) => $marks[$button](), $buttons),
        ]]);
    }

    public function toGqlType()
    {
        return GraphQL::listOf(GraphQL::type(TableRowType::NAME));
    }
}
