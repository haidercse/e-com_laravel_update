<script setup>
import { resolveAssetUrl } from '../services/api';
import { onMounted, ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink } from 'vue-router';
import { useAuth } from '../services/auth';
import { useCart } from '../services/cart';
import { commerceApi } from '../services/endpoints';
import { productRoute } from '../services/products';

// frontend/view_cart.blade.php: full-page cart with the server-side summary.
const auth = useAuth();
const cart = useCart();
const summary = ref(null);

useHead({ title: 'Shopping cart — FlixShop' });

async function loadSummary() {
  const userId = auth.user.value?.id;
  if (!userId) return;
  try {
    const { data } = await commerceApi.cartSummary(userId);
    summary.value = data;
  } catch {
    summary.value = null;
  }
}

onMounted(() => {
  cart.refresh().catch(() => {});
  loadSummary();
});

// Quantities change through the cart service; refresh the totals afterwards.
watch(() => cart.items.value.map((item) => `${item.id}:${item.quantity}`).join(','), loadSummary);
</script>

<template>
  <section class="mx-auto max-w-6xl">
    <h1 class="text-2xl font-extrabold text-ink">Shopping cart</h1>

    <div v-if="!auth.user.value" class="mt-5 rounded-xl bg-white p-8 text-center shadow-card">
      <p class="font-semibold text-ink">Sign in to see your cart.</p>
      <RouterLink to="/account" class="mt-4 inline-flex rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white">Sign in</RouterLink>
    </div>

    <template v-else>
      <p v-if="cart.error.value" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ cart.error.value }}</p>
      <div v-if="cart.loading.value" class="mt-5 space-y-3">
        <div v-for="item in 3" :key="item" class="h-24 animate-pulse rounded-xl bg-white" />
      </div>
      <div v-else-if="!cart.items.value.length" class="mt-5 rounded-xl bg-white p-10 text-center shadow-card">
        <p class="font-semibold text-ink">Your cart is empty.</p>
        <p class="mt-1 text-sm text-muted">Find something you like and add it here.</p>
        <RouterLink to="/" class="mt-4 inline-flex rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white">Continue shopping</RouterLink>
      </div>
      <div v-else class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="divide-y divide-gray-100 rounded-xl bg-white shadow-card">
          <article v-for="item in cart.items.value" :key="item.id" class="flex gap-4 p-4">
            <RouterLink :to="productRoute(item)" class="shrink-0">
              <img :src="resolveAssetUrl(item.product_thumbnail_image)" :alt="item.product_name" class="h-24 w-24 rounded-lg bg-gray-50 object-contain" />
            </RouterLink>
            <div class="min-w-0 flex-1">
              <RouterLink :to="productRoute(item)" class="line-clamp-2 font-medium text-ink hover:text-brand">{{ item.product_name }}</RouterLink>
              <p v-if="item.variation" class="mt-0.5 text-xs text-muted">{{ item.variation }}</p>
              <p class="mt-1 font-bold text-brand">{{ item.currency_symbol }}{{ item.price }}</p>
              <div class="mt-2 flex flex-wrap items-center gap-2">
                <button class="h-8 w-8 rounded-md border border-gray-200 text-ink active:scale-95" type="button" :aria-label="`Decrease ${item.product_name}`" @click="cart.setQuantity(item, Number(item.quantity) - 1)">−</button>
                <span class="min-w-6 text-center text-sm">{{ item.quantity }}</span>
                <button class="h-8 w-8 rounded-md border border-gray-200 text-ink active:scale-95" type="button" :aria-label="`Increase ${item.product_name}`" @click="cart.setQuantity(item, Number(item.quantity) + 1)">+</button>
                <button class="ml-auto text-sm text-muted underline hover:text-brand" type="button" @click="cart.remove(item.id)">Remove</button>
              </div>
            </div>
          </article>
        </div>
        <aside class="h-fit rounded-xl bg-white p-5 shadow-card">
          <h2 class="font-bold text-ink">Order summary</h2>
          <dl class="mt-4 space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd class="font-semibold text-ink">{{ summary?.sub_total || `${cart.items.value[0]?.currency_symbol || ''}${cart.subtotal.value.toFixed(2)}` }}</dd></div>
            <div v-if="summary" class="flex justify-between"><dt class="text-muted">Tax</dt><dd class="text-ink">{{ summary.tax }}</dd></div>
            <div v-if="summary" class="flex justify-between"><dt class="text-muted">Shipping</dt><dd class="text-ink">{{ summary.shipping_cost }}</dd></div>
            <div v-if="summary?.coupon_applied" class="flex justify-between"><dt class="text-muted">Discount</dt><dd class="text-success">−{{ summary.discount }}</dd></div>
            <div v-if="summary" class="flex justify-between border-t border-gray-100 pt-2 text-base"><dt class="font-bold text-ink">Total</dt><dd class="font-extrabold text-brand">{{ summary.grand_total }}</dd></div>
          </dl>
          <RouterLink to="/checkout" class="mt-5 block rounded-full bg-brand py-3 text-center font-semibold text-white hover:bg-brand-hover">Proceed to checkout</RouterLink>
          <RouterLink to="/" class="mt-3 block text-center text-sm font-semibold text-brand">Continue shopping</RouterLink>
        </aside>
      </div>
    </template>
  </section>
</template>
