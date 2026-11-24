<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { useRoute, useRouter } from 'vue-router';
import api, { resolveAssetUrl } from '../services/api';
import ProductGrid from '../components/ProductGrid.vue';
import StarRating from '../components/StarRating.vue';
import { useCart } from '../services/cart';
import { useCompare } from '../services/compare';
import { catalogApi, customerApi } from '../services/endpoints';
import { useI18n } from '../services/i18n';
import { brandRoute, listOf, shopRoute } from '../services/products';

const route = useRoute();
const router = useRouter();
// /product/:slug, or an old /products/:id link (replaced by the slug URL once loaded).
const productKey = computed(() => String(route.params.slug || route.params.id || ''));
const product = ref(null);
const loading = ref(true);
const error = ref('');
const cart = useCart();
const reviews = ref([]);
const wishlisted = ref(false);
const reviewForm = ref({ rating: 0, comment: '' }); // 0 = no star picked yet
const feedback = ref('');
const selectedOptions = ref({});
const selectedColor = ref('');
const variantInfo = ref(null);
const variantLoading = ref(false);
const related = ref([]);
const sellerTop = ref([]);
const activePhoto = ref('');
const compare = useCompare();
const { t } = useI18n();
const userId = () => localStorage.getItem('ecom_user_id');
const title = computed(() => product.value?.name || t('search.prompt'));
const gallery = computed(() => {
  const paths = [product.value?.thumbnail_image, ...(product.value?.photos || []).map((photo) => photo.path)]
    .filter(Boolean)
    .map(resolveAssetUrl);
  return [...new Set(paths)];
});
const image = computed(() => activePhoto.value || gallery.value[0] || resolveAssetUrl(product.value?.thumbnail_img_url || product.value?.image));

// Hover zoom: the main image scales up around the mouse pointer. Mouse only;
// touch screens have no hover.
const zoom = ref({ active: false, x: 50, y: 50 });
function onZoomMove(event) {
  if (event.pointerType !== 'mouse') return;
  const box = event.currentTarget.getBoundingClientRect();
  zoom.value = {
    active: true,
    x: Math.min(100, Math.max(0, ((event.clientX - box.left) / box.width) * 100)),
    y: Math.min(100, Math.max(0, ((event.clientY - box.top) / box.height) * 100)),
  };
}
function onZoomLeave() {
  zoom.value = { ...zoom.value, active: false };
}
const description = computed(() => product.value?.description || t('detail.fallback'));
// Descriptions are HTML from the admin/seller editor. Render the formatting but
// drop scripts, embeds and inline event handlers sellers could slip in.
const safeDescription = computed(() => {
  const doc = new DOMParser().parseFromString(String(description.value), 'text/html');
  doc.querySelectorAll('script, style, iframe, object, embed, link, meta, form').forEach((node) => node.remove());
  doc.body.querySelectorAll('*').forEach((node) => {
    [...node.attributes].forEach((attribute) => {
      const value = attribute.value.trim().toLowerCase();
      if (attribute.name.startsWith('on') || ((attribute.name === 'href' || attribute.name === 'src') && value.startsWith('javascript:'))) {
        node.removeAttribute(attribute.name);
      }
    });
  });
  return doc.body.innerHTML;
});
const plainDescription = computed(() => new DOMParser().parseFromString(String(description.value), 'text/html').body.textContent?.trim() || '');

useHead({ title: computed(() => `${title.value} — FlixShop`), meta: [{ name: 'description', content: plainDescription }] });

async function loadProduct() {
  loading.value = true;
  error.value = '';
  reviews.value = [];
  try {
    const response = await api.get(`/products/${encodeURIComponent(productKey.value)}`);
    const envelope = response.data?.data || response.data;
    product.value = Array.isArray(envelope?.data) ? envelope.data[0] : Array.isArray(envelope) ? envelope[0] : envelope;
    if (!product.value) throw new Error('This product could not be found.');
    const productId = product.value.id;
    // Old id URL: show the slug URL instead (the watcher skips reloading it).
    if (route.name === 'product-by-id' && product.value.slug) {
      router.replace({ name: 'product', params: { slug: product.value.slug }, query: route.query, hash: route.hash });
    }
    // '' selects the "Choose <option>" placeholder in each dropdown.
    selectedOptions.value = Object.fromEntries((product.value.choice_options || []).map((option) => [option.name, '']));
    selectedColor.value = '';
    variantInfo.value = null;
    activePhoto.value = '';
    related.value = [];
    sellerTop.value = [];
    const [reviewResult, wishlistResult, relatedResult, sellerResult] = await Promise.allSettled([
      customerApi.reviews(productId),
      userId() ? customerApi.isWishlisted({ product_id: productId, user_id: userId() }) : Promise.resolve(null),
      catalogApi.relatedProducts(productId),
      catalogApi.topFromSeller(productId),
    ]);
    if (reviewResult.status === 'fulfilled') reviews.value = reviewResult.value.data?.data?.data || reviewResult.value.data?.data || [];
    if (wishlistResult.status === 'fulfilled' && wishlistResult.value) wishlisted.value = Boolean(wishlistResult.value.data?.is_in_wishlist);
    if (relatedResult.status === 'fulfilled') related.value = listOf(relatedResult.value.data);
    const sameId = (item) => String(item.id) === String(productId);
    if (sellerResult.status === 'fulfilled') sellerTop.value = listOf(sellerResult.value.data).filter((item) => !sameId(item));
  } catch (problem) {
    error.value = problem.response?.data?.message || problem.message;
  } finally { loading.value = false; }
}

async function updateVariant() {
  if (!product.value) return;
  const options = product.value.choice_options || [];
  // Wait until every option is picked: each size AND the colour when there are colours.
  if (options.some((option) => !selectedOptions.value[option.name])) return;
  if (product.value.colors?.length && !selectedColor.value) return;
  if (!options.length && !selectedColor.value) return;
  variantLoading.value = true;
  try {
    const params = {
      id: product.value.id,
      variants: options.map((option) => selectedOptions.value[option.name]).filter(Boolean).join(','),
      color: selectedColor.value.replace(/^#/, ''),
    };
    const { data } = await catalogApi.variantPrice(params);
    variantInfo.value = data;
    feedback.value = ''; // every option is now chosen

    if (data.image) activePhoto.value = data.image;
  } catch (problem) {
    variantInfo.value = null;
    feedback.value = problem.response?.data?.message || 'That product option is currently unavailable.';
  } finally { variantLoading.value = false; }
}

function addProductToCart() {
  if ((product.value.choice_options?.length || product.value.colors?.length) && !variantInfo.value) {
    // Say which choice is still missing.
    const missing = (product.value.choice_options || []).filter((option) => !selectedOptions.value[option.name]).map((option) => option.title);
    if (product.value.colors?.length && !selectedColor.value) missing.push('Color');
    feedback.value = missing.length ? `Please choose: ${missing.join(', ')}.` : 'This option is unavailable. Please choose another.';
    return;
  }
  cart.add({ ...product.value, variation: variantInfo.value?.variant || '' });
}

async function toggleWishlist() {
  if (!userId()) { feedback.value = 'Sign in to save products.'; return; }
  try {
    const params = { product_id: product.value.id, user_id: userId() };
    const { data } = wishlisted.value ? await customerApi.removeWishlistProduct(params) : await customerApi.addWishlistProduct(params);
    wishlisted.value = Boolean(data?.is_in_wishlist);
    feedback.value = data?.message || '';
  } catch (problem) { feedback.value = problem.response?.data?.message || problem.message; }
}

async function submitReview() {
  if (!userId()) { feedback.value = 'Sign in to leave a review.'; return; }
  if (!reviewForm.value.rating) { feedback.value = 'Please choose a star rating.'; return; }
  try {
    const { data } = await customerApi.submitReview({ product_id: product.value.id, user_id: userId(), ...reviewForm.value });
    feedback.value = data?.message || 'Review submitted.';
    if (data?.result) {
      reviewForm.value = { rating: 0, comment: '' };
      const response = await customerApi.reviews(product.value.id);
      reviews.value = response.data?.data?.data || response.data?.data || [];
    }
  } catch (problem) { feedback.value = problem.response?.data?.message || problem.message; }
}

onMounted(loadProduct);
watch(productKey, (key) => {
  // Replacing /products/71 with /product/<slug> is the same product: no reload.
  if (product.value && (key === product.value.slug || key === String(product.value.id))) return;
  loadProduct();
});
</script>

<template>
  <p v-if="loading" class="h-80 animate-pulse rounded-xl bg-white" aria-label="Loading product" />
  <p v-else-if="error" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ t('detail.error') }}: {{ error }}</p>
  <article v-else-if="product" class="overflow-hidden rounded-xl bg-white shadow-card">
    <div class="grid gap-6 p-4 sm:grid-cols-2 sm:p-6">
      <!-- Thumbnails sit left of the main image on larger screens, below it on phones. -->
      <div class="flex flex-col-reverse gap-3 sm:flex-row">
        <div v-if="gallery.length > 1" class="flex gap-2 overflow-x-auto pb-1 sm:max-h-[520px] sm:flex-col sm:overflow-y-auto sm:overflow-x-visible sm:pb-0 sm:pr-1">
          <button
            v-for="(photo, index) in gallery"
            :key="photo"
            class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border-2 bg-gray-50 transition-colors sm:h-20 sm:w-20"
            :class="image === photo ? 'border-brand' : 'border-gray-100 hover:border-brand/50'"
            type="button"
            :aria-label="`Show photo ${index + 1}`"
            :aria-pressed="image === photo"
            @click="activePhoto = photo"
          >
            <img :src="photo" alt="" class="h-full w-full object-contain" />
          </button>
        </div>
        <div
          class="relative aspect-square min-w-0 flex-1 overflow-hidden rounded-lg bg-gray-50"
          :class="zoom.active ? 'cursor-zoom-out' : 'cursor-zoom-in'"
          @pointermove="onZoomMove"
          @pointerleave="onZoomLeave"
        >
          <img
            :src="image"
            :alt="title"
            class="h-full w-full object-contain transition-transform duration-150 ease-out"
            :style="{ transform: zoom.active ? 'scale(2)' : 'scale(1)', transformOrigin: `${zoom.x}% ${zoom.y}%` }"
          />
        </div>
      </div>
      <div class="flex flex-col">
        <p class="text-xs font-semibold uppercase tracking-wide text-brand">{{ t('detail.eyebrow') }}</p>
        <h1 class="mt-2 text-2xl font-bold text-ink">{{ title }}</h1>
        <p class="mt-2 text-sm text-muted">
          <RouterLink v-if="product.brand?.id" :to="brandRoute(product.brand)" class="font-semibold text-brand">{{ product.brand.name }}</RouterLink>
          <span v-if="product.brand?.id && product.shop_name"> · </span>
          <RouterLink v-if="product.shop_id" :to="shopRoute({ id: product.shop_id, slug: product.shop_slug })" class="hover:text-brand">Sold by {{ product.shop_name }}</RouterLink>
          <span v-else-if="product.shop_name">{{ product.shop_name }}</span>
        </p>
        <div class="prose prose-sm mt-3 max-w-none text-sm leading-6 text-muted" v-html="safeDescription" />
        <div v-for="choice in product.choice_options || []" :key="choice.name" class="mt-4">
          <label class="text-sm font-semibold text-ink">{{ choice.title }}
            <select v-model="selectedOptions[choice.name]" class="mt-1.5 block w-full max-w-xs rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-normal" @change="updateVariant"><option value="">Choose {{ choice.title }}</option><option v-for="option in choice.options" :key="option" :value="option">{{ option }}</option></select>
          </label>
        </div>
        <div v-if="product.colors?.length" class="mt-4"><p class="text-sm font-semibold text-ink">Color</p><div class="mt-2 flex gap-2"><button v-for="color in product.colors" :key="color" class="h-8 w-8 rounded-full border-2" :class="selectedColor === color ? 'border-brand ring-2 ring-brand/20' : 'border-gray-200'" :style="{ backgroundColor: color }" type="button" :aria-label="`Select color ${color}`" @click="selectedColor = color; updateVariant()" /></div></div>
        <p class="mt-5 text-2xl font-extrabold text-brand">{{ variantInfo?.price_string || product.main_price || `${product.currency_symbol || '৳'} ${product.base_discounted_price || product.unit_price || product.price}` }}</p>
        <p class="mt-2 text-sm text-muted">{{ variantInfo?.stock ?? product.current_stock }} in stock · {{ product.rating || 0 }} / 5 ({{ product.rating_count || reviews.length }} reviews)</p>
        <p v-if="cart.error.value" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ cart.error.value }}</p>
        <p v-if="feedback" class="mt-3 rounded-lg bg-brand-tint px-3 py-2 text-sm text-ink" role="status">{{ feedback }}</p>
        <div class="mt-5 flex flex-wrap gap-3">
          <button class="rounded-full bg-brand px-6 py-3 font-semibold text-white transition hover:bg-brand-hover disabled:opacity-60" :disabled="variantLoading || (variantInfo && !variantInfo.stock)" type="button" @click="addProductToCart">{{ variantLoading ? 'Checking option…' : 'Add to cart' }}</button>
          <button class="rounded-full border border-brand px-6 py-3 font-semibold text-brand transition hover:bg-brand-tint" type="button" @click="toggleWishlist">{{ wishlisted ? '♥ Saved' : '♡ Save item' }}</button>
          <button class="rounded-full border border-gray-200 px-6 py-3 text-sm font-semibold text-ink hover:border-brand" type="button" :aria-pressed="compare.has(product.id)" @click="compare.has(product.id) ? compare.remove(product.id) : compare.add(product.id)">{{ compare.has(product.id) ? '✓ In compare' : 'Compare' }}</button>
          <RouterLink v-if="product.seller_id" :to="{ name: 'messages', query: { product: product.id } }" class="rounded-full border border-gray-200 px-6 py-3 text-sm font-semibold text-ink hover:border-brand">Message seller</RouterLink>
        </div>
      </div>
    </div>
    <section class="border-t border-gray-100 p-4 sm:p-6">
      <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-lg font-bold text-ink">Customer reviews <span class="font-normal text-muted">({{ product.rating_count || reviews.length }})</span></h2><RouterLink to="/messages" class="text-sm font-semibold text-brand">Ask the seller</RouterLink></div>
      <form v-if="userId()" class="mt-4 rounded-xl border border-gray-100 bg-gray-50/60 p-4" @submit.prevent="submitReview">
        <p class="text-sm font-semibold text-ink">Your rating</p>
        <StarRating v-model="reviewForm.rating" class="mt-1" label="Your rating" />
        <div class="mt-3 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
          <input v-model.trim="reviewForm.comment" required class="min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm" placeholder="Share your experience" aria-label="Your review" />
          <button class="rounded-lg bg-brand px-4 py-2 text-sm font-bold text-white hover:bg-brand-hover">Submit review</button>
        </div>
      </form>
      <div v-if="reviews.length" class="mt-4 divide-y divide-gray-100"><article v-for="(review, index) in reviews" :key="index" class="py-3"><p class="text-sm font-semibold text-ink">{{ review.user_name }} <span class="ml-2 tracking-tight" :aria-label="`${Math.round(review.rating || 0)} out of 5 stars`"><span class="text-amber-400">{{ '★'.repeat(Math.round(review.rating || 0)) }}</span><span class="text-gray-300">{{ '★'.repeat(5 - Math.round(review.rating || 0)) }}</span></span></p><p class="mt-1 text-sm text-muted">{{ review.comment }}</p><p class="mt-1 text-xs text-gray-400">{{ review.time }}</p></article></div>
      <p v-else class="mt-3 text-sm text-muted">No reviews yet.</p>
    </section>
  </article>
  <section v-if="product && sellerTop.length" class="mt-8" aria-labelledby="seller-top-heading">
    <h2 id="seller-top-heading" class="mb-4 text-xl font-bold text-ink">More from this seller</h2>
    <ProductGrid :products="sellerTop.slice(0, 5)" />
  </section>
  <section v-if="product && related.length" class="mt-8" aria-labelledby="related-heading">
    <h2 id="related-heading" class="mb-4 text-xl font-bold text-ink">Related products</h2>
    <ProductGrid :products="related.slice(0, 10)" />
  </section>
</template>
