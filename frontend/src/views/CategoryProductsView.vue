<script setup>
import { computed, ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink, useRoute } from 'vue-router';
import ProductGrid from '../components/ProductGrid.vue';
import { catalogApi } from '../services/endpoints';
import { listOf, usePagedProducts } from '../services/products';
import { useI18n } from '../services/i18n';

const route = useRoute();
const { t } = useI18n();
const category = ref(null);
const subCategories = ref([]);
const categoryId = computed(() => route.params.id);
const title = computed(() => category.value?.name || t('category.eyebrow'));

useHead({
  title: computed(() => `${title.value} — FlixShop`),
  meta: [{ name: 'description', content: computed(() => `${t('category.eyebrow')}: ${title.value}.`) }],
});

const { products, loading, loadingMore, error, total, hasMore, load, loadMore } = usePagedProducts((page) =>
  catalogApi.categoryProducts(categoryId.value, { page }),
);

async function loadCategory() {
  category.value = null;
  subCategories.value = [];
  load();
  const [categoryResult, childResult] = await Promise.allSettled([catalogApi.categories(), catalogApi.subCategories(categoryId.value)]);
  if (categoryResult.status === 'fulfilled') {
    category.value = listOf(categoryResult.value.data).find((item) => String(item.id) === String(categoryId.value)) || null;
  }
  if (childResult.status === 'fulfilled') subCategories.value = listOf(childResult.value.data);
}

watch(categoryId, loadCategory, { immediate: true });
</script>

<template>
  <section>
    <nav class="mb-3 text-xs text-muted" aria-label="Breadcrumb">
      <RouterLink to="/" class="hover:text-brand">Home</RouterLink> /
      <RouterLink to="/categories" class="hover:text-brand">{{ t('header.categories') }}</RouterLink> /
      <span class="text-ink">{{ title }}</span>
    </nav>
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-brand">{{ t('category.eyebrow') }}</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ title }}</h1>
        <p v-if="!loading" class="mt-1 text-sm text-muted">{{ total }} products</p>
      </div>
      <RouterLink :to="{ name: 'search', query: { category: categoryId } }" class="text-sm font-semibold text-brand">Filter &amp; sort →</RouterLink>
    </div>
    <div v-if="subCategories.length" class="mt-4 flex flex-wrap gap-2">
      <RouterLink v-for="child in subCategories" :key="child.id" :to="{ name: 'category', params: { id: child.id } }" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-muted shadow-card hover:text-brand">{{ child.name }}</RouterLink>
    </div>
    <ProductGrid
      class="mt-5"
      :products="products"
      :loading="loading"
      :loading-more="loadingMore"
      :has-more="hasMore"
      :error="error ? `${t('category.error')}: ${error}` : ''"
      :empty="t('category.empty')"
      @load-more="loadMore"
    />
  </section>
</template>
