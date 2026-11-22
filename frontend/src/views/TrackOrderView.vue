<script setup>
import { computed, onMounted, ref } from 'vue';
import { useHead } from '@unhead/vue';
import { useRoute, useRouter } from 'vue-router';
import { catalogApi } from '../services/endpoints';
import { errorText } from '../services/products';

// frontend/track_order.blade.php
const route = useRoute();
const router = useRouter();
const code = ref(String(route.query.order_code || ''));
const order = ref(null);
const loading = ref(false);
const error = ref('');

const steps = ['pending', 'confirmed', 'picked_up', 'on_the_way', 'delivered'];
const stepIndex = computed(() => steps.indexOf(order.value?.delivery_status));

useHead({ title: 'Track your order — FlixShop' });

async function track() {
  const value = code.value.trim();
  if (!value) return;
  router.replace({ query: { order_code: value } });
  loading.value = true;
  error.value = '';
  order.value = null;
  try {
    const { data } = await catalogApi.trackOrder(value);
    order.value = data?.data || null;
  } catch (problem) {
    error.value = errorText(problem, 'No order found with this code.');
  } finally {
    loading.value = false;
  }
}

onMounted(() => { if (code.value) track(); });
</script>

<template>
  <section class="mx-auto max-w-3xl">
    <h1 class="text-2xl font-extrabold text-ink">Track your order</h1>
    <form class="mt-4 flex gap-2 rounded-xl bg-white p-4 shadow-card" @submit.prevent="track">
      <label class="sr-only" for="order-code">Order code</label>
      <input id="order-code" v-model="code" class="min-w-0 flex-1 rounded-lg border border-gray-200 px-3 py-2.5 text-sm" placeholder="Order code, e.g. 20261118-05180289" required />
      <button class="rounded-lg bg-brand px-5 text-sm font-semibold text-white hover:bg-brand-hover disabled:opacity-60" type="submit" :disabled="loading">{{ loading ? 'Searching…' : 'Track' }}</button>
    </form>
    <p v-if="error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ error }}</p>

    <article v-if="order" class="mt-5 rounded-xl bg-white p-5 shadow-card">
      <dl class="grid gap-3 text-sm sm:grid-cols-2">
        <div><dt class="text-muted">Order code</dt><dd class="font-semibold text-ink">{{ order.code }}</dd></div>
        <div><dt class="text-muted">Order date</dt><dd class="font-semibold text-ink">{{ order.date }}</dd></div>
        <div><dt class="text-muted">Total</dt><dd class="font-semibold text-ink">{{ order.total }}</dd></div>
        <div><dt class="text-muted">Payment</dt><dd class="font-semibold text-ink">{{ order.payment_type }} · <span class="capitalize">{{ order.payment_status }}</span></dd></div>
        <div v-if="order.tracking_code"><dt class="text-muted">Tracking code</dt><dd class="font-semibold text-ink">{{ order.tracking_code }}</dd></div>
      </dl>

      <p v-if="order.delivery_status === 'cancelled'" class="mt-5 rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">This order was cancelled.</p>
      <ol v-else class="mt-6 grid grid-cols-5 gap-1 text-center text-[11px] sm:text-xs" aria-label="Delivery progress">
        <li v-for="(step, index) in steps" :key="step" :aria-current="index === stepIndex ? 'step' : undefined">
          <span class="mx-auto block h-2 rounded-full" :class="index <= stepIndex ? 'bg-brand' : 'bg-gray-200'" />
          <span class="mt-2 block capitalize" :class="index <= stepIndex ? 'font-semibold text-ink' : 'text-muted'">{{ step.replace(/_/g, ' ') }}</span>
        </li>
      </ol>

      <h2 class="mt-6 font-bold text-ink">Items</h2>
      <ul class="mt-2 divide-y divide-gray-100 text-sm">
        <li v-for="(item, index) in order.items" :key="index" class="flex justify-between gap-3 py-2">
          <span class="text-ink">{{ item.product_name }}<span v-if="item.variation" class="text-muted"> · {{ item.variation }}</span> × {{ item.quantity }}</span>
          <span class="shrink-0 capitalize text-muted">{{ String(item.delivery_status || '').replace(/_/g, ' ') }}</span>
        </li>
      </ul>
    </article>
  </section>
</template>
