<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { useRoute, useRouter } from 'vue-router';
import ProductGrid from '../components/ProductGrid.vue';
import { catalogApi } from '../services/endpoints';
import { listOf, usePagedProducts } from '../services/products';
import { useI18n } from '../services/i18n';

// Product listing with filters, the Vue version of frontend/product_listing.blade.php.
// All filter state lives in the URL query so results can be shared and refreshed.
const route = useRoute();
const router = useRouter();
const { t } = useI18n();

const sortOptions = [
  { value: '', label: 'Newest' },
  { value: 'popularity', label: 'Most popular' },
  { value: 'top_rated', label: 'Top rated' },
  { value: 'price_low_to_high', label: 'Price: low to high' },
  { value: 'price_high_to_low', label: 'Price: high to low' },
];

const categories = ref([]);
const brands = ref([]);
const filtersOpen = ref(false);
const minPrice = ref('');
const maxPrice = ref('');

const query = computed(() => String(route.query.q || '').trim());
const selectedCategory = computed(() => String(route.query.category || ''));
const selectedBrands = computed(() => String(route.query.brands || '').split(',').filter(Boolean));
const sort = computed(() => String(route.query.sort || ''));
const activeFilterCount = computed(() =>
  [selectedCategory.value, route.query.min, route.query.max].filter(Boolean).length + selectedBrands.value.length,
);

const { products, loading, loadingMore, error, total, hasMore, load, loadMore } = usePagedProducts((page) =>
  catalogApi.searchProducts({
    page,
    name: query.value,
    categories: selectedCategory.value,
    brands: selectedBrands.value.join(','),
    min: route.query.min || '',
    max: route.query.max || '',
    sort_key: sort.value,
  }),
);

const heading = computed(() => {
  if (query.value) return `“${query.value}”`;
  const category = categories.value.find((item) => String(item.id) === selectedCategory.value);
  return category?.name || 'All products';
});

useHead({ title: computed(() => `${t('search.title')}${query.value ? `: ${query.value}` : ''} — FlixShop`) });

function setQuery(changes) {
  const next = { ...route.query, ...changes };
  Object.keys(next).forEach((key) => {
    if (next[key] === '' || next[key] == null) delete next[key];
  });
  router.replace({ name: 'search', query: next });
}

function toggleBrand(brandId) {
  const value = String(brandId);
  const current = selectedBrands.value;
  const next = current.includes(value) ? current.filter((item) => item !== value) : [...current, value];
  setQuery({ brands: next.join(',') });
}

function applyPrice() {
  setQuery({ min: minPrice.value, max: maxPrice.value });
}

function clearFilters() {
  minPrice.value = '';
  maxPrice.value = '';
  router.replace({ name: 'search', query: query.value ? { q: query.value } : {} });
}

onMounted(async () => {
  const [categoryResult, brandResult] = await Promise.allSettled([catalogApi.filterCategories(), catalogApi.filterBrands()]);
  if (categoryResult.status === 'fulfilled') categories.value = listOf(categoryResult.value.data);
  if (brandResult.status === 'fulfilled') brands.value = listOf(brandResult.value.data);
});

watch(
  () => route.query,
  () => {
    minPrice.value = String(route.query.min || '');
    maxPrice.value = String(route.query.max || '');
    load();
  },
  { immediate: true, deep: true },
);
</script>

<template>
  <section class="mx-auto max-w-7xl">
    <header class="mb-5 flex flex-wrap items-end justify-between gap-3">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-brand">{{ t('search.title') }}</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ heading }}</h1>
        <p v-if="!loading" class="mt-1 text-sm text-muted">{{ total }} products</p>
      </div>
      <div class="flex items-center gap-2">
        <button class="rounded-full border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-ink lg:hidden" type="button" :aria-expanded="filtersOpen" @click="filtersOpen = !filtersOpen">
          Filters<span v-if="activeFilterCount" class="ml-1 text-brand">({{ activeFilterCount }})</span>
        </button>
        <label class="flex items-center gap-2 text-sm text-muted">
          <span class="hidden sm:inline">Sort by</span>
          <select class="rounded-full border border-gray-200 bg-white px-3 py-2 text-sm text-ink" :value="sort" @change="setQuery({ sort: $event.target.value })">
            <option v-for="option in sortOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </label>
      </div>
    </header>

    <div class="grid gap-5 lg:grid-cols-[240px_minmax(0,1fr)]">
      <aside class="space-y-4 lg:block" :class="filtersOpen ? 'block' : 'hidden'" aria-label="Product filters">
        <div class="rounded-xl bg-white p-4 shadow-card">
          <div class="flex items-center justify-between">
            <h2 class="font-bold text-ink">Categories</h2>
            <button v-if="activeFilterCount" class="text-xs font-semibold text-brand" type="button" @click="clearFilters">Clear all</button>
          </div>
          <div class="mt-3 max-h-64 space-y-1 overflow-y-auto">
            <button class="block w-full rounded-lg px-3 py-2 text-left text-sm" :class="!selectedCategory ? 'bg-brand-tint font-semibold text-brand' : 'text-muted hover:bg-gray-50'" type="button" @click="setQuery({ category: '' })">All categories</button>
            <button v-for="category in categories" :key="category.id" class="block w-full truncate rounded-lg px-3 py-2 text-left text-sm" :class="selectedCategory === String(category.id) ? 'bg-brand-tint font-semibold text-brand' : 'text-muted hover:bg-gray-50'" type="button" @click="setQuery({ category: String(category.id) })">{{ category.name }}</button>
          </div>
        </div>

        <form class="rounded-xl bg-white p-4 shadow-card" @submit.prevent="applyPrice">
          <h2 class="font-bold text-ink">Price range</h2>
          <div class="mt-3 flex items-center gap-2">
            <input v-model="minPrice" class="w-full min-w-0 rounded-lg border border-gray-200 px-3 py-2 text-sm" type="number" min="0" inputmode="numeric" placeholder="Min" aria-label="Minimum price" />
            <span class="text-muted" aria-hidden="true">–</span>
            <input v-model="maxPrice" class="w-full min-w-0 rounded-lg border border-gray-200 px-3 py-2 text-sm" type="number" min="0" inputmode="numeric" placeholder="Max" aria-label="Maximum price" />
          </div>
          <button class="mt-3 w-full rounded-lg bg-brand py-2 text-sm font-semibold text-white hover:bg-brand-hover" type="submit">Apply</button>
        </form>

        <div v-if="brands.length" class="rounded-xl bg-white p-4 shadow-card">
          <h2 class="font-bold text-ink">Brands</h2>
          <div class="mt-3 max-h-64 space-y-2 overflow-y-auto">
            <label v-for="brand in brands" :key="brand.id" class="flex cursor-pointer items-center gap-2 text-sm text-muted">
              <input class="h-4 w-4 accent-brand" type="checkbox" :checked="selectedBrands.includes(String(brand.id))" @change="toggleBrand(brand.id)" />
              {{ brand.name }}
            </label>
          </div>
        </div>
      </aside>

      <ProductGrid
        :products="products"
        :loading="loading"
        :loading-more="loadingMore"
        :has-more="hasMore"
        :error="error ? `${t('search.error')}: ${error}` : ''"
        :empty="t('search.empty')"
        columns="grid-cols-2 md:grid-cols-3 xl:grid-cols-4"
        @load-more="loadMore"
      />
    </div>
  </section>
</template>
