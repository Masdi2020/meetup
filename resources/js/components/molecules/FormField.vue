<script setup lang="ts">
withDefaults(
    defineProps<{
        label: string;
        error?: string;
        hint?: string;
        required?: boolean;
        appearance?: 'default' | 'admin';
        forId?: string;
    }>(),
    { appearance: 'default' },
);
</script>

<template>
    <div class="form-field" :class="`form-field--${appearance}`">
        <label class="form-field__label" :for="forId">
            {{ label }}<span v-if="required" aria-hidden="true"> *</span>
        </label>
        <slot />
        <p
            v-if="error"
            :id="forId ? forId + '-error' : undefined"
            role="alert"
            class="form-field__error"
        >
            {{ error }}
        </p>
        <p
            v-else-if="hint"
            :id="forId ? forId + '-hint' : undefined"
            class="form-field__hint"
        >
            {{ hint }}
        </p>
    </div>
</template>

<style scoped>
.form-field {
    min-width: 0;
    text-align: left;
}
.form-field--default {
    margin-bottom: var(--ui-field-gap);
}
.form-field__label {
    display: block;
    margin-bottom: var(--ui-label-gap);
    color: #2c3e50;
    font-size: 14px;
    font-weight: 600;
}
.form-field--admin .form-field__label {
    color: #374151;
}
.form-field__label span,
.form-field__error {
    color: var(--ui-danger);
}
.form-field__error,
.form-field__hint {
    margin: var(--ui-copy-gap) 0 0;
    font-size: 13px;
}
.form-field__hint {
    color: var(--ui-muted);
}
</style>
