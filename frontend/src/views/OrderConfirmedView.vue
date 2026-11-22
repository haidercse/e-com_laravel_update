<script setup>
import { computed, onMounted } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink, useRoute } from 'vue-router';
import { useCart } from '../services/cart';

// frontend/order_confirmed.blade.php. Payment gateways return here with
// ?payment=success|failed|cancelled and a message.
const route = useRoute();
const cart = useCart();

const status = computed(() => String(route.query.payment || 'success'));
const ok = computed(() => status.value === 'success');
const heading = computed(() => ({
  success: 'Thank you for your order!',
  failed: 'Payment was not completed',
  cancelled: 'Payment cancelled',
}[status.value] || 'Order status'));
const message = computed(() => String(route.query.message || (ok.value
  ? 'Your order has been placed. We will let you know when it ships.'
  : 'Your order was not paid. You can try again from your order history.')));

useHead({ title: computed(() => `${heading.value} — FlixShop`) });

onMounted(() => cart.refresh().catch(() => {}));
</script>

<template>
  <section class="mx-auto max-w-xl rounded-2xl bg-white p-8 text-center shadow-card">
    <span
      class="mx-auto grid h-16 w-16 place-items-center rounded-full text-3xl"
      :class="ok ? 'bg-emerald-50 text-success' : 'bg-red-50 text-red-600'"
      aria-hidden="true"
    >{{ ok ? '✓' : '!' }}</span>
    <h1 class="mt-4 text-2xl font-extrabold text-ink">{{ heading }}</h1>
    <p class="mt-2 text-sm text-muted">{{ message }}</p>
    <div class="mt-6 flex flex-wrap justify-center gap-3">
      <RouterLink :to="{ name: 'account', query: { section: 'orders' } }" class="rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-hover">View my orders</RouterLink>
      <RouterLink to="/" class="rounded-full border border-gray-200 px-6 py-2.5 text-sm font-semibold text-ink hover:border-brand">Continue shopping</RouterLink>
    </div>
  </section>
</template>
