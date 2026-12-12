<?php

namespace Tests\Data;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Data\BulkAugmentor;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Taxonomy;
use Statamic\Facades\Term;
use Statamic\Fields\Fieldtype;
use Statamic\Structures\CollectionStructure;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class BulkAugmentorTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    public function setUp(): void
    {
        parent::setUp();

        (new class extends Fieldtype
        {
            protected static $handle = 'bulk_augment_test';

            public function augment($value)
            {
                return $this->config('source').':'.$value;
            }
        })::register();
    }

    #[Test]
    public function it_does_not_share_field_definitions_between_entries_with_different_blueprints()
    {
        Collection::make('news')->save();

        Blueprint::make('article')
            ->setNamespace('collections.news')
            ->setContents(['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text']],
                ['handle' => 'thumbnail', 'field' => ['type' => 'bulk_augment_test', 'source' => 'public']],
                ['handle' => 'article_only', 'field' => ['type' => 'text']],
            ]])
            ->save();

        Blueprint::make('internal')
            ->setNamespace('collections.news')
            ->setContents(['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text']],
                ['handle' => 'thumbnail', 'field' => ['type' => 'bulk_augment_test', 'source' => 'private']],
                ['handle' => 'internal_only', 'field' => ['type' => 'text']],
            ]])
            ->save();

        $articleA = Entry::make()
            ->id('article-a')
            ->collection('news')
            ->blueprint('article')
            ->slug('article-a')
            ->data(['title' => 'Article A', 'thumbnail' => 'one.jpg']);

        $internal = Entry::make()
            ->id('internal-1')
            ->collection('news')
            ->blueprint('internal')
            ->slug('internal-1')
            ->data(['title' => 'Internal 1', 'thumbnail' => 'photo.jpg']);

        $articleB = Entry::make()
            ->id('article-b')
            ->collection('news')
            ->blueprint('article')
            ->slug('article-b')
            ->data(['title' => 'Article B', 'thumbnail' => 'two.jpg']);

        $augmented = BulkAugmentor::make([$articleA, $internal, $articleB])->toArray();

        $this->assertSame('public:one.jpg', $augmented[0]['thumbnail']->value());
        $this->assertSame('private:photo.jpg', $augmented[1]['thumbnail']->value());
        $this->assertSame('public:two.jpg', $augmented[2]['thumbnail']->value());

        $this->assertArrayHasKey('article_only', $augmented[0]);
        $this->assertArrayNotHasKey('internal_only', $augmented[0]);
        $this->assertArrayHasKey('internal_only', $augmented[1]);
        $this->assertArrayNotHasKey('article_only', $augmented[1]);

        $this->assertSame(
            $articleA->getBulkAugmentationReferenceKey(),
            $articleB->getBulkAugmentationReferenceKey()
        );
        $this->assertNotSame(
            $articleA->getBulkAugmentationReferenceKey(),
            $internal->getBulkAugmentationReferenceKey()
        );
    }

    #[Test]
    public function it_does_not_share_field_definitions_between_localized_terms_with_different_blueprints()
    {
        Taxonomy::make('topics')->save();

        Blueprint::make('standard')
            ->setNamespace('taxonomies.topics')
            ->setContents(['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text']],
                ['handle' => 'badge', 'field' => ['type' => 'bulk_augment_test', 'source' => 'standard']],
                ['handle' => 'standard_only', 'field' => ['type' => 'text']],
            ]])
            ->save();

        Blueprint::make('featured')
            ->setNamespace('taxonomies.topics')
            ->setContents(['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text']],
                ['handle' => 'badge', 'field' => ['type' => 'bulk_augment_test', 'source' => 'featured']],
                ['handle' => 'featured_only', 'field' => ['type' => 'text']],
            ]])
            ->save();

        $standardA = Term::make()
            ->taxonomy('topics')
            ->blueprint('standard')
            ->slug('standard-a')
            ->in('en')
            ->data(['title' => 'Standard A', 'badge' => 'one']);

        $featured = Term::make()
            ->taxonomy('topics')
            ->blueprint('featured')
            ->slug('featured-1')
            ->in('en')
            ->data(['title' => 'Featured 1', 'badge' => 'two']);

        $standardB = Term::make()
            ->taxonomy('topics')
            ->blueprint('standard')
            ->slug('standard-b')
            ->in('en')
            ->data(['title' => 'Standard B', 'badge' => 'three']);

        $augmented = BulkAugmentor::make([$standardA, $featured, $standardB])->toArray();

        $this->assertSame('standard:one', $augmented[0]['badge']->value());
        $this->assertSame('featured:two', $augmented[1]['badge']->value());
        $this->assertSame('standard:three', $augmented[2]['badge']->value());

        $this->assertArrayHasKey('standard_only', $augmented[0]);
        $this->assertArrayNotHasKey('featured_only', $augmented[0]);
        $this->assertArrayHasKey('featured_only', $augmented[1]);
        $this->assertArrayNotHasKey('standard_only', $augmented[1]);

        $this->assertSame(
            $standardA->getBulkAugmentationReferenceKey(),
            $standardB->getBulkAugmentationReferenceKey()
        );
        $this->assertNotSame(
            $standardA->getBulkAugmentationReferenceKey(),
            $featured->getBulkAugmentationReferenceKey()
        );
    }

    #[Test]
    public function it_does_not_share_field_definitions_between_pages_with_different_entry_blueprints()
    {
        $collection = tap(Collection::make('pages')
            ->structure(new CollectionStructure))
            ->save();

        Blueprint::make('article')
            ->setNamespace('collections.pages')
            ->setContents(['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text']],
                ['handle' => 'thumbnail', 'field' => ['type' => 'bulk_augment_test', 'source' => 'public']],
                ['handle' => 'article_only', 'field' => ['type' => 'text']],
            ]])
            ->save();

        Blueprint::make('internal')
            ->setNamespace('collections.pages')
            ->setContents(['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text']],
                ['handle' => 'thumbnail', 'field' => ['type' => 'bulk_augment_test', 'source' => 'private']],
                ['handle' => 'internal_only', 'field' => ['type' => 'text']],
            ]])
            ->save();

        tap(Entry::make()
            ->id('page-article-a')
            ->collection('pages')
            ->blueprint('article')
            ->slug('page-article-a')
            ->data(['title' => 'Page Article A', 'thumbnail' => 'one.jpg']))
            ->save();

        tap(Entry::make()
            ->id('page-internal')
            ->collection('pages')
            ->blueprint('internal')
            ->slug('page-internal')
            ->data(['title' => 'Page Internal', 'thumbnail' => 'photo.jpg']))
            ->save();

        tap(Entry::make()
            ->id('page-article-b')
            ->collection('pages')
            ->blueprint('article')
            ->slug('page-article-b')
            ->data(['title' => 'Page Article B', 'thumbnail' => 'two.jpg']))
            ->save();

        $tree = $collection->structure()->in('en');
        $tree->tree([
            ['entry' => 'page-article-a'],
            ['entry' => 'page-internal'],
            ['entry' => 'page-article-b'],
        ])->save();

        $pages = $tree->pages()->all();

        $augmented = BulkAugmentor::tree([
            ['page' => $pages[0]],
            ['page' => $pages[1]],
            ['page' => $pages[2]],
        ])->toArray();

        $this->assertSame('public:one.jpg', $augmented[0]['thumbnail']->value());
        $this->assertSame('private:photo.jpg', $augmented[1]['thumbnail']->value());
        $this->assertSame('public:two.jpg', $augmented[2]['thumbnail']->value());

        $this->assertArrayHasKey('article_only', $augmented[0]);
        $this->assertArrayNotHasKey('internal_only', $augmented[0]);
        $this->assertArrayHasKey('internal_only', $augmented[1]);
        $this->assertArrayNotHasKey('article_only', $augmented[1]);

        $this->assertSame(
            $pages[0]->getBulkAugmentationReferenceKey(),
            $pages[2]->getBulkAugmentationReferenceKey()
        );
        $this->assertNotSame(
            $pages[0]->getBulkAugmentationReferenceKey(),
            $pages[1]->getBulkAugmentationReferenceKey()
        );
    }

    #[Test]
    public function it_resets_cached_bulk_augmentation_reference_key_when_blueprint_changes()
    {
        Collection::make('news')->save();
        Taxonomy::make('topics')->save();

        Blueprint::make('article')->setNamespace('collections.news')->save();
        Blueprint::make('internal')->setNamespace('collections.news')->save();
        Blueprint::make('standard')->setNamespace('taxonomies.topics')->save();
        Blueprint::make('featured')->setNamespace('taxonomies.topics')->save();

        $entry = Entry::make()
            ->id('entry-1')
            ->collection('news')
            ->blueprint('article')
            ->data(['title' => 'Hello']);

        $articleKey = $entry->getBulkAugmentationReferenceKey();
        $entry->blueprint('internal');
        $internalKey = $entry->getBulkAugmentationReferenceKey();

        $this->assertNotSame($articleKey, $internalKey);
        $this->assertStringContainsString('::internal::', $internalKey);

        $term = Term::make()
            ->taxonomy('topics')
            ->blueprint('standard')
            ->slug('topic-1')
            ->in('en')
            ->data(['title' => 'Topic']);

        $standardKey = $term->getBulkAugmentationReferenceKey();
        $term->blueprint('featured');
        $featuredKey = $term->getBulkAugmentationReferenceKey();

        $this->assertNotSame($standardKey, $featuredKey);
        $this->assertStringContainsString('::featured::', $featuredKey);
    }

    #[Test]
    public function it_invalidates_localized_term_reference_key_when_shared_term_blueprint_changes()
    {
        $this->setSites([
            'en' => ['name' => 'English', 'url' => '/'],
            'fr' => ['name' => 'French', 'url' => '/fr'],
        ]);

        Taxonomy::make('topics')->sites(['en', 'fr'])->save();

        Blueprint::make('standard')
            ->setNamespace('taxonomies.topics')
            ->setContents(['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text']],
                ['handle' => 'badge', 'field' => ['type' => 'bulk_augment_test', 'source' => 'standard']],
            ]])
            ->save();

        Blueprint::make('featured')
            ->setNamespace('taxonomies.topics')
            ->setContents(['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text']],
                ['handle' => 'badge', 'field' => ['type' => 'bulk_augment_test', 'source' => 'featured']],
            ]])
            ->save();

        $baseTerm = Term::make()
            ->taxonomy('topics')
            ->blueprint('standard')
            ->slug('shared-topic');
        $baseTerm->dataForLocale('en', ['title' => 'Shared EN', 'badge' => 'one']);
        $baseTerm->dataForLocale('fr', ['title' => 'Shared FR', 'badge' => 'deux']);

        $en = $baseTerm->in('en');
        $fr = $baseTerm->in('fr');

        $initialFrKey = $fr->getBulkAugmentationReferenceKey();
        $this->assertStringContainsString('::standard::', $initialFrKey);

        // Mutating the blueprint on a sibling localization invalidates $fr's cached key.
        $en->blueprint('featured');
        $updatedFrKey = $fr->getBulkAugmentationReferenceKey();

        $this->assertNotSame($initialFrKey, $updatedFrKey);
        $this->assertStringContainsString('::featured::', $updatedFrKey);

        $otherStandardFr = Term::make()
            ->taxonomy('topics')
            ->blueprint('standard')
            ->slug('other-topic')
            ->in('fr')
            ->data(['title' => 'Other FR', 'badge' => 'un']);

        $augmented = BulkAugmentor::make([$otherStandardFr, $fr])->toArray();
        $this->assertSame('standard:un', $augmented[0]['badge']->value());
        $this->assertSame('featured:deux', $augmented[1]['badge']->value());

        // Mutating the blueprint directly on the underlying Term also invalidates the cached key.
        $baseTerm->blueprint('standard');
        $revertedFrKey = $fr->getBulkAugmentationReferenceKey();

        $this->assertSame($initialFrKey, $revertedFrKey);
    }
}
