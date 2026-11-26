<script setup>
import { computed, ref } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink } from 'vue-router';
import { resolveAssetUrl } from '../services/api';
import { useAuth } from '../services/auth';
import { useCart } from '../services/cart';
import { productRoute } from '../services/products';
import { showToast } from '../services/toast';
import { useWishlist } from '../services/wishlist';

// frontend/user/view_wishlist.blade.php. A list on phones (image left, details
// right, thumb-sized buttons), a grid on larger screens.
const auth = useAuth();
const cart = useCart();
const wishlist = useWishlist();
const addingId = ref(null);
const addingAll = ref(false);

useHead({ title: computed(() => `Wishlist${wishlist.count.value ? ` (${wishlist.count.value})` : ''} — FlixShop`) });

function amount(value) {
  const parsed = Number(String(value ?? '').replace(/[^\d.]/g, ''));
  return Number.isFinite(parsed) ? parsed : 0;
}

function discountPercent(product) {
  const was = amount(product.stroked_price);
  const now = amount(product.main_price);
  return product.has_discount && was > now ? Math.round(((was - now) / was) * 100) : 0;
}

// Items that can go straight to the cart: no size/colour to choose, in stock.
const quickAddable = computed(() => wishlist.items.value.filter((item) => item.id && item.product?.in_stock !== false && !item.product?.variant_product));

async function addToCart(item) {
  addingId.value = item.product.id;
  await cart.add(item.product);
  addingId.value = null;
  if (!cart.error.value) showToast(`${item.product.name} added to cart`);
}

async function addAll() {
  addingAll.value = true;
  for (const item of quickAddable.value) {
    await cart.add(item.product);
  }
  addingAll.value = false;
  if (!cart.error.value) showToast(`${quickAddable.value.length} item${quickAddable.value.length > 1 ? 's' : ''} added to cart`);
}
</script>

<template>
  <section class="mx-auto max-w-6xl">
    <header class="mb-4 flex flex-wrap items-end justify-between gap-3 sm:mb-6">
      <div>
        <p class="text-xs font-bold uppercase tracking-wide text-brand">Saved for later</p>
        <h1 class="mt-1 text-2xl font-extrabold text-ink sm:text-3xl">
          My wishlist
          <span v-if="wishlist.count.value" class="align-middle text-base font-semibold text-muted">· {{ wishlist.count.value }} item{{ wishlist.count.value > 1 ? 's' : '' }}</span>
        </h1>
      </div>
      <button
        v-if="quickAddable.length > 1"
        class="hidden rounded-full bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-hover active:scale-95 disabled:opacity-60 sm:inline-flex"
        type="button"
        :disabled="addingAll"
        @click="addAll"
      >
        {{ addingAll ? 'Adding…' : `Add ${quickAddable.length} to cart` }}
      </button>
    </header>

    <p v-if="cart.error.value" class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ cart.error.value }}</p>

    <!-- Signed out -->
    <div v-if="!auth.user.value" class="flex flex-col items-center rounded-3xl bg-white px-6 py-14 text-center shadow-card">
      <span class="grid h-20 w-20 place-items-center rounded-full bg-red-50 text-4xl text-red-500" aria-hidden="true">♡</span>
      <h2 class="mt-5 text-lg font-bold text-ink">Save the things you love</h2>
      <p class="mt-1 max-w-xs text-sm text-muted">Sign in to keep a wishlist that follows you on every device.</p>
      <RouterLink to="/account" class="mt-6 w-full max-w-xs rounded-full bg-brand py-3 font-semibold text-white active:scale-95">Sign in</RouterLink>
    </div>

    <!-- Loading -->
    <div v-else-if="wishlist.loading.value" class="space-y-3 sm:grid sm:grid-cols-2 sm:gap-4 sm:space-y-0 lg:grid-cols-3">
      <div v-for="n in 4" :key="n" class="flex animate-pulse gap-3 rounded-2xl bg-white p-3 shadow-card sm:flex-col">
        <div class="h-24 w-24 shrink-0 rounded-xl bg-gray-100 sm:aspect-square sm:h-auto sm:w-full" />
        <div class="flex-1 space-y-2 py-1"><div class="h-4 rounded bg-gray-100" /><div class="h-4 w-2/3 rounded bg-gray-100" /><div class="h-8 w-1/2 rounded-full bg-gray-100" /></div>
      </div>
    </div>

    <!-- Empty -->
    <div v-else-if="!wishlist.count.value" class="flex flex-col items-center rounded-3xl bg-white px-6 py-14 text-center shadow-card">
      <span class="grid h-20 w-20 place-items-center rounded-full bg-brand-tint text-4xl text-brand" aria-hidden="true">♡</span>
      <h2 class="mt-5 text-lg font-bold text-ink">Your wishlist is empty</h2>
      <p class="mt-1 max-w-xs text-sm text-muted">Tap the heart on any product to save it here for later.</p>
      <RouterLink to="/" class="mt-6 w-full max-w-xs rounded-full bg-brand py-3 font-semibold text-white active:scale-95">Explore products</RouterLink>
    </div>

    <!-- Items -->
    <TransitionGroup v-else tag="ul" name="wish" class="space-y-3 sm:grid sm:grid-cols-2 sm:gap-4 sm:space-y-0 lg:grid-cols-3">
      <li v-for="item in wishlist.items.value" :key="item.product.id" class="relative flex gap-3 rounded-2xl bg-white p-3 shadow-card sm:flex-col sm:p-4">
        <RouterLink :to="productRoute(item.product)" class="relative h-28 w-28 shrink-0 overflow-hidden rounded-xl bg-gray-50 sm:aspect-square sm:h-auto sm:w-full">
          <img v-if="item.product.thumbnail_image" :src="resolveAssetUrl(item.product.thumbnail_image)" :alt="item.product.name" class="h-full w-full object-contain p-2" loading="lazy" />
          <span v-if="discountPercent(item.product)" class="absolute left-1.5 top-1.5 rounded-md bg-brand px-1.5 py-0.5 text-[10px] font-bold text-white">-{{ discountPercent(item.product) }}%</span>
        </RouterLink>

        <div class="flex min-w-0 flex-1 flex-col">
          <RouterLink :to="productRoute(item.product)" class="line-clamp-2 pr-8 text-sm font-semibold leading-5 text-ink hover:text-brand sm:pr-0">{{ item.product.name }}</RouterLink>
          <div class="mt-1 flex flex-wrap items-baseline gap-x-2">
            <span class="text-base font-extrabold text-brand">{{ item.product.main_price || item.product.base_price }}</span>
            <span v-if="discountPercent(item.product)" class="text-xs text-gray-400 line-through">{{ item.product.stroked_price }}</span>
          </div>
          <p class="mt-0.5 text-xs" :class="item.product.in_stock === false ? 'text-red-600' : 'text-success'">
            {{ item.product.in_stock === false ? 'Out of stock' : 'In stock' }}
            <span v-if="item.product.rating" class="ml-1 text-muted">· <span class="text-amber-400" aria-hidden="true">★</span> {{ Number(item.product.rating).toFixed(1) }}</span>
          </p>

          <div class="mt-auto flex items-center gap-2 pt-3">
            <RouterLink
              v-if="item.product.variant_product"
              :to="productRoute(item.product)"
              class="flex-1 rounded-full border border-brand py-2.5 text-center text-sm font-semibold text-brand active:scale-95"
            >Choose options</RouterLink>
            <button
              v-else
              class="flex-1 rounded-full bg-brand py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-hover active:scale-95 disabled:opacity-60"
              type="button"
              :disabled="item.product.in_stock === false || addingId === item.product.id || !item.id"
              @click="addToCart(item)"
            >{{ addingId === item.product.id ? 'Adding…' : 'Add to cart' }}</button>
          </div>
        </div>

        <button
          class="absolute right-2 top-2 grid h-10 w-10 place-items-center rounded-full text-gray-400 transition hover:bg-red-50 hover:text-red-500 active:scale-90 sm:right-5 sm:top-5 sm:bg-white/90 sm:shadow"
          type="button"
          :aria-label="`Remove ${item.product.name} from wishlist`"
          @click="wishlist.remove(item.product.id)"
        >
          <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" /></svg>
        </button>
      </li>
    </TransitionGroup>

    <!-- Phones: the bulk action sits at the bottom, within thumb reach. -->
    <div v-if="auth.user.value && quickAddable.length > 1" class="sticky bottom-20 z-20 mt-4 sm:hidden">
      <button class="w-full rounded-full bg-brand py-3.5 font-semibold text-white shadow-xl active:scale-[0.98] disabled:opacity-60" type="button" :disabled="addingAll" @click="addAll">
        {{ addingAll ? 'Adding…' : `Add ${quickAddable.length} items to cart` }}
      </button>
    </div>
  </section>
</template>

<style scoped>
.wish-leave-active {
  transition: opacity 200ms ease, transform 200ms ease;
}

.wish-leave-to {
  opacity: 0;
  transform: translateX(24px);
}

.wish-move {
  transition: transform 220ms ease;
}

@media (prefers-reduced-motion: reduce) {
  .wish-leave-active,
  .wish-move {
    transition: none;
  }
}
</style>
