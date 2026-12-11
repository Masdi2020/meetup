<script setup lang="ts">
defineProps<{ active: boolean; roomName: string; disabled: boolean }>();
</script>

<template>
    <button
        type="button"
        role="switch"
        :aria-checked="active"
        :aria-label="`Status aktif ${roomName}`"
        :disabled="disabled"
        class="inline-flex min-h-11 items-center gap-2 rounded-md text-sm font-medium whitespace-nowrap focus-visible:outline-2 disabled:opacity-60"
    >
        <span
            aria-hidden="true"
            class="inline-flex h-6 w-10 items-center rounded-full p-1"
            :class="active ? 'bg-emerald-700' : 'bg-slate-500'"
        >
            <span
                class="size-4 rounded-full bg-white motion-safe:transition-transform"
                :class="{ 'translate-x-4': active }"
            ></span>
        </span>
        {{ active ? 'Aktif' : 'Nonaktif' }}
    </button>
</template>
