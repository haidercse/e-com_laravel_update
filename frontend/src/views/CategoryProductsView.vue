<script setup>
import { computed, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink, useRoute } from 'vue-router';
import ProductGrid from '../components/ProductGrid.vue';
import { useCategoryTree } from '../services/categories';
import { catalogApi } from '../services/endpoints';
import { usePagedProducts } from '../services/products';
import { useI18n } from '../services/i18n';

const route = useRoute();
const { t } = useI18n();
const { tree } = useCategoryTree();
const slug = computed(() => String(route.params.slug));

// Path from the top category down to this one, found in the shared tree, so
// sub and sub-sub categories get their name, breadcrumb and children too.
const path = computed(() => {
  const find = (nodes, trail) => {
    for (const node of nodes) {
      const next = [...trail, node];
      if (node.slug === slug.value) return next;
      const found = find(node.children || [], next);
      if (found) return found;
    }
    return null;
  };
  return find(tree.value, []) || [];
});
const category = computed(() => path.value[path.value.length - 1] || null);
const subCategories = computed(() => category.value?.children || []);
const title = computed(() => category.value?.name || t('category.eyebrow'));

useHead({
  title: computed(() => `${title.value} — FlixShop`),
  meta: [{ name: 'description', content: computed(() => `${t('category.eyebrow')}: ${title.value}.`) }],
});

const { products, loading, loadingMore, error, total, hasMore, load, loadMore } = usePagedProducts((page) =>
  catalogApi.categoryProducts(slug.value, { page }), // the API accepts the slug
);

watch(slug, load, { immediate: true });
</script>

<template>
  <section>
    <nav class="mb-3 text-xs text-muted" aria-label="Breadcrumb">
      <RouterLink to="/" class="hover:text-brand">Home</RouterLink> /
      <RouterLink to="/categories" class="hover:text-brand">{{ t('header.categories') }}</RouterLink>
      <template v-for="(crumb, index) in path" :key="crumb.id">
        /
        <span v-if="index === path.length - 1" class="text-ink" aria-current="page">{{ crumb.name }}</span>
        <RouterLink v-else :to="{ name: 'category', params: { slug: crumb.slug } }" class="hover:text-brand">{{ crumb.name }}</RouterLink>
      </template>
    </nav>
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-brand">{{ t('category.eyebrow') }}</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ title }}</h1>
        <p v-if="!loading" class="mt-1 text-sm text-muted">{{ total }} products</p>
      </div>
      <RouterLink v-if="category" :to="{ name: 'search', query: { category: category.id } }" class="text-sm font-semibold text-brand">Filter &amp; sort →</RouterLink>
    </div>
    <div v-if="subCategories.length" class="mt-4 flex flex-wrap gap-2">
      <RouterLink v-for="child in subCategories" :key="child.id" :to="{ name: 'category', params: { slug: child.slug } }" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-muted shadow-card hover:text-brand">{{ child.name }}</RouterLink>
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
