<script setup>
import { ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink } from 'vue-router';
import { useAuth } from '../services/auth';
import { supportApi } from '../services/endpoints';
import { errorText, listOf } from '../services/products';

// frontend/user/customer/notification/index.blade.php
const auth = useAuth();
const notifications = ref([]);
const meta = ref({ current_page: 1, last_page: 1 });
const loading = ref(false);
const error = ref('');

useHead({ title: 'Notifications — FlixShop' });

async function load(page = 1) {
  if (!auth.user.value) return;
  loading.value = true;
  error.value = '';
  try {
    const { data } = await supportApi.notifications({ page });
    notifications.value = page === 1 ? listOf(data) : [...notifications.value, ...listOf(data)];
    meta.value = data?.meta || meta.value;
  } catch (problem) {
    error.value = errorText(problem);
  } finally {
    loading.value = false;
  }
}

watch(() => auth.user.value?.id, () => load(1), { immediate: true });
</script>

<template>
  <section class="mx-auto max-w-3xl">
    <h1 class="text-2xl font-extrabold text-ink">Notifications</h1>
    <div v-if="!auth.user.value" class="mt-5 rounded-xl bg-white p-8 text-center shadow-card">
      <p class="font-semibold text-ink">Sign in to see your notifications.</p>
      <RouterLink to="/account" class="mt-4 inline-flex rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white">Sign in</RouterLink>
    </div>
    <template v-else>
      <p v-if="error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ error }}</p>
      <ul v-if="notifications.length" class="mt-5 divide-y divide-gray-100 rounded-xl bg-white shadow-card">
        <li v-for="item in notifications" :key="item.id" class="flex gap-3 p-4">
          <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="item.read ? 'bg-gray-200' : 'bg-brand'" :aria-label="item.read ? 'Read' : 'New'" />
          <div class="min-w-0 text-sm">
            <p v-if="item.order_code" class="text-ink">
              Order
              <RouterLink :to="{ name: 'account', query: { section: 'orders' } }" class="font-semibold text-brand">{{ item.order_code }}</RouterLink>
              has been {{ String(item.status || 'updated').toLowerCase() }}.
            </p>
            <p v-else class="text-ink">{{ item.type }}</p>
            <p class="mt-0.5 text-xs text-muted">{{ item.date }}</p>
          </div>
        </li>
      </ul>
      <div v-if="loading" class="mt-5 space-y-3"><div v-for="item in 3" :key="item" class="h-14 animate-pulse rounded-xl bg-white" /></div>
      <p v-else-if="!error && !notifications.length" class="mt-5 rounded-xl bg-white p-8 text-center text-sm text-muted">No notifications yet.</p>
      <div v-if="!loading && meta.current_page < meta.last_page" class="mt-5 text-center">
        <button class="rounded-full border border-brand px-6 py-2.5 text-sm font-semibold text-brand hover:bg-brand hover:text-white" type="button" @click="load(meta.current_page + 1)">Show older</button>
      </div>
    </template>
  </section>
</template>
