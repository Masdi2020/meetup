<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Menu, X } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, provide, ref, watch } from 'vue';
import { LogoutButton } from '@/components/molecules';
import { ForceChangePasswordModal, Sidebar } from '@/components/organisms';
import { navigationByRole } from '@/config/navigation';
import type { UserRole } from '@/config/navigation';
import { edit as editProfile } from '@/routes/profile';
import type { Auth } from '@/types/auth';

const isOpen = ref(true);
const isMobile = ref(false);
const menuButton = ref<HTMLButtonElement | null>(null);
let removeNavigateListener: (() => void) | undefined;

const sidebarOffset = computed(() => {
    if (isMobile.value) {
        return '0px';
    }

    return isOpen.value ? '244px' : '76px';
});

provide('sidebarOffset', sidebarOffset);

const syncViewport = () => {
    const mobile = window.matchMedia('(max-width: 768px)').matches;

    if (mobile !== isMobile.value) {
        isOpen.value = !mobile;
    }

    isMobile.value = mobile;
};

onMounted(() => {
    syncViewport();
    window.addEventListener('resize', syncViewport);
    removeNavigateListener = router.on('navigate', () => {
        if (isMobile.value) {
            isOpen.value = false;
        }
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', syncViewport);
    removeNavigateListener?.();
});

const page = usePage<{ auth: Auth; name: string }>();

watch(
    () => page.props.name,
    (name) => {
        document.title = name;
    },
    { immediate: true },
);

const navigation = computed(() => {
    const role = page.props.auth.user?.role as UserRole | undefined;

    return navigationByRole[role ?? 'user'];
});

const mobileNavigation = computed(() =>
    isMobile.value ? navigation.value.mobile : undefined,
);
const hasBottomNavigation = computed(() => Boolean(mobileNavigation.value));

watch(
    [isOpen, hasBottomNavigation],
    ([open, hasNavbar], [wasOpen, hadNavbar]) => {
        if (!hasNavbar || !hadNavbar || open === wasOpen) {
            return;
        }

        if (open) {
            document.getElementById('app-navigation')?.focus();
        } else {
            menuButton.value?.focus();
        }
    },
    { flush: 'post' },
);

const currentPath = computed(() => {
    const url = page.url.split(/[?#]/)[0] || '/';

    return url.length > 1 ? url.replace(/\/$/, '') : url;
});

const activeMenuTo = computed(() => {
    return navigation.value.items
        .filter((item) => {
            const target =
                item.to.length > 1 ? item.to.replace(/\/$/, '') : item.to;

            return (
                currentPath.value === target ||
                (target !== '/' && currentPath.value.startsWith(`${target}/`))
            );
        })
        .sort((a, b) => b.to.length - a.to.length)[0]?.to;
});
const isDrawerActive = computed(
    () =>
        isOpen.value ||
        currentPath.value === editProfile.url() ||
        mobileNavigation.value?.groups.some((group) =>
            group.items.some((item) => item.to === activeMenuTo.value),
        ),
);
</script>

<template>
    <div
        class="layout"
        :class="{ 'layout--bottom-navigation': hasBottomNavigation }"
        @keydown.esc="hasBottomNavigation && (isOpen = false)"
    >
        <a
            class="skip-link"
            href="#main-content"
            :inert="hasBottomNavigation && isOpen"
            >Lewati ke konten utama</a
        >
        <header class="mobile-header">
            <img src="/favicon.svg" alt="" width="28" height="28" />
            <span>{{ page.props.name }}</span>
        </header>
        <button
            v-if="isMobile && !isOpen && !hasBottomNavigation"
            class="mobile-menu-button"
            type="button"
            aria-label="Buka menu navigasi"
            @click="isOpen = true"
        >
            <Menu :size="22" aria-hidden="true" />
        </button>
        <button
            v-if="isMobile && isOpen"
            class="sidebar-backdrop"
            type="button"
            :tabindex="hasBottomNavigation ? -1 : undefined"
            aria-label="Tutup menu navigasi"
            @click="isOpen = false"
        />
        <Sidebar
            id="app-navigation"
            class="navigation-drawer"
            :inert="hasBottomNavigation && !isOpen"
            :tabindex="hasBottomNavigation ? -1 : undefined"
            :is-open="isOpen"
            :menus="navigation.items"
            :menu-groups="mobileNavigation?.groups"
            :brand="page.props.name"
            :subtitle="navigation.brand"
            :active-to="activeMenuTo"
            :user-name="page.props.auth.user?.name"
            :user-role="page.props.auth.user?.role"
            @toggle="isOpen = !isOpen"
        >
            <template #sidebar-footer>
                <LogoutButton compact />
            </template>
        </Sidebar>

        <nav
            v-if="mobileNavigation"
            class="bottom-navigation fixed inset-x-0 bottom-0 z-[900] grid auto-cols-fr grid-flow-col border-t border-(--ui-border) bg-(--ui-surface) px-2 shadow-[0_-4px_18px_rgb(15_23_42/8%)]"
            aria-label="Navigasi utama"
        >
            <Link
                v-for="tab in mobileNavigation.tabs"
                :key="tab.to"
                :href="tab.to"
                class="bottom-navigation__item"
                :class="{ 'is-active': !isOpen && tab.to === activeMenuTo }"
                :aria-current="tab.to === activeMenuTo ? 'page' : undefined"
            >
                <component :is="tab.icon" :size="20" aria-hidden="true" />
                {{ tab.name }}
            </Link>
            <button
                ref="menuButton"
                type="button"
                class="bottom-navigation__item"
                :class="{ 'is-active': isDrawerActive }"
                :aria-expanded="isOpen"
                aria-controls="app-navigation"
                @click="isOpen = !isOpen"
            >
                <component
                    :is="isOpen ? X : Menu"
                    :size="20"
                    aria-hidden="true"
                />
                {{ isOpen ? 'Tutup' : 'Menu' }}
            </button>
        </nav>

        <ForceChangePasswordModal />
        <main
            id="main-content"
            class="content"
            :class="{ collapsed: !isOpen }"
            :inert="hasBottomNavigation && isOpen"
            tabindex="-1"
        >
            <div class="content-inner"><slot /></div>
        </main>
    </div>
</template>

<style scoped>
.layout {
    min-height: 100vh;
}

.content {
    margin-left: 244px;
    min-height: 100vh;
    min-width: 0;
    background: var(--ui-background);
    padding: var(--ui-page-padding);
    transition: margin-left 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}
.content-inner {
    width: 100%;
    min-width: 0;
    max-width: var(--ui-content-width);
    margin-inline: auto;
}

.content.collapsed {
    margin-left: 76px;
}

.mobile-menu-button {
    display: none;
}
.mobile-header {
    display: none;
}
.layout--bottom-navigation {
    --bottom-navigation-height: calc(64px + env(safe-area-inset-bottom, 0px));
}
.bottom-navigation {
    height: var(--bottom-navigation-height);
    padding-bottom: env(safe-area-inset-bottom, 0px);
}
.bottom-navigation__item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    border-radius: var(--ui-radius);
    color: var(--ui-muted);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}
.bottom-navigation__item.is-active {
    background: var(--ui-surface-soft);
    color: var(--ui-primary);
}
.bottom-navigation__item:focus-visible {
    outline-offset: -3px;
}
.skip-link {
    position: fixed;
    top: 8px;
    left: 8px;
    z-index: 1100;
    padding: 12px 16px;
    border-radius: var(--ui-radius);
    background: white;
    color: var(--ui-primary);
    transform: translateY(-150%);
}
.skip-link:focus {
    transform: translateY(0);
}

@media (max-width: 768px) {
    .content,
    .content.collapsed {
        margin-left: 0;
        padding-top: 16px;
    }
    .layout--bottom-navigation .content {
        padding-bottom: calc(
            var(--ui-page-padding) + var(--bottom-navigation-height) +
                var(--floating-action-space, 0px)
        );
    }
    .layout--bottom-navigation .mobile-header {
        padding-left: 16px;
    }
    .layout--bottom-navigation .navigation-drawer {
        height: calc(100dvh - var(--bottom-navigation-height));
    }
    .layout--bottom-navigation .sidebar-backdrop {
        bottom: var(--bottom-navigation-height);
    }
    .mobile-header {
        display: flex;
        min-height: 72px;
        align-items: center;
        gap: 10px;
        padding: 14px 16px 14px 76px;
        border-bottom: 1px solid var(--ui-border);
        background: var(--ui-surface);
        color: var(--ui-heading);
        font-weight: 700;
    }
    .mobile-menu-button {
        position: absolute;
        top: 14px;
        left: 16px;
        z-index: 900;
        display: grid;
        width: 44px;
        height: 44px;
        place-items: center;
        border: 0;
        border-radius: 10px;
        background: linear-gradient(145deg, #2563eb, #173b7a);
        color: white;
        font-size: 22px;
        box-shadow: 0 4px 14px rgb(15 23 42 / 20%);
    }
    .sidebar-backdrop {
        position: fixed;
        inset: 0;
        z-index: 999;
        border: 0;
        background: rgb(15 23 42 / 48%);
    }
}

@media (prefers-reduced-motion: reduce) {
    .content {
        transition: none;
    }
}
</style>
