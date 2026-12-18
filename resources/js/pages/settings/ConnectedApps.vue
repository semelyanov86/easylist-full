<script setup lang="ts">
import type { ConnectedApp } from '@entities/oauth-app';
import { ConnectedAppManager } from '@features/connected-apps';
import { SettingsLayout } from '@features/settings';
import { Head } from '@inertiajs/vue3';
import { type BreadcrumbItem } from '@shared/types';
import { AppLayout } from '@widgets/app-shell';

import { index } from '@/routes/connected-apps';

type Props = {
    apps: ConnectedApp[];
    mcpUrl: string;
};

defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Подключённые приложения',
        href: index().url,
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Подключённые приложения" />

        <h1 class="sr-only">Подключённые приложения</h1>

        <SettingsLayout>
            <ConnectedAppManager :apps="apps" :mcp-url="mcpUrl" />
        </SettingsLayout>
    </AppLayout>
</template>
