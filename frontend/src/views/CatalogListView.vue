<script setup>
import { computed, ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { useRoute, useRouter } from 'vue-router';
import ProductGrid from '../components/ProductGrid.vue';
import { catalogApi } from '../services/endpoints';
import { listOf, usePagedProducts } from '../services/products';

// One view for the fixed product collections: brand, today's deals, featured,
// best sellers and in-house products (frontend/inhouse_products.blade.php).
const route = useRoute();
const router = useRouter();
const brandName = ref('');
const loadedBrand = ref(null);

// /brand/<slug>, or an old /brands/<id> link (replaced by the slug URL).
const isBrand = computed(() => route.name === 'brand-products' || route.name === 'brand-by-id');
const brandKey = computed(() => String(route.params.slug || route.params.id || ''));

const brandCollection = { title: () => brandName.value || 'Brand products', fetch: (page) => catalogApi.brandProducts(brandKey.value, { page }) };
const collections = {
  'brand-products': brandCollection,
  'brand-by-id': brandCollection,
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
  loadedBrand.value = null;
  load();
  if (isBrand.value) {
    try {
      const { data } = await catalogApi.brands();
      const key = brandKey.value;
      const brand = listOf(data).find((item) => item.slug === key || String(item.id) === key);
      brandName.value = brand?.name || '';
      loadedBrand.value = brand || null;
      if (brand?.slug && route.name === 'brand-by-id') {
        router.replace({ name: 'brand-products', params: { slug: brand.slug }, query: route.query });
      }
    } catch {
      brandName.value = '';
    }
  }
}

watch(
  () => (isBrand.value ? `brand:${brandKey.value}` : `${route.name}`),
  (key) => {
    // Swapping /brands/1 for /brand/samsung shows the same brand: no reload.
    const brand = loadedBrand.value;
    if (brand && (key === `brand:${brand.slug}` || key === `brand:${brand.id}`)) return;
    loadCollection();
  },
  { immediate: true },
);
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
