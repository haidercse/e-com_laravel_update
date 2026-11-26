<script setup>
import { dismissToast, useToasts } from '../services/toast';

const toasts = useToasts();

function run(toast) {
  toast.action?.run();
  dismissToast(toast.id);
}
</script>

<template>
  <!-- Above the mobile bottom navigation, centred; bottom-right on desktop. -->
  <div class="pointer-events-none fixed inset-x-0 bottom-20 z-[60] flex flex-col items-center gap-2 px-3 md:bottom-6 md:items-end md:px-6" aria-live="polite">
    <TransitionGroup name="toast">
      <div
        v-for="toast in toasts.items"
        :key="toast.id"
        class="pointer-events-auto flex w-full max-w-sm items-center gap-3 rounded-2xl px-4 py-3 text-sm text-white shadow-2xl backdrop-blur"
        :class="toast.tone === 'error' ? 'bg-red-600/95' : 'bg-gray-900/95'"
        role="status"
      >
        <span v-if="toast.tone === 'saved'" class="text-lg leading-none text-brand" aria-hidden="true">♥</span>
        <span class="min-w-0 flex-1">{{ toast.message }}</span>
        <button v-if="toast.action" class="shrink-0 rounded-full px-2 py-1 text-xs font-bold uppercase tracking-wide text-brand hover:bg-white/10" type="button" @click="run(toast)">{{ toast.action.label }}</button>
        <button class="shrink-0 rounded-full p-1 text-white/60 hover:text-white" type="button" aria-label="Dismiss" @click="dismissToast(toast.id)">✕</button>
      </div>
    </TransitionGroup>
  </div>
</template>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition: opacity 180ms ease, transform 220ms cubic-bezier(0.2, 0.9, 0.3, 1.2);
}

.toast-enter-from,
.toast-leave-to {
  opacity: 0;
  transform: translateY(12px) scale(0.98);
}

@media (prefers-reduced-motion: reduce) {
  .toast-enter-active,
  .toast-leave-active {
    transition: opacity 120ms linear;
  }

  .toast-enter-from,
  .toast-leave-to {
    transform: none;
  }
}
</style>
