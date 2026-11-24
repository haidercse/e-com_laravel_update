<script setup>
import { resolveAssetUrl } from '../services/api';
import { onMounted, ref } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink } from 'vue-router';
import Countdown from '../components/Countdown.vue';
import { catalogApi } from '../services/endpoints';
import { errorText, listOf } from '../services/products';

// frontend/flash_deal/all_flash_deal_list.blade.php
const deals = ref([]);
const loading = ref(true);
const error = ref('');

useHead({ title: 'Flash deals — FlixShop' });

onMounted(async () => {
  try {
    const { data } = await catalogApi.flashDeals();
    deals.value = listOf(data);
  } catch (problem) {
    error.value = errorText(problem);
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <section class="mx-auto max-w-7xl">
    <header class="mb-5">
      <p class="text-xs font-bold uppercase tracking-wide text-brand">Limited time</p>
      <h1 class="mt-1 text-3xl font-extrabold text-ink">Flash deals</h1>
    </header>
    <p v-if="error" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ error }}</p>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <template v-if="loading">
        <div v-for="item in 3" :key="item" class="h-56 animate-pulse rounded-xl bg-white" />
      </template>
      <RouterLink
        v-for="deal in deals"
        v-else
        :key="deal.id"
        :to="{ name: 'flash-deal', params: { slug: deal.slug || deal.id } }"
        class="group overflow-hidden rounded-xl bg-white shadow-card transition hover:-translate-y-0.5 hover:shadow-lg"
      >
        <div class="relative aspect-[16/9] bg-brand-tint">
          <img v-if="deal.banner" :src="resolveAssetUrl(deal.banner)" :alt="deal.title" class="h-full w-full object-cover" loading="lazy" />
          <div class="absolute bottom-3 left-3"><Countdown :until="deal.date" /></div>
        </div>
        <div class="flex items-center justify-between gap-3 p-4">
          <h2 class="line-clamp-1 font-bold text-ink group-hover:text-brand">{{ deal.title }}</h2>
          <span class="shrink-0 text-sm font-semibold text-brand">Shop now →</span>
        </div>
      </RouterLink>
    </div>
    <p v-if="!loading && !error && !deals.length" class="rounded-xl bg-white p-8 text-center text-sm text-muted">There are no active flash deals right now. Check back soon.</p>
  </section>
</template>
