<script setup>
import { resolveAssetUrl } from '../services/api';
import { ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink } from 'vue-router';
import { useCart } from '../services/cart';
import { useCompare } from '../services/compare';
import { catalogApi } from '../services/endpoints';
import { productRoute } from '../services/products';

// frontend/view_compare.blade.php
const compare = useCompare();
const cart = useCart();
const products = ref([]);
const loading = ref(false);

useHead({ title: 'Compare products — FlixShop' });

async function load() {
  loading.value = true;
  const results = await Promise.allSettled(compare.ids.value.map((productId) => catalogApi.product(productId)));
  products.value = results
    .map((result) => (result.status === 'fulfilled' ? result.value.data?.data?.[0] : null))
    .filter(Boolean);
  loading.value = false;
}

watch(() => compare.ids.value.join(','), load, { immediate: true });

const rows = [
  { label: 'Price', value: (product) => product.main_price },
  { label: 'Brand', value: (product) => product.brand?.name || '—' },
  { label: 'Sold by', value: (product) => product.shop_name || '—' },
  { label: 'Rating', value: (product) => `${Number(product.rating || 0).toFixed(1)} / 5 (${product.rating_count || 0})` },
  { label: 'Availability', value: (product) => (Number(product.current_stock) > 0 ? 'In stock' : 'Out of stock') },
  { label: 'Unit', value: (product) => product.unit || '—' },
];
</script>

<template>
  <section class="mx-auto max-w-6xl">
    <header class="mb-5 flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-2xl font-extrabold text-ink">Compare products</h1>
        <p class="mt-1 text-sm text-muted">Compare up to {{ compare.max }} products side by side.</p>
      </div>
      <button v-if="compare.count.value" class="rounded-full border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-ink hover:border-brand" type="button" @click="compare.reset()">Clear list</button>
    </header>
    <div v-if="loading" class="h-64 animate-pulse rounded-xl bg-white" />
    <div v-else-if="!products.length" class="rounded-xl bg-white p-10 text-center shadow-card">
      <p class="font-semibold text-ink">Your compare list is empty.</p>
      <p class="mt-1 text-sm text-muted">Use “Compare” on a product page to add it here.</p>
      <RouterLink to="/" class="mt-4 inline-flex rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white">Browse products</RouterLink>
    </div>
    <div v-else class="overflow-x-auto rounded-xl bg-white shadow-card">
      <table class="w-full min-w-[560px] text-left text-sm">
        <thead>
          <tr class="border-b border-gray-100">
            <th class="w-36 p-4 font-semibold text-muted" scope="col"><span class="sr-only">Detail</span></th>
            <th v-for="product in products" :key="product.id" class="p-4 align-top" scope="col">
              <RouterLink :to="productRoute(product)">
                <img :src="resolveAssetUrl(product.thumbnail_image || product.photos?.[0]?.path)" :alt="product.name" class="mx-auto h-32 w-32 rounded-lg bg-gray-50 object-contain" />
                <span class="mt-3 line-clamp-2 block font-semibold text-ink hover:text-brand">{{ product.name }}</span>
              </RouterLink>
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="row in rows" :key="row.label">
            <th class="p-4 font-semibold text-muted" scope="row">{{ row.label }}</th>
            <td v-for="product in products" :key="product.id" class="p-4 text-ink">{{ row.value(product) }}</td>
          </tr>
          <tr>
            <th class="p-4" scope="row"><span class="sr-only">Actions</span></th>
            <td v-for="product in products" :key="product.id" class="p-4">
              <div class="flex flex-col gap-2">
                <button v-if="!product.choice_options?.length && !product.colors?.length" class="rounded-full bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-hover" type="button" @click="cart.add(product)">Add to cart</button>
                <RouterLink v-else :to="productRoute(product)" class="rounded-full bg-brand px-4 py-2 text-center text-sm font-semibold text-white hover:bg-brand-hover">Choose options</RouterLink>
                <button class="text-sm text-muted underline hover:text-brand" type="button" @click="compare.remove(product.id)">Remove</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <p v-if="cart.error.value" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ cart.error.value }}</p>
  </section>
</template>
