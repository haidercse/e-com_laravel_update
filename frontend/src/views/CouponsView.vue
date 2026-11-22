<script setup>
import { onMounted, ref } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink } from 'vue-router';
import { catalogApi } from '../services/endpoints';
import { errorText, listOf } from '../services/products';

// frontend/coupons.blade.php
const coupons = ref([]);
const loading = ref(true);
const error = ref('');
const copied = ref('');

useHead({ title: 'Coupons — FlixShop' });

async function copy(code) {
  try {
    await navigator.clipboard.writeText(code);
    copied.value = code;
    window.setTimeout(() => { if (copied.value === code) copied.value = ''; }, 2000);
  } catch {
    copied.value = '';
  }
}

onMounted(async () => {
  try {
    const { data } = await catalogApi.coupons();
    coupons.value = listOf(data);
  } catch (problem) {
    error.value = errorText(problem);
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <section class="mx-auto max-w-6xl">
    <header class="mb-5">
      <p class="text-xs font-bold uppercase tracking-wide text-brand">Save more</p>
      <h1 class="mt-1 text-3xl font-extrabold text-ink">Coupons</h1>
      <p class="mt-2 text-sm text-muted">Apply a code at checkout to get the discount.</p>
    </header>
    <p v-if="error" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ error }}</p>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <template v-if="loading">
        <div v-for="item in 3" :key="item" class="h-40 animate-pulse rounded-xl bg-white" />
      </template>
      <article v-for="coupon in coupons" v-else :key="coupon.id" class="flex flex-col rounded-xl border-2 border-dashed border-brand/40 bg-white p-5 shadow-card">
        <p class="text-3xl font-extrabold text-brand">{{ coupon.discount_string }} <span class="text-base font-semibold text-ink">off</span></p>
        <p class="mt-1 text-sm text-muted">
          <template v-if="coupon.shop">At <RouterLink :to="{ name: 'shop', params: { id: coupon.shop.id } }" class="font-semibold text-brand">{{ coupon.shop.name }}</RouterLink></template>
          <template v-else>On {{ coupon.type === 'product_base' ? 'selected products' : 'your whole cart' }}</template>
        </p>
        <ul class="mt-2 space-y-0.5 text-xs text-muted">
          <li v-if="coupon.min_buy">Minimum purchase {{ coupon.min_buy }}</li>
          <li v-if="coupon.max_discount">Up to {{ coupon.max_discount }} discount</li>
          <li>Valid until {{ coupon.end_date }}</li>
        </ul>
        <div class="mt-auto flex items-center gap-2 pt-4">
          <code class="flex-1 rounded-lg bg-brand-tint px-3 py-2 text-center font-mono font-bold tracking-wider text-brand">{{ coupon.code }}</code>
          <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-hover" type="button" @click="copy(coupon.code)">{{ copied === coupon.code ? 'Copied' : 'Copy' }}</button>
        </div>
      </article>
    </div>
    <p v-if="!loading && !error && !coupons.length" class="rounded-xl bg-white p-8 text-center text-sm text-muted">There are no active coupons right now.</p>
  </section>
</template>
