<script setup lang="ts">
import { Search, X } from '@lucide/vue';
import { computed } from 'vue';
import { AppInput } from '@/components/atoms';

const props = withDefaults(
    defineProps<{
        placeholder: string;
        filterColumns?: 0 | 1 | 2;
        filtersActive?: boolean;
    }>(),
    { filterColumns: 0 },
);

const search = defineModel<string>({ required: true });
const emit = defineEmits<{
    search: [];
    reset: [];
}>();

const gridClass = computed(() => {
    return {
        'xl:grid-cols-[minmax(0,1fr)_minmax(0,220px)]':
            props.filterColumns === 1,
        'xl:grid-cols-[minmax(0,1fr)_minmax(0,180px)_minmax(0,220px)]':
            props.filterColumns === 2,
    };
});
</script>

<template>
    <section class="ui-card ui-card-body" aria-label="Pencarian">
        <form
            class="grid gap-field"
            :class="gridClass"
            role="search"
            @submit.prevent="emit('search')"
        >
            <div class="search-field relative flex min-w-0 items-center gap-2">
                <AppInput
                    v-model="search"
                    appearance="admin"
                    type="search"
                    :placeholder="placeholder"
                    :aria-label="placeholder"
                    class="rounded-lg border px-4 py-2 outline-none focus:border-blue-500"
                    enterkeyhint="search"
                />
                <div class="search-actions">
                    <button
                        v-if="search || filtersActive"
                        type="button"
                        class="search-reset flex min-h-11 shrink-0 items-center justify-center px-2 text-sm font-medium text-blue-700 hover:underline"
                        aria-label="Reset pencarian dan filter"
                        @click="emit('reset')"
                    >
                        <X
                            class="search-reset-icon"
                            :size="18"
                            aria-hidden="true"
                        />
                        <span class="search-reset-text">Reset</span>
                    </button>
                    <button
                        type="submit"
                        class="search-submit"
                        aria-label="Cari"
                    >
                        <Search :size="18" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <slot name="filters" />
        </form>

        <div v-if="$slots.footer" class="mt-3">
            <slot name="footer" />
        </div>
    </section>
</template>

<style scoped>
.search-actions {
    display: contents;
}
.search-submit,
.search-reset-icon {
    display: none;
}

@media (max-width: 768px) {
    .search-field input {
        min-height: calc(var(--ui-control-height) + 2px);
        padding-right: 48px;
    }
    .search-field:has(.search-reset) input {
        padding-right: 92px;
    }
    .search-field input::-webkit-search-cancel-button,
    .search-reset-text {
        display: none;
    }
    .search-field .search-actions {
        position: absolute;
        inset: 0 1px 0 auto;
        display: flex;
        align-items: center;
    }
    .search-reset-icon {
        display: block;
    }
    .search-reset,
    .search-submit {
        width: 44px;
        height: 44px;
    }
    .search-submit {
        display: grid;
        place-items: center;
        height: calc(100% - 2px);
        border-radius: 0 var(--ui-radius) var(--ui-radius) 0;
        background: var(--ui-surface-soft);
        color: var(--ui-primary);
    }
}
</style>
