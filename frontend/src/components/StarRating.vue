<script setup>
import { computed, ref } from 'vue';

// Clickable 1-5 star rating (v-model). Hovering previews a score, clicking sets
// it, and the chosen stars stay filled. Works as a radio group for keyboard
// (arrow keys) and screen readers.
const props = defineProps({
  modelValue: { type: Number, default: 0 },
  label: { type: String, default: 'Rating' },
});
const emit = defineEmits(['update:modelValue']);

const hover = ref(0);
const shown = computed(() => hover.value || props.modelValue);
const words = ['', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'];

function choose(score) {
  emit('update:modelValue', score);
}

function onKey(event) {
  const step = { ArrowRight: 1, ArrowUp: 1, ArrowLeft: -1, ArrowDown: -1 }[event.key];
  if (!step) return;
  event.preventDefault();
  const next = Math.min(5, Math.max(1, (props.modelValue || 0) + step));
  choose(next);
  event.currentTarget.querySelectorAll('[role=radio]')[next - 1]?.focus();
}
</script>

<template>
  <div class="flex items-center gap-2">
    <div class="flex items-center" role="radiogroup" :aria-label="label" @keydown="onKey" @mouseleave="hover = 0">
      <button
        v-for="score in 5"
        :key="score"
        type="button"
        role="radio"
        class="rounded-md p-0.5 transition-transform hover:scale-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/40"
        :aria-checked="modelValue === score"
        :aria-label="`${score} star${score > 1 ? 's' : ''} – ${words[score]}`"
        :tabindex="(modelValue || 1) === score ? 0 : -1"
        @mouseenter="hover = score"
        @click="choose(score)"
      >
        <svg viewBox="0 0 24 24" class="h-7 w-7 transition-colors" :class="score <= shown ? 'fill-amber-400 text-amber-400' : 'fill-transparent text-gray-300'" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
          <path stroke-linejoin="round" d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z" />
        </svg>
      </button>
    </div>
    <span class="min-w-[5.5rem] text-sm font-medium" :class="shown ? 'text-ink' : 'text-muted'" aria-live="polite">{{ shown ? words[shown] : 'Tap to rate' }}</span>
  </div>
</template>
