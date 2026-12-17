<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown, Settings, UserRound, X } from '@lucide/vue';
import { onClickOutside } from '@vueuse/core';
import { nextTick, ref, useId, watch } from 'vue';
import LogoutButton from './LogoutButton.vue';
import { accountInitials, accountRoleLabel } from '@/lib/accountIdentity';
import { edit } from '@/routes/profile';
import type { User } from '@/types/auth';

const props = defineProps<{
    user: User;
    mobile?: boolean;
    profileActive: boolean;
}>();
const id = useId();
const open = ref(false);
const root = ref<HTMLElement>();
const trigger = ref<HTMLButtonElement>();
const panel = ref<HTMLDialogElement | HTMLElement>();
const page = usePage();

function close(restore = true) {
    if (!open.value) {
        return;
    }

    open.value = false;

    if (panel.value instanceof HTMLDialogElement) {
        panel.value.close();
    }

    if (restore) {
        trigger.value?.focus({ preventScroll: true });
    }
}
async function toggle() {
    if (open.value) {
        close();

        return;
    }

    open.value = true;
    await nextTick();

    if (panel.value instanceof HTMLDialogElement) {
        panel.value.showModal();
    }
}
function leave(event: FocusEvent) {
    if (
        !props.mobile &&
        event.relatedTarget instanceof Node &&
        !root.value?.contains(event.relatedTarget)
    ) {
        close(false);
    }
}
function focusContent() {
    nextTick(() =>
        document.getElementById('main-content')?.focus({ preventScroll: true }),
    );
}
onClickOutside(root, () => {
    if (!props.mobile) {
        close(false);
    }
});
watch(
    () => page.url,
    () => close(false),
);
</script>
<template>
    <div
        ref="root"
        class="account-menu"
        @focusout="leave"
        @keydown.esc.stop="close()"
    >
        <button
            ref="trigger"
            type="button"
            class="account-trigger"
            :class="{ 'account-tab': mobile, selected: profileActive || open }"
            :aria-expanded="open"
            :aria-controls="id"
            :aria-haspopup="mobile ? 'dialog' : undefined"
            :aria-label="mobile ? 'Akun' : 'Akun ' + user.name"
            :aria-current="profileActive ? 'page' : undefined"
            @click="toggle"
        >
            <template v-if="mobile"
                ><UserRound :size="20" aria-hidden="true" />Akun</template
            >
            <template v-else
                ><span class="avatar" aria-hidden="true">{{
                    accountInitials(user.name)
                }}</span
                ><span class="truncate">{{ user.name }}</span
                ><ChevronDown :size="16" aria-hidden="true"
            /></template>
        </button>
        <component
            :is="mobile ? 'dialog' : 'section'"
            v-if="mobile || open"
            :id="id"
            ref="panel"
            class="account-panel"
            :aria-labelledby="id + '-title'"
            @cancel.prevent="close()"
            @click.self="mobile && close()"
        >
            <div class="account-body">
                <header class="flex items-center justify-between">
                    <h2 :id="id + '-title'" class="font-bold">Akun saya</h2>
                    <button
                        type="button"
                        class="grid size-11 place-items-center"
                        aria-label="Tutup akun"
                        @click="close()"
                    >
                        <X :size="20" />
                    </button>
                </header>
                <div class="identity">
                    <span class="avatar" aria-hidden="true">{{
                        accountInitials(user.name)
                    }}</span>
                    <div class="min-w-0">
                        <strong>{{ user.name }}</strong
                        ><small>{{ accountRoleLabel(user.role) }}</small>
                    </div>
                </div>
                <Link
                    :href="edit()"
                    class="profile-link"
                    @before="close(false)"
                    @success="focusContent"
                    ><Settings :size="20" aria-hidden="true" /><span
                        >Pengaturan profil<small
                            >Ubah nama, username, dan kata sandi</small
                        ></span
                    ></Link
                >
                <LogoutButton
                    class="account-logout"
                    label="Keluar dari akun"
                    @click.capture="close(false)"
                /></div
        ></component>
    </div>
</template>
<style scoped>
.account-menu {
    position: relative;
    min-width: 0;
}
.account-trigger,
.identity,
.profile-link {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 44px;
}
.account-trigger {
    max-width: min(22rem, 100%);
    padding: 4px 12px;
    border-radius: var(--ui-radius);
    color: var(--ui-heading);
    font-weight: 600;
}
.account-tab {
    width: 100%;
    height: 100%;
    flex-direction: column;
    justify-content: center;
    gap: 4px;
    font-size: 12px;
    color: var(--ui-muted);
}
.selected,
.account-trigger:hover,
.profile-link:hover {
    background: var(--ui-surface-soft);
    color: var(--ui-primary);
}
.account-tab.selected {
    font-weight: 750;
}
.avatar {
    display: grid;
    place-items: center;
    flex: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--ui-primary);
    color: white;
    font-size: 13px;
    font-weight: 700;
}
.account-panel {
    background: var(--ui-surface);
    color: var(--ui-heading);
    padding: 0;
}
section.account-panel {
    position: absolute;
    right: 0;
    top: 100%;
    width: max-content;
    max-width: min(22rem, 90vw);
    z-index: 900;
    border: 1px solid var(--ui-border);
    border-radius: var(--ui-card-radius);
    box-shadow: 0 4px 14px rgb(15 23 42 / 12%);
}
.account-body {
    padding: 8px 16px 12px;
}
.identity {
    padding-block: 12px;
    border-bottom: 1px solid var(--ui-border);
    overflow-wrap: anywhere;
}
small {
    display: block;
    font-size: 13px;
    font-weight: 400;
    color: var(--ui-muted);
}
.profile-link {
    padding-block: 10px;
    font-weight: 600;
}
.account-panel .account-logout {
    min-height: 44px;
    color: var(--ui-danger);
    border: 0;
    padding-inline: 0;
    font-size: 14px;
    background: transparent;
}
.account-panel .account-logout:hover {
    background: var(--ui-surface-soft);
    color: var(--ui-danger);
    text-decoration: underline;
}
dialog.account-panel {
    position: fixed;
    inset: auto 0 0;
    margin: 0;
    width: 100%;
    max-width: none;
    max-height: calc(100dvh - env(safe-area-inset-top) - 12px);
    overflow-y: auto;
    overscroll-behavior: contain;
    border-radius: 20px 20px 0 0;
    padding-bottom: env(safe-area-inset-bottom);
}
dialog::backdrop {
    background: rgb(15 23 42 / 42%);
}
:global(html:has(dialog.account-panel[open])) {
    overflow: hidden;
}
:global(.layout:has(dialog.account-panel[open]) .add-action) {
    visibility: hidden;
}
@media (prefers-reduced-motion: no-preference) {
    dialog.account-panel {
        transform: translateY(100%);
        transition:
            transform 180ms ease-out,
            display 180ms allow-discrete,
            overlay 180ms allow-discrete;
    }
    dialog.account-panel[open] {
        transform: translateY(0);
    }
    @starting-style {
        dialog.account-panel[open] {
            transform: translateY(100%);
        }
    }
}
</style>
