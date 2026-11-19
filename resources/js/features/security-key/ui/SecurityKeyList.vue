<script setup lang="ts">
import type { SecurityKey } from '@entities/security-key';
import { KeyRound, Trash2 } from '@lucide/vue';
import { Button } from '@shared/ui/button';
import { ref } from 'vue';

import { useSecurityKey } from '../model/useSecurityKey';

type Props = {
    securityKeys: SecurityKey[];
};

defineProps<Props>();

const emit = defineEmits<{
    deleted: [securityKeyId: number];
}>();

const { remove, error } = useSecurityKey();

const deletingId = ref<number | null>(null);

const handleDelete = async (securityKeyId: number): Promise<void> => {
    deletingId.value = securityKeyId;

    try {
        if (await remove(securityKeyId)) {
            emit('deleted', securityKeyId);
        }
    } finally {
        deletingId.value = null;
    }
};

const formatDate = (dateString: string | null): string => {
    if (!dateString) {
        return '—';
    }

    return new Date(dateString).toLocaleDateString('ru-RU', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};
</script>

<template>
    <div v-if="securityKeys.length > 0" class="space-y-3">
        <div
            v-for="securityKey in securityKeys"
            :key="securityKey.id"
            class="flex items-center justify-between gap-4 rounded-lg border border-border bg-card p-4"
        >
            <div class="flex items-center gap-3">
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-full bg-muted"
                >
                    <KeyRound class="size-5 text-muted-foreground" />
                </div>
                <div>
                    <p class="text-sm font-medium text-foreground">
                        {{ securityKey.name }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        <span v-if="securityKey.authenticator">
                            {{ securityKey.authenticator }} ·
                        </span>
                        Добавлен {{ formatDate(securityKey.created_at) }}
                        <template v-if="securityKey.last_used_at">
                            · использован
                            {{ formatDate(securityKey.last_used_at) }}
                        </template>
                    </p>
                </div>
            </div>
            <Button
                variant="ghost"
                size="icon"
                :aria-label="`Удалить ключ ${securityKey.name}`"
                :disabled="deletingId === securityKey.id"
                @click="handleDelete(securityKey.id)"
            >
                <Trash2 class="size-4 text-destructive" />
            </Button>
        </div>

        <p v-if="error" class="text-sm text-destructive">
            {{ error }}
        </p>
    </div>
    <p v-else class="text-sm text-muted-foreground">
        Нет зарегистрированных ключей безопасности.
    </p>
</template>
