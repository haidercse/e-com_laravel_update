<script setup>
import { computed, ref, watch } from 'vue';
import { useWishlist } from '../services/wishlist';

// Heart toggle for one product. `variant="overlay"` is the round button on
// product images; `variant="pill"` is the labelled button on the product page.
const props = defineProps({
  product: { type: Object, required: true },
  variant: { type: String, default: 'overlay' },
});

const wishlist = useWishlist();
const saved = computed(() => wishlist.has(props.product.id));
const pending = computed(() => wishlist.isPending(props.product.id));
const name = computed(() => props.product.name || 'this product');

// Replays the "pop" each time the item becomes saved.
const popKey = ref(0);
watch(saved, (now, before) => { if (now && !before) popKey.value += 1; });
</script>

<template>
  <button
    v-if="variant === 'overlay'"
    class="grid h-10 w-10 place-items-center rounded-full bg-white/90 shadow-md backdrop-blur transition-transform hover:scale-105 active:scale-90 disabled:opacity-70"
    type="button"
    :aria-pressed="saved"
    :aria-label="saved ? `Remove ${name} from wishlist` : `Save ${name} to wishlist`"
    :disabled="pending"
    @click.prevent.stop="wishlist.toggle(product)"
  >
    <svg :key="popKey" viewBox="0 0 24 24" class="h-5 w-5" :class="[saved ? 'fill-red-500 text-red-500' : 'fill-transparent text-ink', popKey && saved ? 'heart-pop' : '']" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
      <path stroke-linejoin="round" d="M12 20s-7-4.4-9.2-8.6C1.3 8.3 3 5 6.3 5c2 0 3.2 1.1 3.7 2 .5-.9 1.7-2 3.7-2 3.3 0 5 3.3 3.5 6.4C19 15.6 12 20 12 20z" />
    </svg>
  </button>

  <button
    v-else
    class="inline-flex items-center gap-2 rounded-full border px-6 py-3 font-semibold transition hover:bg-red-50 active:scale-95 disabled:opacity-70"
    :class="saved ? 'border-red-200 bg-red-50 text-red-600' : 'border-brand text-brand'"
    type="button"
    :aria-pressed="saved"
    :disabled="pending"
    @click="wishlist.toggle(product)"
  >
    <svg :key="popKey" viewBox="0 0 24 24" class="h-5 w-5" :class="[saved ? 'fill-red-500 text-red-500' : 'fill-transparent', popKey && saved ? 'heart-pop' : '']" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
      <path stroke-linejoin="round" d="M12 20s-7-4.4-9.2-8.6C1.3 8.3 3 5 6.3 5c2 0 3.2 1.1 3.7 2 .5-.9 1.7-2 3.7-2 3.3 0 5 3.3 3.5 6.4C19 15.6 12 20 12 20z" />
    </svg>
    {{ saved ? 'Saved' : 'Save to wishlist' }}
  </button>
</template>

<style scoped>
.heart-pop {
  animation: heart-pop 420ms cubic-bezier(0.2, 0.9, 0.3, 1.4);
}

@keyframes heart-pop {
  0% { transform: scale(0.6); }
  50% { transform: scale(1.3); }
  100% { transform: scale(1); }
}

@media (prefers-reduced-motion: reduce) {
  .heart-pop { animation: none; }
}
</style>
