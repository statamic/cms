<?php

namespace Tests\CP;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\User;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class PageTitleTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    #[Test]
    public function it_renders_a_title_in_the_head_of_cp_pages()
    {
        $this
            ->actingAs(User::make()->makeSuper()->save())
            ->get('/cp/utilities/phpinfo')
            ->assertOk()
            ->assertSee('<title data-inertia>Statamic</title>', false);
    }

    #[Test]
    public function it_renders_the_page_title_in_the_head()
    {
        $this->assertEquals('<title data-inertia>PHP Info ‹ Utilities ‹ Statamic</title>', $this->renderTitle('PHP Info ‹ Utilities'));
    }

    #[Test]
    public function it_renders_just_the_cms_name_when_there_is_no_page_title()
    {
        $this->assertEquals('<title data-inertia>Statamic</title>', $this->renderTitle());
    }

    #[Test]
    public function it_escapes_the_page_title()
    {
        $this->assertEquals(
            '<title data-inertia>&lt;/title&gt;&lt;script&gt; ‹ Statamic</title>',
            $this->renderTitle('</title><script>')
        );
    }

    #[Test]
    public function it_keeps_a_page_title_of_zero()
    {
        $this->assertEquals('<title data-inertia>0 ‹ Statamic</title>', $this->renderTitle('0'));
    }

    #[Test]
    public function it_uses_the_custom_cms_name()
    {
        config(['statamic.cp.custom_cms_name' => 'Acme']);

        $this->assertEquals('<title data-inertia>Entries ‹ Acme</title>', $this->renderTitle('Entries'));
    }

    #[Test]
    public function it_ignores_the_custom_cms_name_without_pro()
    {
        config(['statamic.editions.pro' => false, 'statamic.cp.custom_cms_name' => 'Acme']);

        $this->assertEquals('<title data-inertia>Entries ‹ Statamic</title>', $this->renderTitle('Entries'));
    }

    #[Test]
    public function it_flips_the_divider_for_rtl_locales()
    {
        config(['app.locale' => 'ar']);

        $this->assertStringContainsString('>Entries › ', $this->renderTitle('Entries'));
    }

    private function renderTitle(?string $title = null): string
    {
        $data = ['user' => null];

        if ($title !== null) {
            $data['title'] = $title;
        }

        $html = view('statamic::partials.head', $data)->render();

        preg_match('/<title[^>]*>.*?<\/title>/s', $html, $matches);

        return $matches[0];
    }
}
