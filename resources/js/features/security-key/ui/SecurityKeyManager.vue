<script setup lang="ts">
import type { SecurityKey } from '@entities/security-key';
import { router } from '@inertiajs/vue3';
import Heading from '@shared/components/Heading.vue';

import SecurityKeyList from './SecurityKeyList.vue';
import SecurityKeyRegisterButton from './SecurityKeyRegisterButton.vue';

type Props = {
    securityKeys: SecurityKey[];
};

defineProps<Props>();

const reloadSecurityKeys = (): void => {
    router.reload({ only: ['securityKeys'] });
};
</script>

<template>
    <div class="space-y-6">
        <Heading
            variant="small"
            title="Аппаратные ключи безопасности"
            description="Ключи (YubiKey, FIDO2) для подтверждения входа после ввода пароля"
        />

        <SecurityKeyList
            :security-keys="securityKeys"
            @deleted="reloadSecurityKeys"
        />

        <SecurityKeyRegisterButton @registered="reloadSecurityKeys" />
    </div>
</template>
