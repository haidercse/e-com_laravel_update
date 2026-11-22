<script setup>
import { computed, ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { useRoute } from 'vue-router';
import ProductGrid from '../components/ProductGrid.vue';
import { catalogApi } from '../services/endpoints';
import { listOf, usePagedProducts } from '../services/products';

// One view for the fixed product collections: brand, today's deals, featured,
// best sellers and in-house products (frontend/inhouse_products.blade.php).
const route = useRoute();
const brandName = ref('');

const collections = {
  'brand-products': { title: () => brandName.value || 'Brand products', fetch: (page) => catalogApi.brandProducts(route.params.id, { page }) },
  'today-deals': { title: () => "Today's deals", fetch: () => catalogApi.todaysDeals() },
  'featured-products': { title: () => 'Featured products', fetch: (page) => catalogApi.featuredProducts({ page }) },
  'best-sellers': { title: () => 'Best sellers', fetch: () => catalogApi.bestSellers() },
  inhouse: { title: () => 'In-house products', fetch: (page) => catalogApi.adminProducts({ page }) },
};

const collection = computed(() => collections[route.name] || collections['best-sellers']);
const heading = computed(() => collection.value.title());
useHead({ title: computed(() => `${heading.value} — FlixShop`) });

const { products, loading, loadingMore, error, hasMore, load, loadMore } = usePagedProducts((page) => collection.value.fetch(page));

async function loadCollection() {
  brandName.value = '';
  load();
  if (route.name === 'brand-products') {
    try {
      const { data } = await catalogApi.brands();
      brandName.value = listOf(data).find((brand) => String(brand.id) === String(route.params.id))?.name || '';
    } catch {
      brandName.value = '';
    }
  }
}

watch(() => `${route.name}:${route.params.id || ''}`, loadCollection, { immediate: true });
</script>

<template>
  <section class="mx-auto max-w-7xl">
    <header class="mb-5">
      <p class="text-xs font-bold uppercase tracking-wide text-brand">FlixShop collection</p>
      <h1 class="mt-1 text-3xl font-extrabold text-ink">{{ heading }}</h1>
      <p class="mt-2 text-sm text-muted">Browse the latest products selected for you.</p>
    </header>
    <ProductGrid
      :products="products"
      :loading="loading"
      :loading-more="loadingMore"
      :has-more="hasMore"
      :error="error"
      empty="There are no products in this collection yet."
      @load-more="loadMore"
    />
  </section>
</template>
