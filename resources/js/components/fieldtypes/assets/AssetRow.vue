<template>
    <!-- A flex row, so the actions sit beside the filename and it truncates instead of being covered. -->
    <tr class="group flex bg-white hover:bg-gray-50 dark:bg-gray-900 dark:hover:bg-gray-900 border-b dark:border-gray-600 last:border-b-0" :class="{ 'cursor-grab': !readOnly, 'read-only-field:not-dark:bg-gray-100 read-only-field:not-dark:hover:bg-gray-100': readOnly }">
        <td class="flex h-full min-w-0 flex-1 items-center gap-2 p-3 sm:gap-3 [.link-fieldtype_&]:py-1.5">
            <div
                v-if="canShowSvg"
                class="img svg-img flex size-7 items-center justify-center bg-cover bg-center bg-no-repeat text-center"
                :style="'background-image:url(' + thumbnail + ')'"
            ></div>
            <button
                v-else
                class="flex size-7 shrink-0 cursor-pointer items-center justify-center whitespace-nowrap"
                @click="editOrOpen"
            >
                <img
                    class="asset-thumbnail size-7 text-gray-600 max-h-full max-w-full rounded-sm object-cover"
                    loading="lazy"
                    :src="thumbnail"
                    :alt="asset.basename"
                    v-if="thumbnail"
                    @error="asset.thumbnail = null"
                />
                <file-icon :extension="asset.extension ?? 'generic'" v-else class="size-7" />
            </button>
            <!-- The badge sits beside the filename, and wraps below it when the filename would get narrower than basis-24 -->
            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2 gap-y-1 sm:gap-x-3">
                <button
                    v-if="showFilename"
                    @click="editOrOpen"
                    class="min-w-0 flex-1 basis-24 truncate text-start text-sm leading-5"
                    :class="{
                        'text-gray-600 dark:text-gray-300': !asset.invalid,
                        'text-gray-500 dark:text-gray-400': asset.invalid
                    }"
                    :title="asset.invalid ? invalidLabel : __('Edit')"
                    :aria-label="__('Edit Asset')"
                >
                    {{ label }}
                </button>
                <!-- Small badge in narrow fields, like grid view. On the right beside the filename, or with no filename (ms-auto); under the filename when it wraps. The label clips sideways only, so long translations truncate without cutting off capitals. -->
                <template v-if="!readOnly && showSetAlt && needsAlt">
                    <ui-badge
                        v-for="size in ['sm', 'default']"
                        :key="size"
                        as="button"
                        :size
                        color="sky"
                        class="min-w-0 [&>span]:min-w-0 [&>span]:overflow-x-clip [&>span]:text-ellipsis"
                        :class="[size === 'sm' ? '@xs:hidden' : 'hidden @xs:inline-flex', { 'ms-auto': !showFilename }]"
                        :text="__('Set Alt')"
                        :title="__('Set Alt')"
                        @click="editOrOpen"
                    />
                </template>
            </div>
            <div v-if="readOnly" v-text="asset.size" class="asset-filesize hidden shrink-0 px-2 text-sm leading-5 text-gray-600 dark:text-gray-400 @xs:block" />
        </td>
        <td v-if="!readOnly" class="flex shrink-0 items-center p-3 ps-0 [.link-fieldtype_&]:py-1.5">
            <div v-text="asset.size" class="asset-filesize hidden px-2 text-sm text-gray-600 dark:text-gray-400 @xs:inline" />
            <div>
                <ui-button
                    @click="remove"
                    icon="x"
                    round
                    size="xs"
                    variant="ghost"
                    :aria-label="__('Remove Asset')"
                    :title="__('Remove')"
                />

                <asset-editor
                    v-if="editingId"
                    :id="editingId"
                    :allow-deleting="false"
                    :show-navigation="siblings.length > 1"
                    :redirect-after-crop="false"
                    @previous="navigateToPrevious"
                    @next="navigateToNext"
                    @closed="closeEditor"
                    @saved="assetSaved"
                    @created="assetCreated"
                    @action-completed="actionCompleted"
                >
                </asset-editor>
            </div>
        </td>
    </tr>
</template>

<script>
import Asset from './Asset';
export default {
    mixins: [Asset],
};
</script>
