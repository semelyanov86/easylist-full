<script setup lang="ts">
import { KeyRound } from '@lucide/vue';
import { Button } from '@shared/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@shared/ui/dialog';
import { Input } from '@shared/ui/input';
import { ref } from 'vue';

import { useSecurityKey } from '../model/useSecurityKey';

const emit = defineEmits<{
    registered: [];
}>();

const { register, loading, error } = useSecurityKey();

const showDialog = ref<boolean>(false);
const name = ref<string>('');

const handleRegister = async (): Promise<void> => {
    if (!name.value.trim()) {
        error.value = 'Укажите название ключа.';

        return;
    }

    const success = await register(name.value);

    if (success) {
        showDialog.value = false;
        name.value = '';
        emit('registered');
    }
};

const openDialog = (): void => {
    error.value = null;
    name.value = '';
    showDialog.value = true;
};
</script>

<template>
    <div>
        <Button @click="openDialog">
            <KeyRound class="size-4" />
            Добавить ключ безопасности
        </Button>

        <Dialog :open="showDialog" @update:open="showDialog = $event">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Регистрация ключа безопасности</DialogTitle>
                    <DialogDescription>
                        Введите название ключа, затем вставьте его и коснитесь,
                        когда браузер попросит.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4">
                    <Input
                        v-model="name"
                        placeholder="Например: YubiKey 5"
                        :disabled="loading"
                    />

                    <p v-if="error" class="text-sm text-destructive">
                        {{ error }}
                    </p>
                </div>

                <DialogFooter>
                    <Button
                        variant="outline"
                        :disabled="loading"
                        @click="showDialog = false"
                    >
                        Отмена
                    </Button>
                    <Button :disabled="loading" @click="handleRegister">
                        {{ loading ? 'Регистрация...' : 'Зарегистрировать' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
