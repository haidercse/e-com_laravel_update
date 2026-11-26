import { computed, reactive, watch } from 'vue';
import { useAuth } from './auth';
import { customerApi } from './endpoints';
import { showToast } from './toast';

// Shared wishlist for the signed-in customer: product cards, the product page,
// the header badge and /wishlist all read this one state. Saving and removing
// update the screen immediately and roll back if the server refuses.
const state = reactive({
  items: [],          // [{ id: wishlist row id, product: {...} }]
  loading: false,
  loaded: false,
  error: '',
  pending: new Set(), // product ids with a request in flight
});

const auth = useAuth();
const userId = () => auth.user.value?.id || localStorage.getItem('ecom_user_id');
const productIds = computed(() => new Set(state.items.map((item) => String(item.product?.id))));

// The router is imported lazily: it imports the views, which import this file.
async function navigate(to) {
  const { default: router } = await import('../router');
  router.push(to);
}

async function load() {
  if (!userId()) {
    state.items = [];
    state.loaded = true;
    return;
  }
  state.loading = !state.loaded;
  state.error = '';
  try {
    const { data } = await customerApi.wishlist(userId());
    state.items = Array.isArray(data?.data) ? data.data : [];
    state.loaded = true;
  } catch (problem) {
    state.error = problem.response?.data?.message || problem.message;
  } finally {
    state.loading = false;
  }
}

function has(productId) {
  return productIds.value.has(String(productId));
}

function vibrate() {
  try { navigator.vibrate?.(12); } catch { /* not supported */ }
}

// Requests in flight per product, so "Undo" can wait for the removal to finish
// before saving again (otherwise the late removal would undo the undo).
const inflight = new Map();

async function save(product, { silent = false } = {}) {
  const key = String(product.id);
  const placeholder = { id: null, product: { ...product } };
  state.items = [placeholder, ...state.items];
  state.pending.add(key);
  vibrate();
  // Feedback right away; the server confirms in the background.
  if (!silent) {
    showToast('Saved to your wishlist', { tone: 'saved', action: { label: 'View', run: () => navigate({ name: 'wishlist' }) } });
  }
  try {
    const { data } = await customerApi.addWishlistProduct({ product_id: product.id, user_id: userId() });
    placeholder.id = data?.wishlist_id || null;
    // Fetch the full row (prices, stock) for the wishlist page.
    load();
  } catch (problem) {
    state.items = state.items.filter((item) => item !== placeholder);
    showToast(problem.response?.data?.message || 'Could not save this item. Please try again.', { tone: 'error' });
  } finally {
    state.pending.delete(key);
  }
}

async function remove(productId) {
  const key = String(productId);
  const removed = state.items.find((item) => String(item.product?.id) === key);
  if (!removed) return;
  state.items = state.items.filter((item) => item !== removed);
  state.pending.add(key);
  const request = customerApi.removeWishlistProduct({ product_id: productId, user_id: userId() });
  inflight.set(key, request);
  showToast('Removed from your wishlist', {
    action: {
      label: 'Undo',
      run: async () => {
        await inflight.get(key)?.catch(() => {});
        if (!has(productId)) save(removed.product, { silent: true });
      },
    },
  });
  try {
    await request;
  } catch (problem) {
    state.items = [removed, ...state.items];
    showToast(problem.response?.data?.message || 'Could not remove this item. Please try again.', { tone: 'error' });
  } finally {
    state.pending.delete(key);
    if (inflight.get(key) === request) inflight.delete(key);
  }
}

function toggle(product) {
  if (!product?.id || state.pending.has(String(product.id))) return;
  if (!userId()) {
    showToast('Sign in to save items to your wishlist', { action: { label: 'Sign in', run: () => navigate({ name: 'account' }) } });
    return;
  }
  return has(product.id) ? remove(product.id) : save(product);
}

// Load on sign-in, clear on sign-out.
watch(() => auth.user.value?.id, (id) => {
  state.loaded = false;
  if (id) load();
  else state.items = [];
}, { immediate: true });

export function useWishlist() {
  return {
    items: computed(() => state.items),
    count: computed(() => state.items.length),
    loading: computed(() => state.loading),
    loaded: computed(() => state.loaded),
    error: computed(() => state.error),
    has,
    isPending: (productId) => state.pending.has(String(productId)),
    toggle,
    remove,
    reload: load,
  };
}
