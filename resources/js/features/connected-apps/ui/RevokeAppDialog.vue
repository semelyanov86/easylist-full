<script setup lang="ts">
import type { ConnectedApp } from '@entities/oauth-app';
import { Form } from '@inertiajs/vue3';
import { Button } from '@shared/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@shared/ui/dialog';

import ConnectedAppController from '@/actions/App/Http/Controllers/Settings/ConnectedAppController';

type Props = {
    app: ConnectedApp | null;
};

defineProps<Props>();

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <Dialog
        :open="app !== null"
        @update:open="
            (open: boolean) => {
                if (!open) emit('close');
            }
        "
    >
        <DialogContent>
            <Form
                v-if="app"
                :action="ConnectedAppController.destroy.url(app.client_id)"
                method="delete"
                @success="emit('close')"
                :options="{ preserveScroll: true }"
                class="space-y-6"
                v-slot="{ processing }"
            >
                <DialogHeader>
                    <DialogTitle>Отозвать доступ?</DialogTitle>
                    <DialogDescription>
                        Приложение «{{ app.name }}» сразу потеряет доступ к
                        вашему аккаунту. Чтобы снова им пользоваться, нужно
                        будет подключить его заново и войти.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary" @click="emit('close')">
                            Отмена
                        </Button>
                    </DialogClose>

                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="processing"
                        data-test="confirm-revoke-app-button"
                    >
                        Отозвать доступ
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
