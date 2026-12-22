<?php

namespace Tests\Fieldtypes;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Fields\Field;
use Statamic\Fieldtypes\Table;
use Tests\TestCase;

class TableTest extends TestCase
{
    #[Test]
    public function it_leaves_plain_cells_untouched()
    {
        $rows = [['cells' => ['<script>x</script> & <b>y</b>', 0]]];

        $this->assertSame($rows, $this->field()->process($rows));
    }

    #[Test]
    public function it_sanitizes_rich_text_cells()
    {
        $processed = $this->field(['rich_text' => true, 'buttons' => ['bold', 'anchor']])->process([
            ['cells' => [
                '<strong>Bold</strong> <a href="https://statamic.com" title="Docs" target="_blank">docs</a> &amp; more',
                '<img src=x onerror="alert(1)">Probe<script>alert(2)</script>',
                '<a href="javascript:alert(1)">bad</a> <a href=" JaVaScRiPt:alert(1)">bad2</a> <a href="/about#team">rel</a> <a href="mailto:a@b.c">mail</a>',
                '<em>Italic</em> line<br>two',
                '0',
                null,
                ' ',
                '<script>alert(3)</script>',
                '<!-- note -->',
            ]],
        ]);

        $this->assertSame([
            '<strong>Bold</strong> <a href="https://statamic.com" target="_blank" title="Docs">docs</a> &amp; more',
            'Probe',
            'bad bad2 <a href="/about#team">rel</a> <a href="mailto:a@b.c">mail</a>',
            'Italic line<br>two',
            '0',
            null,
            ' ',
            '',
            '',
        ], $processed[0]['cells']);
    }

    #[Test]
    public function it_saves_cells_written_by_the_editor_unchanged()
    {
        $cells = [
            'Don\'t say "hi" a&nbsp; b &lt;c&gt; &amp; d',
            '<a href="https://statamic.com/?a=1&amp;b=2" rel="noopener" target="_blank" title="Café &quot;docs&quot; it\'s">docs</a>',
            '<strong>a<em>b</em></strong> ü',
        ];

        $processed = $this->field(['rich_text' => true, 'buttons' => ['bold', 'italic', 'anchor']])->process([['cells' => $cells]]);

        $this->assertSame($cells, $processed[0]['cells']);
    }

    #[Test]
    public function it_uses_the_default_buttons_when_none_are_configured()
    {
        $processed = $this->field(['rich_text' => true])->process([
            ['cells' => ['<strong>b</strong> <s>s</s> <sup>2</sup> <code>c</code>']],
        ]);

        $this->assertSame(['<strong>b</strong> <s>s</s> 2 c'], $processed[0]['cells']);
    }

    private function field($config = [])
    {
        $ft = new Table;

        return $ft->setField(new Field('test', array_merge($config, ['type' => $ft->handle()])));
    }
}
