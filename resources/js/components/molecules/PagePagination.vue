<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { useId } from 'vue';

defineProps<{ currentPage: number; lastPage: number; label: string }>();
const emit = defineEmits<{ navigate: [page: number] }>();
const inputId = useId();

function jumpToPage(event: SubmitEvent) {
    const form = event.currentTarget as HTMLFormElement;
    emit('navigate', Number(new FormData(form).get('page')));
}
</script>

<template>
    <nav
        v-if="lastPage > 1 || currentPage > 1"
        class="flex items-center justify-center gap-2 border-t px-2 py-3"
        :aria-label="label"
    >
        <button
            type="button"
            class="ui-button page-arrow"
            aria-label="Halaman sebelumnya"
            :disabled="currentPage <= 1"
            @click="emit('navigate', Math.min(currentPage - 1, lastPage))"
        >
            <ChevronLeft :size="18" aria-hidden="true" />
        </button>
        <form
            class="flex items-center gap-2 text-sm"
            @submit.prevent="jumpToPage"
        >
            <label :for="inputId" class="sr-only sm:not-sr-only">Halaman</label>
            <input
                :id="inputId"
                name="page"
                type="number"
                inputmode="numeric"
                class="h-11 w-16 rounded-lg border text-center tabular-nums"
                :key="currentPage"
                :value="currentPage"
                min="1"
                :max="lastPage"
                required
            />
            <span class="text-slate-500">/ {{ lastPage }}</span>
            <button type="submit" class="ui-button text-blue-700">Buka</button>
        </form>
        <button
            type="button"
            class="ui-button page-arrow"
            aria-label="Halaman berikutnya"
            :disabled="currentPage >= lastPage"
            @click="emit('navigate', currentPage + 1)"
        >
            <ChevronRight :size="18" aria-hidden="true" />
        </button>
    </nav>
</template>

<style scoped>
.page-arrow {
    width: 44px;
    padding: 0;
}

.page-arrow:disabled {
    opacity: 0.35;
}
</style>
