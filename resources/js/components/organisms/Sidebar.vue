<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu } from '@lucide/vue';
import { computed } from 'vue';
import type { NavigationItem } from '@/config/navigation';
import { edit as editProfile } from '@/routes/profile';

const page = usePage();
const isProfilePage = computed(
    () => page.url.split(/[?#]/)[0] === editProfile.url(),
);

const props = withDefaults(
    defineProps<{
        isOpen: boolean;
        menus: NavigationItem[];
        menuGroups?: { label: string; items: NavigationItem[] }[];
        brand?: string;
        subtitle?: string;
        activeTo?: string;
        userName?: string;
        userRole?: string;
    }>(),
    {
        brand: 'MEETUP',
        subtitle: 'Meeting Room',
        userName: 'Pengguna',
        userRole: 'user',
    },
);

const emit = defineEmits<{
    (e: 'toggle'): void;
}>();

const userInitials = computed(() =>
    props.userName
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word.charAt(0))
        .join('')
        .toUpperCase(),
);

const roleLabel = computed(
    () =>
        ({
            super_admin: 'Super Admin',
            admin: 'Admin',
            display: 'Display',
            user: 'Pengguna',
        })[props.userRole] ?? props.userRole,
);
const toggleLabel = computed(() =>
    props.isOpen ? 'Ciutkan sidebar' : 'Buka sidebar',
);
</script>

<template>
    <aside
        class="sidebar"
        :class="{ 'sidebar--collapsed': !isOpen }"
        aria-label="Navigasi utama"
    >
        <header class="sidebar__header">
            <Transition name="brand-fade">
                <div v-if="isOpen" class="brand-lockup">
                    <span class="brand-lockup__mark">
                        <img src="/favicon.svg" alt="" aria-hidden="true" />
                    </span>
                    <span class="brand-lockup__copy">
                        <strong>{{ brand }}</strong>
                        <small>{{ subtitle }}</small>
                    </span>
                </div>
            </Transition>

            <button
                v-if="!menuGroups"
                type="button"
                class="sidebar__toggle"
                :aria-label="toggleLabel"
                :title="toggleLabel"
                @click="emit('toggle')"
            >
                <Menu
                    class="sidebar__hamburger"
                    :class="{ 'sidebar__hamburger--collapsed': !isOpen }"
                    :size="21"
                    :stroke-width="2.1"
                    aria-hidden="true"
                />
            </button>
        </header>

        <div v-if="isOpen && !menuGroups" class="sidebar__section-label">
            Navigasi
        </div>

        <nav class="sidebar__nav">
            <template
                v-for="group in menuGroups ?? [{ label: '', items: menus }]"
                :key="group.label"
            >
                <h2 v-if="group.label" class="sidebar__group-label">
                    {{ group.label }}
                </h2>
                <Link
                    v-for="menu in group.items"
                    :key="menu.to"
                    :href="menu.to"
                    class="menu-item"
                    :class="{
                        'menu-item--collapsed': !isOpen,
                        'menu-item--active': menu.to === activeTo,
                    }"
                    :title="!isOpen ? menu.name : undefined"
                    :aria-label="!isOpen ? menu.name : undefined"
                    :aria-current="menu.to === activeTo ? 'page' : undefined"
                    :aria-disabled="menu.to === activeTo ? 'true' : undefined"
                    :tabindex="menu.to === activeTo ? -1 : undefined"
                    @click="menu.to === activeTo && $event.preventDefault()"
                >
                    <span class="menu-item__icon">
                        <component
                            :is="menu.icon"
                            :size="20"
                            :stroke-width="1.9"
                        />
                    </span>
                    <span class="menu-item__text" :aria-hidden="!isOpen">
                        {{ menu.name }}
                    </span>
                </Link>
            </template>
        </nav>

        <footer class="sidebar__footer">
            <h2 v-if="menuGroups" class="sidebar__group-label">Akun</h2>
            <Link
                :href="editProfile()"
                class="user-card"
                :class="{
                    'user-card--collapsed': !isOpen,
                    'user-card--active': isProfilePage,
                }"
                title="Buka profil"
                :aria-label="`Buka profil ${userName}`"
                :aria-current="isProfilePage ? 'page' : undefined"
            >
                <span class="user-card__avatar">{{ userInitials }}</span>
                <span v-if="isOpen" class="user-card__identity">
                    <strong>{{ userName }}</strong>
                    <small>{{ roleLabel }}</small>
                </span>
            </Link>
            <slot name="sidebar-footer" />
        </footer>
    </aside>
</template>

<style scoped>
.sidebar {
    position: fixed;
    z-index: 1000;
    top: 0;
    left: 0;
    display: flex;
    width: 244px;
    height: 100vh;
    height: 100dvh;
    flex-direction: column;
    overflow: hidden;
    border-right: 1px solid rgb(255 255 255 / 9%);
    background: var(--ui-heading);
    color: #fff;
    transition: transform 0.2s ease-out;
}

.sidebar--collapsed {
    width: 76px;
}

.sidebar :focus-visible {
    outline: 2px solid white;
    outline-offset: 2px;
}

.sidebar__header {
    position: relative;
    z-index: 1;
    display: flex;
    min-height: 88px;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 16px;
    border-bottom: 1px solid rgb(255 255 255 / 9%);
}

.sidebar--collapsed .sidebar__header {
    justify-content: center;
    padding: 16px 12px;
}

.brand-lockup {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 12px;
}

.brand-lockup__mark {
    display: grid;
    width: 36px;
    height: 36px;
    flex: 0 0 auto;
    place-items: center;
    border: 1px solid rgb(255 255 255 / 22%);
    border-radius: var(--ui-radius);
    background: rgb(255 255 255 / 94%);
}

.brand-lockup__mark img {
    width: 29px;
    height: 29px;
    object-fit: contain;
}

.brand-lockup__copy {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.brand-lockup__copy strong {
    overflow: hidden;
    font-size: 14px;
    font-weight: 750;
    letter-spacing: 0.01em;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.brand-lockup__copy small {
    margin-top: 2px;
    overflow: hidden;
    color: #a9bee8;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.sidebar__toggle {
    display: grid;
    width: 44px;
    height: 44px;
    flex: 0 0 auto;
    place-items: center;
    border: 1px solid rgb(255 255 255 / 12%);
    border-radius: var(--ui-radius);
    background: rgb(255 255 255 / 7%);
    color: #dbeafe;
    cursor: pointer;
    transition:
        border-color 0.2s ease,
        background 0.2s ease,
        transform 0.2s ease;
}

.sidebar__toggle:hover {
    border-color: rgb(255 255 255 / 24%);
    background: rgb(255 255 255 / 14%);
    transform: translateY(-1px);
}

.sidebar--collapsed .sidebar__toggle {
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
}

.sidebar--collapsed .sidebar__toggle:hover {
    transform: translateX(-50%) translateY(-1px);
}

.sidebar__hamburger {
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}

.sidebar__hamburger--collapsed {
    transform: scale(0.9);
}

.sidebar__section-label,
.sidebar__group-label {
    color: #b6cce3;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.sidebar__section-label {
    padding: 20px 24px 8px;
}

.sidebar__group-label {
    padding: 12px 12px 4px;
}

.sidebar__nav {
    position: relative;
    z-index: 1;
    display: flex;
    min-height: 0;
    flex: 1;
    flex-direction: column;
    gap: 4px;
    overflow-x: hidden;
    overflow-y: auto;
    padding: 4px 12px 16px;
    scrollbar-width: thin;
    scrollbar-color: rgb(255 255 255 / 18%) transparent;
}

.sidebar--collapsed .sidebar__nav {
    align-items: center;
    padding: 16px 8px;
}

.menu-item {
    position: relative;
    display: flex;
    width: 100%;
    min-height: 48px;
    align-items: center;
    gap: 12px;
    padding: 8px 12px;
    border: 1px solid transparent;
    border-radius: var(--ui-radius);
    color: #bfd0ef;
    text-decoration: none;
    transition:
        border-color 0.2s ease,
        background 0.2s ease,
        color 0.2s ease,
        transform 0.2s ease;
}

.menu-item:hover {
    border-color: rgb(255 255 255 / 9%);
    background: rgb(255 255 255 / 8%);
    color: #fff;
    transform: translateX(2px);
}

.menu-item--active {
    background: #eff6ff;
    color: var(--ui-heading);
    cursor: default;
    pointer-events: none;
}

.menu-item--collapsed {
    width: 52px;
    justify-content: center;
    gap: 0;
    padding: 6px;
}

.menu-item--collapsed:hover {
    transform: translateY(-1px);
}

.menu-item__icon {
    display: grid;
    width: 20px;
    height: 20px;
    flex: 0 0 auto;
    place-items: center;
}

.menu-item__text {
    max-width: 150px;
    overflow: hidden;
    flex: 1;
    font-size: 14px;
    font-weight: 560;
    opacity: 1;
    text-overflow: ellipsis;
    white-space: nowrap;
    transform: translateX(0);
    transition:
        opacity 0.13s ease,
        transform 0.18s ease;
}

.menu-item--collapsed .menu-item__text {
    max-width: 0;
    flex: 0 0 auto;
    opacity: 0;
    transform: translateX(-8px);
}

.menu-item--active .menu-item__text {
    font-weight: 700;
}

.sidebar__footer {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    gap: 8px;
    padding: 12px;
    border-top: 1px solid rgb(255 255 255 / 9%);
    background: rgb(3 10 30 / 18%);
}

.sidebar__footer > .sidebar__group-label {
    grid-column: 1 / -1;
}

.sidebar--collapsed .sidebar__footer {
    grid-template-columns: 1fr;
    padding: 12px 8px;
}

.user-card {
    display: flex;
    min-width: 0;
    min-height: 48px;
    align-items: center;
    gap: 12px;
    padding: 4px;
    border-radius: var(--ui-radius);
    color: inherit;
    text-decoration: none;
}

.user-card:hover,
.user-card--active {
    background: rgb(255 255 255 / 8%);
}

.user-card:focus-visible {
    outline: 2px solid #93c5fd;
    outline-offset: 2px;
}

.user-card--collapsed {
    width: 52px;
    justify-content: center;
    margin: 0 auto;
    padding: 4px 0;
}

.user-card__avatar {
    display: grid;
    width: 38px;
    height: 38px;
    flex: 0 0 auto;
    place-items: center;
    border: 1px solid rgb(255 255 255 / 15%);
    border-radius: 12px;
    background: rgb(96 165 250 / 18%);
    color: #dbeafe;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.04em;
}

.user-card__identity {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.user-card__identity strong {
    display: -webkit-box;
    overflow: hidden;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.3;
    overflow-wrap: anywhere;
    -webkit-box-orient: vertical;
    line-clamp: 2;
    -webkit-line-clamp: 2;
}

.user-card__identity small {
    margin-top: 2px;
    color: #8fa7d3;
    font-size: 12px;
}

.brand-fade-enter-active,
.brand-fade-leave-active {
    transition:
        opacity 0.16s ease,
        transform 0.22s ease;
}

.brand-fade-enter-from,
.brand-fade-leave-to {
    opacity: 0;
    transform: translateX(-8px);
}

@media (max-width: 768px) {
    .sidebar,
    .sidebar--collapsed {
        width: min(88vw, 300px);
        transform: translateX(0);
    }

    .sidebar--collapsed {
        transform: translateX(-100%);
        pointer-events: none;
    }

    .sidebar__header {
        min-height: 82px;
    }

    .menu-item {
        min-height: 50px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .sidebar,
    .sidebar__toggle,
    .sidebar__nav,
    .menu-item,
    .menu-item__text,
    .sidebar__hamburger,
    .brand-fade-enter-active,
    .brand-fade-leave-active {
        transition: none;
    }
}
</style>
