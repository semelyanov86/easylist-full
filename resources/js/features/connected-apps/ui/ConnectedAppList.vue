<script setup lang="ts">
import type { ConnectedApp } from '@entities/oauth-app';
import { PlugZap, Trash2 } from '@lucide/vue';
import { Button } from '@shared/ui/button';

type Props = {
    apps: ConnectedApp[];
};

defineProps<Props>();

const emit = defineEmits<{
    revoke: [app: ConnectedApp];
}>();

const formatDate = (dateString: string): string => {
    return new Date(dateString).toLocaleDateString('ru-RU', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};
</script>

<template>
    <div v-if="apps.length > 0" class="space-y-3">
        <div
            v-for="app in apps"
            :key="app.client_id"
            class="flex items-center justify-between gap-3 rounded-lg border border-border p-4"
        >
            <div class="flex min-w-0 items-center gap-3">
                <div
                    class="flex size-9 shrink-0 items-center justify-center rounded-md bg-muted"
                >
                    <PlugZap class="size-4 text-muted-foreground" />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-foreground">
                        {{ app.name }}
                    </p>
                    <p
                        v-if="app.redirect_host"
                        class="truncate text-xs text-muted-foreground"
                    >
                        {{ app.redirect_host }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        <template v-if="app.granted_at">
                            Подключено {{ formatDate(app.granted_at) }}
                        </template>
                        <template v-if="app.last_used_at">
                            &middot; Использовано
                            {{ formatDate(app.last_used_at) }}
                        </template>
                        <template v-else>
                            &middot; Ещё не использовалось
                        </template>
                    </p>
                </div>
            </div>

            <Button
                variant="ghost"
                size="icon"
                :aria-label="`Отозвать доступ ${app.name}`"
                @click="emit('revoke', app)"
                data-test="revoke-app-button"
            >
                <Trash2 class="size-4 text-muted-foreground" />
            </Button>
        </div>
    </div>

    <p v-else class="text-sm text-muted-foreground">
        Нет приложений с доступом к вашему аккаунту.
    </p>
</template>
