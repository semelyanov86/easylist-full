<script setup lang="ts">
import type { OAuthConsent } from '@entities/oauth-app';
import { OAuthConsentForm } from '@features/oauth-consent';
import { Head } from '@inertiajs/vue3';
import { AuthLayout } from '@widgets/auth';
import { computed } from 'vue';

type Props = {
    consent: OAuthConsent;
    csrfToken: string;
};

const props = defineProps<Props>();

const description = computed(
    () =>
        `Приложение «${props.consent.client_name}» запрашивает доступ к вашему аккаунту EasyList.`,
);
</script>

<template>
    <AuthLayout title="Запрос доступа" :description="description">
        <Head title="Запрос доступа" />

        <OAuthConsentForm :consent="consent" :csrf-token="csrfToken" />
    </AuthLayout>
</template>
