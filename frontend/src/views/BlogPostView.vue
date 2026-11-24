<script setup>
import { resolveAssetUrl } from '../services/api';
import { computed, ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink, useRoute } from 'vue-router';
import { catalogApi } from '../services/endpoints';
import { errorText } from '../services/products';

// frontend/blog/details.blade.php
const route = useRoute();
const post = ref(null);
const loading = ref(true);
const error = ref('');

useHead({
  title: computed(() => `${post.value?.meta_title || post.value?.title || 'Blog'} — FlixShop`),
  meta: [{ name: 'description', content: computed(() => post.value?.meta_description || post.value?.short_description || '') }],
});

async function load() {
  loading.value = true;
  error.value = '';
  post.value = null;
  try {
    const { data } = await catalogApi.blog(route.params.slug);
    post.value = data?.data || null;
  } catch (problem) {
    error.value = errorText(problem, 'This post could not be found.');
  } finally {
    loading.value = false;
  }
}

watch(() => route.params.slug, load, { immediate: true });
</script>

<template>
  <article class="mx-auto max-w-3xl">
    <RouterLink to="/blog" class="text-sm font-semibold text-brand">← All posts</RouterLink>
    <div v-if="loading" class="mt-4 h-96 animate-pulse rounded-2xl bg-white" />
    <p v-else-if="error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ error }}</p>
    <div v-else-if="post" class="mt-4 overflow-hidden rounded-2xl bg-white shadow-card">
      <img v-if="post.banner" :src="resolveAssetUrl(post.banner)" :alt="post.title" class="aspect-[16/9] w-full object-cover" />
      <div class="p-6 sm:p-10">
        <p class="text-xs text-muted">{{ post.category }}<span v-if="post.category && post.date"> · </span>{{ post.date }}</p>
        <h1 class="mt-2 text-3xl font-extrabold text-ink">{{ post.title }}</h1>
        <p v-if="post.short_description" class="mt-3 text-base text-muted">{{ post.short_description }}</p>
        <div class="prose prose-sm mt-6 max-w-none text-muted" v-html="post.description" />
      </div>
    </div>
  </article>
</template>
