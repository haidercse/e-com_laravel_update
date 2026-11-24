<script setup>
import { resolveAssetUrl } from '../services/api';
import { ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { catalogApi } from '../services/endpoints';
import { errorText, listOf } from '../services/products';

// frontend/blog/listing.blade.php
const route = useRoute();
const router = useRouter();
const posts = ref([]);
const meta = ref({ current_page: 1, last_page: 1 });
const loading = ref(true);
const error = ref('');
const search = ref(String(route.query.search || ''));

useHead({ title: 'Blog — FlixShop' });

async function load() {
  loading.value = true;
  error.value = '';
  try {
    const { data } = await catalogApi.blogs({ page: route.query.page || 1, search: route.query.search || '' });
    posts.value = listOf(data);
    meta.value = data?.meta || meta.value;
  } catch (problem) {
    error.value = errorText(problem);
  } finally {
    loading.value = false;
  }
}

function goTo(page) {
  router.push({ query: { ...route.query, page } });
}

function submitSearch() {
  router.push({ query: search.value.trim() ? { search: search.value.trim() } : {} });
}

watch(() => route.query, load, { immediate: true, deep: true });
</script>

<template>
  <section class="mx-auto max-w-6xl">
    <header class="mb-5 flex flex-wrap items-end justify-between gap-3">
      <div>
        <p class="text-xs font-bold uppercase tracking-wide text-brand">Stories &amp; guides</p>
        <h1 class="mt-1 text-3xl font-extrabold text-ink">Blog</h1>
      </div>
      <form class="flex w-full gap-2 sm:w-auto" @submit.prevent="submitSearch">
        <input v-model="search" class="min-w-0 flex-1 rounded-full border border-gray-200 bg-white px-4 py-2 text-sm sm:w-64" type="search" placeholder="Search posts" aria-label="Search posts" />
        <button class="rounded-full bg-brand px-4 text-sm font-semibold text-white" type="submit">Search</button>
      </form>
    </header>
    <p v-if="error" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ error }}</p>
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
      <template v-if="loading">
        <div v-for="item in 6" :key="item" class="h-72 animate-pulse rounded-xl bg-white" />
      </template>
      <RouterLink v-for="post in posts" v-else :key="post.id" :to="{ name: 'blog-post', params: { slug: post.slug } }" class="group overflow-hidden rounded-xl bg-white shadow-card transition hover:-translate-y-0.5 hover:shadow-lg">
        <img v-if="post.banner" :src="resolveAssetUrl(post.banner)" :alt="post.title" class="aspect-[16/9] w-full object-cover" loading="lazy" />
        <div v-else class="aspect-[16/9] bg-gradient-to-br from-brand-tint to-gray-100" />
        <div class="p-4">
          <p class="text-xs text-muted">{{ post.category }}<span v-if="post.category && post.date"> · </span>{{ post.date }}</p>
          <h2 class="mt-1 line-clamp-2 font-bold text-ink group-hover:text-brand">{{ post.title }}</h2>
          <p class="mt-2 line-clamp-3 text-sm text-muted">{{ post.short_description }}</p>
        </div>
      </RouterLink>
    </div>
    <p v-if="!loading && !error && !posts.length" class="rounded-xl bg-white p-8 text-center text-sm text-muted">No blog posts yet.</p>
    <nav v-if="meta.last_page > 1" class="mt-6 flex justify-center gap-2" aria-label="Blog pages">
      <button v-for="page in meta.last_page" :key="page" class="h-9 min-w-9 rounded-full px-3 text-sm font-semibold" :class="page === meta.current_page ? 'bg-brand text-white' : 'bg-white text-muted shadow-card'" type="button" :aria-current="page === meta.current_page ? 'page' : undefined" @click="goTo(page)">{{ page }}</button>
    </nav>
  </section>
</template>
