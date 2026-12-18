<?php

namespace Tests\CP;

use Illuminate\Foundation\Vite;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Statamic;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class ViteTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    protected function setUp(): void
    {
        parent::setUp();

        // The test case fakes Vite, and the fake ignores the settings these tests are about.
        $this->swap(Vite::class, new Vite);
    }

    private function viteSettings(): array
    {
        return (fn () => [$this->hotFile(), $this->buildDirectory])->call(app(Vite::class));
    }

    #[Test]
    public function the_cp_vite_scripts_leave_the_apps_vite_alone()
    {
        $before = $this->viteSettings();

        Statamic::cpViteScripts();

        $this->assertSame($before, $this->viteSettings());
    }

    #[Test]
    public function addon_vite_scripts_leave_the_apps_vite_alone()
    {
        $hotFile = storage_path('framework/testing/addon-vite-hot');
        app('files')->ensureDirectoryExists(dirname($hotFile));
        app('files')->put($hotFile, 'http://localhost:5173');

        $vites = (fn () => static::$vites)->call(new Statamic);
        Statamic::vite('test-addon', [
            'input' => ['resources/js/addon.js'],
            'hotFile' => $hotFile,
            'buildDirectory' => 'vendor/test-addon/build',
        ]);

        try {
            $before = $this->viteSettings();

            $html = view('statamic::partials.scripts')->render();

            $this->assertStringContainsString('http://localhost:5173/resources/js/addon.js', $html);
            $this->assertSame($before, $this->viteSettings());
        } finally {
            (fn () => static::$vites = $vites)->call(new Statamic);
            app('files')->delete($hotFile);
        }
    }
}
