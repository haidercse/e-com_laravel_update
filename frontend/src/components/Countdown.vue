<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';

// Live countdown to a unix timestamp (seconds or milliseconds).
const props = defineProps({ until: { type: [Number, String], required: true } });

const now = ref(Date.now());
let timer;

const parts = computed(() => {
  const value = Number(props.until);
  const end = value < 1e12 ? value * 1000 : value;
  const remaining = Math.max(0, Math.floor((end - now.value) / 1000));
  return [
    { label: 'Days', value: Math.floor(remaining / 86400) },
    { label: 'Hrs', value: Math.floor((remaining % 86400) / 3600) },
    { label: 'Min', value: Math.floor((remaining % 3600) / 60) },
    { label: 'Sec', value: remaining % 60 },
  ];
});

onMounted(() => { timer = window.setInterval(() => { now.value = Date.now(); }, 1000); });
onUnmounted(() => window.clearInterval(timer));
</script>

<template>
  <div class="flex gap-1.5" role="timer" aria-live="off">
    <span v-for="part in parts" :key="part.label" class="flex min-w-[46px] flex-col items-center rounded-lg bg-white/90 px-2 py-1 text-ink shadow-sm">
      <span class="font-mono text-base font-bold leading-5">{{ String(part.value).padStart(2, '0') }}</span>
      <span class="text-[10px] uppercase text-muted">{{ part.label }}</span>
    </span>
  </div>
</template>
