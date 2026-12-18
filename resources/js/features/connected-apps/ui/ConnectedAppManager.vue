<script setup lang="ts">
import type { ConnectedApp } from '@entities/oauth-app';
import Heading from '@shared/components/Heading.vue';
import { ref } from 'vue';

import ConnectedAppList from './ConnectedAppList.vue';
import RevokeAppDialog from './RevokeAppDialog.vue';

type Props = {
    apps: ConnectedApp[];
    mcpUrl: string;
};

defineProps<Props>();

const appToRevoke = ref<ConnectedApp | null>(null);
</script>

<template>
    <div class="space-y-6">
        <Heading
            variant="small"
            title="Подключённые приложения"
            description="ИИ-ассистенты с доступом к EasyList через MCP"
        />

        <div
            class="space-y-3 rounded-lg border border-border bg-muted p-4 text-sm"
        >
            <div class="space-y-1">
                <p class="text-foreground">Адрес MCP-сервера</p>
                <code class="block font-mono break-all text-foreground">{{
                    mcpUrl
                }}</code>
            </div>
            <p class="text-muted-foreground">
                claude.ai: «Настройки → Коннекторы → Add custom connector»,
                вставьте этот адрес.
            </p>
            <div class="space-y-1">
                <p class="text-muted-foreground">Claude Code:</p>
                <code class="block font-mono break-all text-foreground"
                    >claude mcp add --transport http easylist {{ mcpUrl }}</code
                >
            </div>
            <p class="text-muted-foreground">
                Вход — вашим аккаунтом EasyList с двухфакторной аутентификацией.
            </p>
        </div>

        <ConnectedAppList :apps="apps" @revoke="appToRevoke = $event" />

        <RevokeAppDialog :app="appToRevoke" @close="appToRevoke = null" />
    </div>
</template>
