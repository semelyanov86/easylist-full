<script setup lang="ts">
import type { OAuthConsent } from '@entities/oauth-app';
import { Check, Globe, ShieldAlert } from '@lucide/vue';
import { Alert, AlertDescription, AlertTitle } from '@shared/ui/alert';
import { Button } from '@shared/ui/button';

import { approve, deny } from '@/routes/passport/authorizations';

type Props = {
    consent: OAuthConsent;
    csrfToken: string;
};

defineProps<Props>();

// Ответ Passport — редирект на внешний адрес клиента, поэтому формы отправляются
// обычным POST браузера, а не через Inertia (XHR не может уйти на чужой домен).
const approveForm = approve.form();
const denyForm = deny.form();
</script>

<template>
    <div class="space-y-6">
        <div class="space-y-3 rounded-lg border border-border p-4">
            <div class="flex items-start gap-3">
                <div
                    class="flex size-9 shrink-0 items-center justify-center rounded-md bg-muted"
                >
                    <Globe class="size-4 text-muted-foreground" />
                </div>
                <div class="min-w-0 space-y-1">
                    <p class="text-sm text-muted-foreground">
                        После подтверждения доступ получит адрес
                    </p>
                    <p
                        class="text-base font-semibold break-all text-foreground"
                        data-test="oauth-redirect-host"
                    >
                        {{ consent.redirect_host }}
                    </p>
                    <p class="text-xs break-all text-muted-foreground">
                        {{ consent.redirect_uri }}
                    </p>
                </div>
            </div>
        </div>

        <div class="space-y-2">
            <p class="text-sm font-medium text-foreground">
                Приложение сможет:
            </p>
            <ul class="space-y-2">
                <li
                    v-for="scope in consent.scopes"
                    :key="scope"
                    class="flex items-start gap-2 text-sm text-muted-foreground"
                >
                    <Check class="mt-0.5 size-4 shrink-0 text-primary" />
                    <span>{{ scope }}</span>
                </li>
                <li
                    v-if="consent.scopes.length === 0"
                    class="flex items-start gap-2 text-sm text-muted-foreground"
                >
                    <Check class="mt-0.5 size-4 shrink-0 text-primary" />
                    <span>Работать с данными вашего аккаунта EasyList</span>
                </li>
            </ul>
        </div>

        <Alert>
            <ShieldAlert />
            <AlertTitle>Проверьте адрес</AlertTitle>
            <AlertDescription>
                Разрешайте доступ, только если вы сами подключаете это
                приложение и узнаёте адрес выше. Отозвать доступ можно в
                настройках, раздел «Подключённые приложения».
            </AlertDescription>
        </Alert>

        <p class="text-center text-xs text-muted-foreground">
            Вы вошли как {{ consent.user_name }} ({{ consent.user_email }})
        </p>

        <div class="grid gap-3 sm:grid-cols-2">
            <form :action="denyForm.action" :method="denyForm.method">
                <input type="hidden" name="_token" :value="csrfToken" />
                <input
                    type="hidden"
                    name="state"
                    :value="consent.state ?? ''"
                />
                <input
                    type="hidden"
                    name="client_id"
                    :value="consent.client_id"
                />
                <input
                    type="hidden"
                    name="auth_token"
                    :value="consent.auth_token"
                />
                <Button
                    type="submit"
                    variant="outline"
                    class="w-full"
                    data-test="oauth-deny-button"
                >
                    Отклонить
                </Button>
            </form>

            <form :action="approveForm.action" :method="approveForm.method">
                <input type="hidden" name="_token" :value="csrfToken" />
                <input
                    type="hidden"
                    name="state"
                    :value="consent.state ?? ''"
                />
                <input
                    type="hidden"
                    name="client_id"
                    :value="consent.client_id"
                />
                <input
                    type="hidden"
                    name="auth_token"
                    :value="consent.auth_token"
                />
                <Button
                    type="submit"
                    class="w-full"
                    data-test="oauth-approve-button"
                >
                    Разрешить
                </Button>
            </form>
        </div>
    </div>
</template>
