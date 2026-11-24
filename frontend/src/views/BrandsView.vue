<script setup>
import { resolveAssetUrl } from '../services/api';
import { computed, onMounted, ref } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink } from 'vue-router';
import { catalogApi } from '../services/endpoints';
import { brandRoute, errorText, listOf } from '../services/products';

// frontend/all_brand.blade.php
const brands = ref([]);
const loading = ref(true);
const error = ref('');
const filter = ref('');

const visibleBrands = computed(() => {
  const term = filter.value.trim().toLowerCase();
  return term ? brands.value.filter((brand) => brand.name?.toLowerCase().includes(term)) : brands.value;
});

useHead({ title: 'All brands — FlixShop' });

onMounted(async () => {
  try {
    const { data } = await catalogApi.brands();
    brands.value = listOf(data);
  } catch (problem) {
    error.value = errorText(problem);
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <section class="mx-auto max-w-7xl">
    <header class="mb-5 flex flex-wrap items-end justify-between gap-3">
      <div>
        <p class="text-xs font-bold uppercase tracking-wide text-brand">Shop by label</p>
        <h1 class="mt-1 text-3xl font-extrabold text-ink">All brands</h1>
      </div>
      <input v-model="filter" class="w-full rounded-full border border-gray-200 bg-white px-4 py-2 text-sm sm:w-64" type="search" placeholder="Find a brand" aria-label="Find a brand" />
    </header>
    <p v-if="error" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ error }}</p>
    <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8">
      <template v-if="loading">
        <div v-for="item in 16" :key="item" class="aspect-square animate-pulse rounded-xl bg-white" />
      </template>
      <RouterLink
        v-for="brand in visibleBrands"
        v-else
        :key="brand.id"
        :to="brandRoute(brand)"
        class="flex flex-col items-center gap-2 rounded-xl bg-white p-3 text-center shadow-card transition hover:-translate-y-0.5 hover:shadow-lg"
      >
        <img v-if="brand.logo" :src="resolveAssetUrl(brand.logo)" :alt="brand.name" class="aspect-square w-full rounded-lg bg-gray-50 object-contain p-2" loading="lazy" />
        <span v-else class="grid aspect-square w-full place-items-center rounded-lg bg-brand-tint text-2xl font-bold text-brand">{{ brand.name?.slice(0, 1) }}</span>
        <span class="line-clamp-1 text-xs font-semibold text-ink">{{ brand.name }}</span>
      </RouterLink>
    </div>
    <p v-if="!loading && !error && !visibleBrands.length" class="rounded-xl bg-white p-8 text-center text-sm text-muted">No brands found.</p>
  </section>
</template>
