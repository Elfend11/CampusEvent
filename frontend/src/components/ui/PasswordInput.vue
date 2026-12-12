<script setup>
import { computed, ref } from 'vue'

defineOptions({ inheritAttrs: false })

const props = defineProps({
  controlLabel: {
    type: String,
    default: 'password',
  },
})

const model = defineModel({ type: String, required: true })
const visible = ref(false)
const toggleLabel = computed(
  () => `${visible.value ? 'Sembunyikan' : 'Tampilkan'} ${props.controlLabel}`,
)
</script>

<template>
  <span class="password-control">
    <input
      v-bind="$attrs"
      v-model="model"
      class="password-control__input"
      :type="visible ? 'text' : 'password'"
    />
    <button
      type="button"
      class="password-control__toggle"
      :aria-label="toggleLabel"
      :aria-pressed="visible"
      @click="visible = !visible"
    >
      <svg
        v-if="visible"
        viewBox="0 0 24 24"
        width="20"
        height="20"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
      >
        <path d="M3 3l18 18" />
        <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8" />
        <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c5.2 0 8.6 5.1 9.5 7-.3.7-1 1.8-2 2.9" />
        <path d="M6.2 6.2C4.1 7.6 2.8 9.7 2.5 12c.5 1 3.9 7 9.5 7 1.1 0 2.1-.2 3-.6" />
      </svg>
      <svg
        v-else
        viewBox="0 0 24 24"
        width="20"
        height="20"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
      >
        <path d="M2.5 12s3.4-7 9.5-7 9.5 7 9.5 7-3.4 7-9.5 7-9.5-7-9.5-7z" />
        <circle cx="12" cy="12" r="2.5" />
      </svg>
    </button>
  </span>
</template>

<style scoped>
.password-control {
  position: relative;
  display: block;
  width: 100%;
}

.password-control__input {
  width: 100%;
  min-height: 44px;
  padding: 0.65rem 3.25rem 0.65rem 0.75rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: var(--text-sm);
}

.password-control__toggle {
  position: absolute;
  top: 50%;
  right: 0.15rem;
  display: grid;
  width: 44px;
  height: 44px;
  transform: translateY(-50%);
  place-items: center;
  border: 0;
  border-radius: var(--radius-sm);
  background: transparent;
  color: var(--muted);
  cursor: pointer;
}

.password-control__toggle:hover {
  color: var(--brand-700);
}

.password-control__toggle:focus-visible {
  outline: 2px solid var(--brand);
  outline-offset: -3px;
}
</style>
