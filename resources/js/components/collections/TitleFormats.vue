<template>
    <one-or-many-sites-field
        :id
        :handle="handle"
        :value="value"
        @update:value="update"
        :column-header="__('Format')"
    ></one-or-many-sites-field>
</template>

<script>
import Fieldtype from '../fieldtypes/Fieldtype.vue';
import OneOrManySitesField from './OneOrManySitesField.vue';

export default {
    mixins: [Fieldtype],
    components: { OneOrManySitesField },
};
</script>
