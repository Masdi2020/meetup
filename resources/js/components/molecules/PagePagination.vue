<script setup lang="ts">
import {
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
} from '@lucide/vue';
import { computed, nextTick, ref, useId, watch } from 'vue';

const props = defineProps<{
    currentPage: number;
    lastPage: number;
    label: string;
    total?: number;
    from?: number | null;
    to?: number | null;
    loading?: boolean;
}>();
const emit = defineEmits<{ navigate: [page: number] }>();
const dialog = ref<HTMLDialogElement>();
const input = ref<HTMLInputElement>();
const id = useId();
const draft = ref('');
const invalid = ref(false);
const compactLimit = 7;
const many = computed(() => props.lastPage > compactLimit);
const format = new Intl.NumberFormat('id-ID');
const pages = computed(() => {
    if (!many.value) {
        return Array.from({ length: props.lastPage }, (_, i) => i + 1);
    }

    const current = props.currentPage;
    const numbers = [
        ...new Set([1, current - 1, current, current + 1, props.lastPage]),
    ]
        .filter((n) => n >= 1 && n <= props.lastPage)
        .sort((a, b) => a - b);
    const items: (string | number)[] = [];
    let previous = 0;

    for (const n of numbers) {
        if (n - previous === 2) {
            items.push(n - 1);
        }

        if (n - previous > 2) {
            items.push('gap-' + n);
        }

        items.push(n);
        previous = n;
    }

    return items;
});
function navigate(n: number) {
    if (
        !props.loading &&
        n >= 1 &&
        n <= props.lastPage &&
        n !== props.currentPage
    ) {
        emit('navigate', n);
    }
}
let requestedCorrection: number | undefined;
watch(
    () => [props.currentPage, props.lastPage, props.loading],
    () => {
        if (props.currentPage <= props.lastPage) {
            requestedCorrection = undefined;
        } else if (
            !props.loading &&
            requestedCorrection !== props.lastPage &&
            props.lastPage >= 1
        ) {
            requestedCorrection = props.lastPage;
            navigate(props.lastPage);
        }
    },
    { immediate: true },
);
let openedOnPage: number;
watch(
    () => [props.currentPage, props.loading],
    () => {
        if (
            dialog.value?.open &&
            !props.loading &&
            props.currentPage !== openedOnPage
        ) {
            dialog.value.close();
        }
    },
    { flush: 'post' },
);
async function openJump() {
    openedOnPage = props.currentPage;
    draft.value = String(props.currentPage);
    invalid.value = false;
    dialog.value?.showModal();
    await nextTick();
    input.value?.focus();
    input.value?.select();
}
function submit() {
    const n = Number(draft.value);
    invalid.value =
        !/^\d+$/.test(draft.value) ||
        !Number.isSafeInteger(n) ||
        n < 1 ||
        n > props.lastPage;

    if (invalid.value) {
        input.value?.focus();

        return;
    }

    if (n === props.currentPage) {
        dialog.value?.close();
    } else {
        navigate(n);
    }
}
</script>
<template>
    <div v-if="total || lastPage > 1" class="pagination">
        <p v-if="total && from && to" class="range">
            <span class="hidden lg:inline">Menampilkan </span
            >{{ format.format(from) }}–{{ format.format(to) }} dari
            {{ format.format(total) }} data
        </p>
        <nav
            v-if="lastPage > 1"
            :aria-label="label"
            :aria-busy="loading"
            class="controls"
        >
            <button
                v-if="many"
                type="button"
                class="lg:hidden"
                aria-label="Halaman pertama"
                :disabled="loading || currentPage <= 1"
                @click="navigate(1)"
            >
                <ChevronsLeft />
            </button>
            <button
                type="button"
                aria-label="Halaman sebelumnya"
                :disabled="loading || currentPage <= 1"
                @click="navigate(currentPage - 1)"
            >
                <ChevronLeft />
            </button>
            <button
                type="button"
                class="indicator lg:hidden"
                aria-current="page"
                aria-haspopup="dialog"
                :aria-label="
                    'Lompat ke halaman, halaman ' +
                    currentPage +
                    ' dari ' +
                    lastPage
                "
                :disabled="loading"
                @click="openJump"
            >
                <span class="hidden sm:inline">Halaman </span
                >{{ currentPage }} / {{ lastPage }} <ChevronDown />
            </button>
            <template v-for="item in pages" :key="item">
                <button
                    v-if="typeof item === 'number'"
                    type="button"
                    class="hidden lg:inline-grid"
                    :aria-label="'Halaman ' + item"
                    :aria-current="item === currentPage ? 'page' : undefined"
                    :disabled="loading"
                    @click="navigate(item)"
                >
                    {{ item }}
                </button>
                <span v-else class="hidden lg:inline" aria-hidden="true"
                    >…</span
                >
            </template>
            <button
                type="button"
                aria-label="Halaman berikutnya"
                :disabled="loading || currentPage >= lastPage"
                @click="navigate(currentPage + 1)"
            >
                <ChevronRight />
            </button>
            <button
                v-if="many"
                type="button"
                class="lg:hidden"
                aria-label="Halaman terakhir"
                :disabled="loading || currentPage >= lastPage"
                @click="navigate(lastPage)"
            >
                <ChevronsRight />
            </button>
            <button
                v-if="many"
                type="button"
                class="hidden lg:inline-grid"
                aria-haspopup="dialog"
                :disabled="loading"
                @click="openJump"
            >
                Lompat
            </button>
        </nav>
        <dialog ref="dialog" class="jump" :aria-labelledby="id + '-title'">
            <form @submit.prevent="submit">
                <label :id="id + '-title'" :for="id">Lompat ke halaman</label>
                <p :id="id + '-range'">
                    Masukkan angka 1–{{ format.format(lastPage) }}.
                </p>
                <input
                    :id="id"
                    ref="input"
                    v-model="draft"
                    class="ui-control"
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    :aria-invalid="invalid"
                    :aria-describedby="id + '-range'"
                    @input="invalid = false"
                />
                <p v-if="invalid" role="alert">
                    Gunakan bilangan bulat dalam rentang tersebut.
                </p>
                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        class="ui-button"
                        @click="dialog?.close()"
                    >
                        Batal</button
                    ><button
                        type="submit"
                        class="ui-button confirm"
                        :disabled="loading"
                    >
                        {{ loading ? 'Membuka…' : 'Buka' }}
                    </button>
                </div>
            </form>
        </dialog>
    </div>
</template>
<style scoped>
.pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px 16px;
    flex-wrap: wrap;
    border-top: 1px solid var(--ui-border);
    padding-block: 12px;
    color: var(--ui-muted);
    font-size: 14px;
    font-variant-numeric: tabular-nums;
}
.controls {
    display: flex;
    align-items: center;
    gap: 2px;
    flex-wrap: wrap;
    margin-left: auto;
}
.controls button {
    min-width: 44px;
    min-height: 44px;
    border-radius: var(--ui-radius);
    padding: 4px;
    place-items: center;
    color: var(--ui-heading);
}
.controls svg {
    width: 18px;
    height: 18px;
    margin: auto;
}
.controls .indicator {
    align-items: center;
    gap: 4px;
}
.controls button:hover:not(:disabled) {
    background: var(--ui-surface-soft);
}
.controls button[aria-current='page'],
.controls button[aria-current='page']:hover,
.confirm {
    background: var(--ui-primary);
    color: white;
    font-weight: 700;
}
.controls button:disabled {
    opacity: 0.45;
}
.jump {
    margin: auto;
    width: min(320px, calc(100% - 32px));
    padding: 20px;
    border-radius: var(--ui-card-radius);
    background: var(--ui-surface);
    color: var(--ui-heading);
}
.jump::backdrop {
    background: rgb(15 23 42 / 40%);
}
.jump form {
    display: grid;
    gap: 12px;
}
.jump label {
    font-weight: 700;
}
.jump [role='alert'] {
    color: var(--ui-danger);
}
@media (width < 64rem) {
    .pagination {
        flex-direction: column;
    }
    .controls {
        justify-content: center;
        margin-inline: auto;
    }
    .controls .indicator {
        display: inline-flex;
    }
}
</style>
