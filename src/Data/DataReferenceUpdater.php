<?php

namespace Statamic\Data;

use Statamic\Facades\Blink;
use Statamic\Fields\Blueprint;
use Statamic\Fields\Fields;
use Statamic\Fields\Fieldset;
use Statamic\Fieldtypes\UpdatesReferences;
use Statamic\Git\Subscriber as GitSubscriber;
use Statamic\Support\Arr;

/**
 * @phpstan-consistent-constructor
 */
abstract class DataReferenceUpdater
{
    /**
     * @var mixed
     */
    protected $item;

    /**
     * @var mixed
     */
    protected $originalValue;

    /**
     * @var mixed
     */
    protected $newValue;

    /**
     * @var bool
     */
    protected $updated;

    /**
     * @var bool
     */
    protected $shouldSave = true;

    /**
     * Instantiate data reference updater.
     *
     * @param  mixed  $item
     */
    public function __construct($item)
    {
        $this->item = $item;
    }

    /**
     * Instantiate data reference updater.
     *
     * @param  mixed  $item
     * @return static
     */
    public static function item($item)
    {
        return new static($item);
    }

    /**
     * Update references.
     *
     * @param  mixed  $originalValue
     * @param  mixed  $newValue
     */
    public function updateReferences($originalValue, $newValue)
    {
        $this->originalValue = $originalValue;
        $this->newValue = $newValue;

        if ($this->item instanceof Blueprint || $this->item instanceof Fieldset) {
            $this->updateBlueprintFields();
        } elseif ($this->itemMayContainReferences()) {
            $this->recursivelyUpdateFields($this->getTopLevelFields());
        } else {
            return false;
        }

        if ($this->updated) {
            $this->saveItem();
        }

        return (bool) $this->updated;
    }

    private function itemMayContainReferences(): bool
    {
        if (! is_string($this->originalValue) || $this->originalValue === '') {
            return true;
        }

        try {
            $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

            if (! is_string($data = json_encode($this->item->data()->all(), $flags))) {
                return true;
            }

            if (! is_string($needle = json_encode($this->originalValue, $flags))) {
                return true;
            }

            return str_contains($data, substr($needle, 1, -1));
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * Update fields in blueprints and fieldsets.
     *
     * @return void
     */
    abstract protected function updateBlueprintFields();

    /**
     * Finds fields of a given type in the contents of a blueprint.
     * Returns dot-notation paths to the fields.
     *
     * Note: This uses a simple heuristic that matches any nested array with
     * a 'type' key whose value is in the given fieldtypes list. While this
     * could theoretically match non-field structures, in practice blueprint
     * contents don't contain these strings in other contexts (like validation
     * rules), and downstream code guards against false matches by checking
     * for the presence of required keys like 'sets'.
     *
     * @param  array  $array
     * @param  array  $fieldtypes
     * @param  string|null  $dottedPrefix
     * @param  array  $fieldPaths
     * @return array
     */
    protected function findFieldsInBlueprintContents($array, $fieldtypes, $dottedPrefix = '', &$fieldPaths = [])
    {
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $fieldPath = $dottedPrefix ? "$dottedPrefix.$key" : $key;
                $this->findFieldsInBlueprintContents($value, $fieldtypes, $fieldPath, $fieldPaths);
            }

            if (is_string($value) && $key === 'type' && in_array($value, $fieldtypes)) {
                $fieldPaths[] = $dottedPrefix;
            }
        }

        return $fieldPaths;
    }

    /**
     * Get top level fields off item blueprint.
     *
     * @return \Illuminate\Support\Collection
     */
    protected function getTopLevelFields()
    {
        return $this->fieldsWithItemAsParent($this->item->blueprint()->fields());
    }

    /**
     * While updating references, the parent of every field is the item being updated.
     *
     * Blueprints hand back a Fields instance that's cached globally by handle, and nested fields
     * are constructed without a parent at all, so neither can be relied upon to have the right
     * one. The fields are cloned rather than mutated in place, otherwise the item would leak
     * into every other consumer of that blueprint for the rest of the request.
     *
     * @param  \Statamic\Fields\Fields  $fields
     * @return \Illuminate\Support\Collection
     */
    private function fieldsWithItemAsParent($fields)
    {
        return $fields->all()->map(fn ($field) => (clone $field)->setParent($this->item));
    }

    /**
     * Recursively update fields (call `updateNestedFieldValues()` to initiate recursion).
     *
     * @param  \Statamic\Fields\Fields  $fields
     * @param  null|string  $dottedPrefix
     */
    abstract protected function recursivelyUpdateFields($fields, $dottedPrefix = null);

    /**
     * Get fieldtypes that use the UpdatesReferences trait, filtered by cheap string type check.
     *
     * @param  \Illuminate\Support\Collection  $fields
     * @return \Illuminate\Support\Collection
     */
    protected function fieldsWithReferenceUpdates($fields)
    {
        $handles = Blink::once('fieldtypes-with-reference-updates', fn () => app('statamic.fieldtypes')
            ->filter(fn ($class) => in_array(UpdatesReferences::class, class_uses_recursive($class)))
            ->keys()->all()
        );

        return $fields->filter(fn ($field) => in_array($field->type(), $handles));
    }

    /**
     * Process nested fields for reference updates at the given dotted prefix.
     *
     * @param  \Statamic\Fields\Fields  $fields
     * @param  string  $dottedPrefix
     */
    public function processNestedFields($fields, $dottedPrefix): void
    {
        $this->recursivelyUpdateFields($this->fieldsWithItemAsParent($fields), $dottedPrefix);
    }

    /**
     * Update nested field values by delegating to fieldtype iterateReferenceFields.
     *
     * @param  \Illuminate\Support\Collection  $fields
     * @param  null|string  $dottedPrefix
     * @return $this
     */
    protected function updateNestedFieldValues($fields, $dottedPrefix)
    {
        $this->fieldsWithReferenceUpdates($fields)
            ->each(function ($field) use ($dottedPrefix) {
                $fieldKey = $dottedPrefix.$field->handle();
                $fieldData = Arr::get($this->item->data()->all(), $fieldKey);

                if ($fieldData === null) {
                    return;
                }

                $field->fieldtype()->iterateReferenceFields(
                    $fieldData,
                    new NestedFieldUpdater($this, $fieldKey)
                );
            });

        return $this;
    }

    /**
     * Disable saving after updating references.
     *
     * @return $this
     */
    public function withoutSaving()
    {
        $this->shouldSave = false;

        return $this;
    }

    /**
     * Check if value is being removed.
     *
     * @return bool
     */
    public function isRemovingValue()
    {
        return is_null($this->newValue);
    }

    /**
     * Save item without triggering individual git commits, as these should be batched into one larger commit.
     */
    protected function saveItem()
    {
        if (! $this->shouldSave) {
            return;
        }

        GitSubscriber::withoutListeners(function () {
            $this->item->save();
        });
    }
}
