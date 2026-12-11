<script setup>
import Head from '@/pages/layout/Head.vue';
import Outside from '@/pages/layout/Outside.vue';
import { AuthCard, Button } from '@ui';

defineOptions({ layout: Outside });

defineProps(['isLoggedIn', 'loginUrl', 'logoutUrl']);
</script>

<template>
    <Head :title="__('Unauthorized')" />

    <AuthCard
        icon="key"
        :title="__('Unauthorized')"
        :description="__('You do not have permission to access this URL')"
    >
        <div v-if="isLoggedIn || loginUrl" class="flex justify-center">
            <Button
                as="a"
                variant="primary"
                :href="isLoggedIn ? logoutUrl : loginUrl"
                class="w-full"
                :text="isLoggedIn ? __('Log out') : __('Log in')"
            />
        </div>
    </AuthCard>
</template>
