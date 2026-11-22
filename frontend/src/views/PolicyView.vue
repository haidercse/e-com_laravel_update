<script setup>
import { computed, ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { useRoute } from 'vue-router';
import { catalogApi } from '../services/endpoints';
import { errorText } from '../services/products';

// Policy pages (frontend/policies/*.blade.php) and admin-made custom pages
// (frontend/custom_page.blade.php). Every one of them is a row in `pages`.
const route = useRoute();
const page = ref(null);
const loading = ref(true);
const error = ref('');
const notFound = ref(false);

// /policies/:type kept for old links; the Blade URLs (/terms, /returnpolicy...) pass the slug.
const policySlugs = { seller: 'sellerpolicy', support: 'supportpolicy', return: 'returnpolicy', terms: 'terms', privacy: 'privacypolicy' };
const slug = computed(() => route.meta.slug || policySlugs[route.params.type] || route.params.slug || route.params.type);
const fallbackTitles = { sellerpolicy: 'Seller policy', supportpolicy: 'Support policy', returnpolicy: 'Return policy', terms: 'Terms & conditions', privacypolicy: 'Privacy policy' };
const title = computed(() => page.value?.title || fallbackTitles[slug.value] || 'Page');

useHead({
  title: computed(() => `${page.value?.meta_title || title.value} — FlixShop`),
  meta: [{ name: 'description', content: computed(() => page.value?.meta_description || '') }],
});

async function load() {
  loading.value = true;
  error.value = '';
  notFound.value = false;
  page.value = null;
  try {
    const { data } = await catalogApi.page(slug.value);
    page.value = data?.data || null;
  } catch (problem) {
    if (problem.response?.status === 404) notFound.value = true;
    else error.value = errorText(problem);
  } finally {
    loading.value = false;
  }
}

watch(slug, load, { immediate: true });
</script>

<template>
  <article class="mx-auto max-w-4xl rounded-2xl bg-white p-6 shadow-card sm:p-10">
    <template v-if="notFound">
      <h1 class="text-3xl font-extrabold text-ink">Page not found</h1>
      <p class="mt-3 text-sm text-muted">The page you are looking for does not exist or has moved.</p>
      <RouterLink to="/" class="mt-5 inline-flex rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white">Back to home</RouterLink>
    </template>
    <template v-else>
      <p class="text-xs font-bold uppercase tracking-wider text-brand">Customer information</p>
      <h1 class="mt-2 text-3xl font-extrabold text-ink">{{ title }}</h1>
      <p v-if="loading" class="mt-6 h-32 animate-pulse rounded-xl bg-gray-100" />
      <p v-else-if="error" class="mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ error }}</p>
      <div v-else-if="page?.content" class="prose prose-sm mt-6 max-w-none text-muted" v-html="page.content" />
      <p v-else class="mt-6 rounded-lg bg-gray-50 p-5 text-sm text-muted">This page has no content yet.</p>
    </template>
  </article>
</template>
