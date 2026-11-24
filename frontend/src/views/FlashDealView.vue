<script setup>
import { resolveAssetUrl } from '../services/api';
import { computed, ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink, useRoute } from 'vue-router';
import Countdown from '../components/Countdown.vue';
import ProductGrid from '../components/ProductGrid.vue';
import { catalogApi } from '../services/endpoints';
import { errorText, listOf } from '../services/products';

// frontend/flash_deal_details.blade.php. The URL keeps the Blade slug (/flash-deal/{slug}).
const route = useRoute();
const deal = ref(null);
const products = ref([]);
const loading = ref(true);
const error = ref('');

useHead({ title: computed(() => `${deal.value?.title || 'Flash deal'} — FlixShop`) });

async function load() {
  loading.value = true;
  error.value = '';
  deal.value = null;
  products.value = [];
  try {
    const { data } = await catalogApi.flashDeals();
    const key = String(route.params.slug);
    deal.value = listOf(data).find((item) => item.slug === key || String(item.id) === key) || null;
    if (!deal.value) {
      error.value = 'This flash deal has ended or does not exist.';
      return;
    }
    const response = await catalogApi.flashDealProducts(deal.value.id);
    products.value = listOf(response.data);
  } catch (problem) {
    error.value = errorText(problem);
  } finally {
    loading.value = false;
  }
}

watch(() => route.params.slug, load, { immediate: true });
</script>

<template>
  <section class="mx-auto max-w-7xl">
    <RouterLink to="/flash-deals" class="text-sm font-semibold text-brand">← All flash deals</RouterLink>
    <div
      v-if="deal"
      class="relative mt-3 overflow-hidden rounded-2xl shadow-card"
      :style="{ backgroundColor: deal.background_color || '#fff3ed', color: deal.text_color === 'white' ? '#fff' : '#111827' }"
    >
      <img v-if="deal.banner" :src="resolveAssetUrl(deal.banner)" :alt="deal.title" class="h-48 w-full object-cover sm:h-64" />
      <div class="flex flex-wrap items-center justify-between gap-3 p-5">
        <h1 class="text-2xl font-extrabold">{{ deal.title }}</h1>
        <div class="flex items-center gap-3"><span class="text-sm font-semibold">Ends in</span><Countdown :until="deal.date" /></div>
      </div>
    </div>
    <ProductGrid
      class="mt-6"
      :products="products"
      :loading="loading"
      :error="error"
      empty="No products are part of this deal yet."
    />
  </section>
</template>
