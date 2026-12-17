<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import AppButton from './AppButton.vue';

withDefaults(
    defineProps<{
        label: string;
        showVerb?: boolean;
        href?: string;
        size?: 'sm' | 'lg';
    }>(),
    { size: 'lg', showVerb: true },
);
</script>

<template>
    <component
        :is="href ? Link : AppButton"
        v-bind="href ? { href } : { type: 'button', size }"
        class="add-action"
        :class="{ 'add-action--link': href }"
        :aria-label="`Tambah ${label}`"
    >
        <Plus :size="18" aria-hidden="true" />
        <span>
            <span v-if="showVerb" class="add-action__verb">Tambah&nbsp;</span
            >{{ label }}
        </span>
    </component>
</template>

<style scoped>
.add-action {
    gap: 6px;
}

.add-action--link {
    display: none;
    align-items: center;
    padding: 8px 16px;
    background: var(--ui-primary);
    color: white;
    font-size: 14px;
    font-weight: 600;
}

.add-action--link:hover {
    background: var(--ui-primary-hover);
}

:global(.layout--bottom-navigation .content:has(.add-action)) {
    --floating-action-space: 56px;
}

:global(.layout--bottom-navigation .add-action:is(button, a)) {
    position: fixed;
    right: max(16px, env(safe-area-inset-right, 0px));
    bottom: calc(var(--bottom-navigation-height) + 12px);
    z-index: 900;
    display: inline-flex;
    width: fit-content;
    min-height: 48px;
    padding: 8px 16px;
    border-radius: 999px;
    box-shadow: 0 6px 18px rgb(15 23 42 / 22%);
    font-size: 14px;
}

:global(.layout--bottom-navigation .add-action__verb) {
    display: none;
}
</style>
