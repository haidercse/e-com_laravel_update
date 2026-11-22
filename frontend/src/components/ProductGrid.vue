<script setup>
import ProductCard from './ProductCard.vue';
import ProductSkeleton from './ProductSkeleton.vue';
import { useCart } from '../services/cart';

defineProps({
  products: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  loadingMore: { type: Boolean, default: false },
  hasMore: { type: Boolean, default: false },
  error: { type: String, default: '' },
  empty: { type: String, default: 'No products found.' },
  skeletons: { type: Number, default: 10 },
  columns: { type: String, default: 'grid-cols-2 md:grid-cols-3 xl:grid-cols-5' },
});

defineEmits(['load-more']);

const cart = useCart();
</script>

<template>
  <div>
    <p v-if="error" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ error }}</p>
    <p v-if="cart.error.value" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ cart.error.value }}</p>
    <div class="grid gap-3 md:gap-4" :class="columns">
      <template v-if="loading">
        <ProductSkeleton v-for="item in skeletons" :key="item" />
      </template>
      <ProductCard v-for="product in products" v-else :key="product.id" :product="product" @add-to-cart="cart.add" />
    </div>
    <p v-if="!loading && !error && !products.length" class="mt-2 rounded-xl bg-white p-8 text-center text-sm text-muted">{{ empty }}</p>
    <div v-if="!loading && hasMore" class="mt-6 text-center">
      <button
        class="inline-flex rounded-full border border-brand px-6 py-2.5 text-sm font-semibold text-brand transition-colors hover:bg-brand hover:text-white active:scale-95 disabled:cursor-wait disabled:opacity-60"
        type="button"
        :disabled="loadingMore"
        @click="$emit('load-more')"
      >
        {{ loadingMore ? 'Loading…' : 'Load more products' }}
      </button>
    </div>
  </div>
</template>
