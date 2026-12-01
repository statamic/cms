<?php

namespace Statamic\Fieldtypes\Assets;

use Illuminate\Support\Collection;
use Statamic\Actions\RenameAssetFolder;
use Statamic\Assets\OrderedQueryBuilder;
use Statamic\Contracts\Auth\User as UserContract;
use Statamic\Contracts\Entries\Collection as EntryCollection;
use Statamic\Contracts\Entries\Entry;
use Statamic\Contracts\Taxonomies\Taxonomy;
use Statamic\CP\Column;
use Statamic\Exceptions\AssetContainerNotFoundException;
use Statamic\Facades\Action;
use Statamic\Facades\Asset;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Blink;
use Statamic\Facades\GraphQL;
use Statamic\Facades\Scope;
use Statamic\Facades\User;
use Statamic\Fields\Fieldtype;
use Statamic\Fieldtypes\UpdatesReferences;
use Statamic\GraphQL\Types\AssetInterface;
use Statamic\Http\Resources\CP\Assets\AssetsFieldtypeAsset as AssetResource;
use Statamic\Query\Scopes\Filter;
use Statamic\Statamic;
use Statamic\Support\Arr;
use Statamic\Support\Str;

use function Statamic\trans as __;

class Assets extends Fieldtype
{
    use UpdatesReferences;
    protected $categories = ['media', 'relationship'];
    protected $keywords = ['file', 'files', 'image', 'images', 'video', 'videos', 'audio', 'upload'];
    protected $selectableInForms = false;

    protected function configFieldItems(): array
    {
        return [
            [
                'display' => __('Input Behavior'),
                'fields' => [
                    'container' => [
                        'display' => __('Container'),
                        'instructions' => __('statamic::fieldtypes.assets.config.container'),
                        'type' => 'asset_container',
                        'max_items' => 1,
                        'mode' => 'select',
                        'required' => true,
                        'default' => AssetContainer::all()->count() == 1 ? AssetContainer::all()->first()->handle() : null,
                        'force_in_config' => true,
                        'width' => '50',
                    ],
                    'allow_uploads' => [
                        'display' => __('Allow Uploads'),
                        'instructions' => __('statamic::fieldtypes.assets.config.allow_uploads'),
                        'type' => 'toggle',
                        'default' => true,
                        'width' => '50',
                    ],
                    'folder' => [
                        'display' => __('Folder'),
                        'instructions' => __('statamic::fieldtypes.assets.config.folder'),
                        'type' => 'asset_folder',
                        'max_items' => 1,
                        'mode' => 'select',
                        'if' => [
                            'container' => 'not empty',
                        ],
                        'width' => '50',
                    ],
                    'dynamic' => [
                        'display' => __('Dynamic Folder'),
                        'instructions' => __('statamic::fieldtypes.assets.config.dynamic'),
                        'type' => 'select',
                        'clearable' => true,
                        'options' => [
                            'id' => __('ID'),
                            'slug' => __('Slug'),
                            'author' => __('Author'),
                        ],
                        'validate' => 'in:id,slug,author',
                        'if' => [
                            'container' => 'not empty',
                        ],
                        'width' => '50',
                    ],
                    'restrict' => [
                        'display' => __('Restrict to Folder'),
                        'instructions' => __('statamic::fieldtypes.assets.config.restrict'),
                        'type' => 'toggle',
                        'if' => [
                            'container' => 'not empty',
                            'dynamic' => 'empty',
                        ],
                        'width' => '50',
                    ],
                ],
            ],
            [
                'display' => __('Appearance'),
                'fields' => [
                    'mode' => [
                        'display' => __('UI Mode'),
                        'instructions' => __('statamic::fieldtypes.assets.config.mode'),
                        'type' => 'button_group',
                        'default' => 'list',
                        'options' => [
                            'grid' => __('Grid'),
                            'list' => __('List'),
                            'compact' => __('Compact'),
                            'full' => __('Full'),
                        ],
                        'width' => '50',
                    ],
                    'aspect_ratio' => [
                        'display' => __('Preview Aspect Ratio'),
                        'instructions' => __('statamic::fieldtypes.assets.config.aspect_ratio'),
                        'type' => 'select',
                        'label_html' => true,
                        'searchable' => false,
                        'default' => '8/3',
                        'options' => $this->aspectRatioOptions(),
                        'if' => ['mode' => 'equals full'],
                        'width' => '50',
                    ],
                    'show_filename' => [
                        'display' => __('Show Filename'),
                        'instructions' => __('statamic::fieldtypes.assets.config.show_filename'),
                        'type' => 'toggle',
                        'default' => true,
                        'unless' => ['mode' => 'equals full'],
                        'width' => '50',
                    ],
                    'show_set_alt' => [
                        'display' => __('Show Set Alt'),
                        'instructions' => __('statamic::fieldtypes.assets.config.show_set_alt'),
                        'type' => 'toggle',
                        'default' => true,
                        'width' => '50',
                    ],
                ],
            ],
            [
                'display' => __('Boundaries & Limits'),
                'fields' => [
                    'max_files' => [
                        'display' => __('Max Files'),
                        'instructions' => __('statamic::fieldtypes.assets.config.max_files'),
                        'min' => 1,
                        'type' => 'integer',
                        'width' => '50',
                    ],
                    'min_files' => [
                        'display' => __('Min Files'),
                        'instructions' => __('statamic::fieldtypes.assets.config.min_files'),
                        'min' => 1,
                        'type' => 'integer',
                        'width' => '50',
                    ],
                ],
            ],
            [
                'display' => __('Advanced'),
                'fields' => [
                    'query_scopes' => [
                        'display' => __('Query Scopes'),
                        'instructions' => __('statamic::fieldtypes.assets.config.query_scopes'),
                        'type' => 'taggable',
                        'options' => Scope::all()
                            ->reject(fn ($scope) => $scope instanceof Filter)
                            ->map->handle()
                            ->values()
                            ->all(),
                    ],
                ],
            ],
        ];
    }

    protected function aspectRatioOptions(): array
    {
        return collect(['8/3', '2/1', '16/9', '3/2', '4/3', '1/1', '3/4', '2/3', '9/16'])
            ->mapWithKeys(function (string $ratio) {
                $label = str_replace('/', ':', $ratio);
                $svg = Statamic::svg('aspect-ratios/'.str_replace('/', '-', $ratio), 'h-5 w-7 shrink-0');

                return [
                    $ratio => <<<HTML
                        <span class="flex items-center gap-2" title="{$label}">
                            {$svg}
                            <span>{$label}</span>
                        </span>
                        HTML,
                ];
            })
            ->all();
    }

    public function canHaveDefault()
    {
        return false;
    }

    public function preProcess($values)
    {
        if (is_null($values)) {
            return [];
        }

        return collect($values)->map(function ($value) {
            return $this->valueToId($value);
        })->filter()->values()->all();
    }

    protected function valueToId($value)
    {
        if (Str::contains($value, '::')) {
            return $value;
        }

        return optional($this->container()->asset($value))->id();
    }

    public function process($data)
    {
        $max_files = (int) $this->config('max_files');

        $values = collect($data)->map(function ($id) {
            return Asset::findOrFail($id)->path();
        });

        return $this->config('max_files') === 1 ? $values->first() : $values->all();
    }

    public function preload()
    {
        $container = $this->container();

        return [
            'data' => $this->getItemData($this->field->value() ?? $this->defaultValue),
            'container' => $this->containerForPreload($container),
            'dynamicFolder' => $dynamicFolder = $this->dynamicFolder(),
            'rename_folder' => $this->renameFolderAction($dynamicFolder),
            'columns' => $this->getColumns(),
        ];
    }

    private function containerForPreload($container)
    {
        // It's the same for every assets field that uses the container, and a page can have a lot of them.
        return Blink::once('assets-fieldtype-container-'.$container->handle().'-'.User::current()?->id(), fn () => [
            'id' => $container->id(),
            'title' => $container->title(),
            'edit_url' => $container->editUrl(),
            'delete_url' => $container->deleteUrl(),
            'blueprint_url' => cp_route('blueprints.asset-containers.edit', $container->handle()),
            'can_view' => User::current()->can('view', $container),
            'can_upload' => User::current()->can('store', [\Statamic\Contracts\Assets\Asset::class, $container]),
            'can_edit' => User::current()->can('edit', $container),
            'can_delete' => User::current()->can('delete', $container),
            'can_create_folders' => User::current()->can('create', [\Statamic\Contracts\Assets\AssetFolder::class, $container]),
            'sort_field' => $container->sortField(),
            'sort_direction' => $container->sortDirection(),
        ]);
    }

    protected function getColumns()
    {
        return Blink::once('assets-fieldtype-columns-'.$this->container()->handle().'-'.User::current()?->id(), fn () => $this->makeColumns())
            ->map(fn ($column) => clone $column);
    }

    private function makeColumns()
    {
        $columns = $this->container()->blueprint()->columns()->map(fn ($column) => clone $column);

        $basename = Column::make('basename')
            ->label(__('File'))
            ->visible(true)
            ->defaultVisibility(true)
            ->sortable(true)
            ->required(true);

        $size = Column::make('size')
            ->label(__('Size'))
            ->value('size_formatted')
            ->visible(true)
            ->defaultVisibility(true)
            ->sortable(true);

        $lastModified = Column::make('last_modified')
            ->label(__('Last Modified'))
            ->value('last_modified_relative')
            ->visible(true)
            ->defaultVisibility(true)
            ->sortable(true);

        $width = Column::make('width')
            ->label(__('Width'))
            ->value('width')
            ->visible(true)
            ->defaultVisibility(false)
            ->sortable(true);

        $height = Column::make('height')
            ->label(__('Height'))
            ->value('height')
            ->visible(true)
            ->defaultVisibility(false)
            ->sortable(true);

        $duration = Column::make('duration')
            ->label(__('Duration'))
            ->value('duration_formatted')
            ->visible(true)
            ->defaultVisibility(false)
            ->sortable(true);

        $columns->put('basename', $basename);
        $columns->put('size', $size);
        $columns->put('last_modified', $lastModified);
        $columns->put('width', $width);
        $columns->put('height', $height);
        $columns->put('duration', $duration);

        $columns->setPreferred("assets.{$this->container()->handle()}.columns");

        return $columns->rejectUnlisted()->values();
    }

    private function dynamicFolder()
    {
        if (! $this->config('dynamic')) {
            return null;
        }

        // If there's already a value, get the folder from the first asset.
        // The user may have renamed the directory to differ from the entry slug.
        if (! empty($value = $this->field->value())) {
            $folder = ($folder = $this->config('folder')) ? $folder.'/' : '';
            $prefix = $this->container()->handle().'::'.$folder;
            $file = Str::after($value[0], $prefix);

            return Str::beforeLast($file, '/');
        }

        // Otherwise, use a given field's value as the folder.
        if (! in_array($field = $this->config('dynamic'), ['id', 'slug', 'author'])) {
            throw new \Exception("Dynamic folder field [$field] is invalid. Must be one of: id, slug, author");
        }

        $parent = $this->field->parent();

        if ($parent instanceof Entry) {
            $value = $parent->$field;

            // If the author field doesn't have a max_items of 1, it'll be a collection, so grab the first one.
            if ($value instanceof Collection) {
                $value = $value->first();
            }

            // If the author field had max_items 1 it would be a user, or since we got it above, use its id.
            if (is_object($value)) {
                $value = $value->id();
            }

            return $value;
        }
    }

    private function renameFolderAction($dynamicFolder)
    {
        if (! $dynamicFolder) {
            return null;
        }

        $container = $this->container();
        $folder = (($folder = $this->config('folder')) ? $folder.'/' : '').$dynamicFolder;
        $assetFolder = $container->assetFolder($folder);

        $action = Action::for($assetFolder, [
            'container' => $container->handle(),
            'folder' => $folder,
        ])->first(fn ($action) => get_class($action) === RenameAssetFolder::class)?->toArray();

        return [
            'url' => cp_route('assets.folders.actions.run', $container),
            'action' => $action,
        ];
    }

    public function getItemData($items)
    {
        $user = User::current();

        return collect($items)->map(function ($url) use ($user) {
            $asset = Asset::find($url);

            if (! $asset || ! $user->can('view', $asset)) {
                return ['id' => $url, 'url' => $url, 'invalid' => true];
            }

            return (new AssetResource($asset))->resolve()['data'];
        })->values();
    }

    public function augment($values)
    {
        $values = Arr::wrap($values);

        $single = $this->config('max_files') === 1;

        if ($single && Blink::has($key = 'assets-augment-'.json_encode($values))) {
            return Blink::get($key);
        }

        $ids = collect($values)
            ->map(fn ($value) => $this->container()->handle().'::'.$value)
            ->all();

        $query = $this->container()->queryAssets()->whereIn('path', $values);

        $query = new OrderedQueryBuilder($query, $ids);

        return $single && ! config('statamic.system.always_augment_to_query', false)
            ? Blink::once($key, fn () => $query->first())
            : $query;
    }

    public function shallowAugment($values)
    {
        $items = $this->augment($values);

        if ($this->config('max_files') === 1) {
            $items = collect([$items]);
        } else {
            $items = $items->get();
        }

        $items = $items->filter()->map(function ($item) {
            return $item->toShallowAugmentedCollection();
        });

        return $this->config('max_files') === 1 ? $items->first() : $items;
    }

    protected function container()
    {
        if ($configured = $this->config('container')) {
            if ($container = AssetContainer::find($configured)) {
                return $container;
            }

            throw new AssetContainerNotFoundException($configured);
        }

        if (($containers = AssetContainer::all())->count() === 1) {
            return $containers->first();
        }

        throw new UndefinedContainerException;
    }

    public function rules(): array
    {
        $rules = ['array'];

        if ($max = $this->config('max_files')) {
            $rules[] = 'max:'.$max;
        }

        if ($min = $this->config('min_files')) {
            $rules[] = 'min:'.$min;
        }

        return $rules;
    }

    public function fieldRules()
    {
        $classes = [
            'dimensions' => DimensionsRule::class,
            'image' => ImageRule::class,
            'max_filesize' => MaxRule::class,
            'mimes' => MimesRule::class,
            'mimetypes' => MimetypesRule::class,
            'min_filesize' => MinRule::class,
        ];

        return collect(parent::fieldRules())
            ->when($this->isAwaitingDynamicFolder(), fn ($rules) => $rules->reject(fn ($rule) => $rule === 'required'))
            ->map(function ($rule) use ($classes) {
                if (! is_string($rule)) {
                    return $rule;
                }

                $name = Str::before($rule, ':');

                if ($class = Arr::get($classes, $name)) {
                    $parameters = explode(',', Str::after($rule, ':'));

                    return new $class($parameters);
                }

                return $rule;
            })
            ->values()
            ->all();
    }

    private function isAwaitingDynamicFolder(): bool
    {
        if ($this->config('dynamic') !== 'id') {
            return false;
        }

        $parent = $this->field->parent();

        return $parent instanceof EntryCollection
            || $parent instanceof Taxonomy
            || ($parent instanceof UserContract && ! $parent->id());
    }

    public function preProcessIndex($data)
    {
        $data = Arr::wrap($data);
        $total = count($data);

        // Since we only want to display a handful of thumbnails, we'll slice it up here so we don't perform more
        // augmentation overhead than necessary. e.g. 5 thumbs then +remainder. If the remainder is 1, we may
        // as well show all 6 since the +1 would almost take up the same amount of space.
        $data = collect($data)->take(6)->all();

        $assets = $this->getItemsForPreProcessIndex($data)->map(function ($asset) {
            $arr = [
                'id' => $asset->id(),
                'basename' => $asset->basename(),
                'is_image' => $isImage = $asset->isImage(),
                'is_svg' => $asset->isSvg(),
                'extension' => $asset->extension(),
                'url' => $asset->url(),
            ];

            if ($isImage) {
                $arr['thumbnail'] = cp_route('assets.thumbnails.show', [
                    'encoded_asset' => base64_encode($asset->id()),
                    'size' => 'small',
                ]);
            }

            return $arr;
        });

        return compact('total', 'assets');
    }

    protected function getItemsForPreProcessIndex($values): Collection
    {
        if (! $augmented = $this->augment($values)) {
            return collect();
        }

        return $this->config('max_files') === 1 ? collect([$augmented]) : $augmented->get();
    }

    public function toGqlType()
    {
        $type = GraphQL::type(AssetInterface::NAME);

        if ($this->config('max_files') !== 1) {
            $type = GraphQL::listOf($type);
        }

        return $type;
    }

    public function toQueryableValue($value)
    {
        if (! $value) {
            return null;
        }

        return $this->config('max_files') === 1
            ? collect($value)->first()
            : collect($value)->filter()->all();
    }

    public function replaceAssetReferences($data, ?string $newValue, string $oldValue, string $container)
    {
        if ($this->configuredContainerHandle() !== $container) {
            return $data;
        }

        return is_string($data)
            ? $this->replaceValue($data, $newValue, $oldValue)
            : $this->replaceValuesInArray($data, $newValue, $oldValue);
    }

    protected function configuredContainerHandle(): ?string
    {
        if ($container = $this->config('container')) {
            return $container;
        }

        $containers = AssetContainer::all();

        return $containers->count() === 1
            ? $containers->first()->handle()
            : null;
    }
}
