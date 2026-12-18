<?php

namespace Tests\Feature\Taxonomies;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Taxonomy;
use Statamic\Facades\User;
use Tests\FakesRoles;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class CreateTermTest extends TestCase
{
    use FakesRoles, PreventSavingStacheItemsToDisk;

    #[Test]
    public function it_has_a_live_preview_url()
    {
        $this
            ->actingAs($this->user())
            ->get(cp_route('taxonomies.terms.create', ['tags', 'en']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('localizations.0.livePreviewUrl', cp_route('taxonomies.terms.preview.create', ['tags', 'en']))
            );
    }

    #[Test]
    public function there_is_no_live_preview_url_when_early_live_preview_is_disabled()
    {
        config(['statamic.live_preview.enable_early_live_preview' => false]);

        $this
            ->actingAs($this->user())
            ->get(cp_route('taxonomies.terms.create', ['tags', 'en']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('localizations.0.livePreviewUrl', null)
            );
    }

    #[Test]
    public function it_cannot_preview_a_new_term_when_early_live_preview_is_disabled()
    {
        config(['statamic.live_preview.enable_early_live_preview' => false]);

        $this
            ->actingAs($this->user())
            ->postJson(cp_route('taxonomies.terms.preview.create', ['tags', 'en']), ['preview' => ['title' => 'Term', 'slug' => 'term']])
            ->assertNotFound();
    }

    private function user()
    {
        Taxonomy::make('tags')->save();

        $this->setTestRoles(['test' => ['access cp', 'create tags terms']]);

        return tap(User::make()->assignRole('test'))->save();
    }
}
