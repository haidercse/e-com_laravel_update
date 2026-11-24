import { computed, reactive } from 'vue';
import api from './api';

const state = reactive({
  items: [],
  loading: false,
  error: '',
  hasLoaded: false,
  pendingCount: 0,
});

function getUserId() {
  return localStorage.getItem('ecom_user_id');
}

function flattenCart(payload) {
  if (!Array.isArray(payload)) {
    throw new Error('The cart API response was not a list.');
  }

  return payload.flatMap((shop) => shop.cart_items || []);
}

function messageFrom(error) {
  return error.response?.data?.message || error.message || 'The cart request failed.';
}

async function refresh() {
  const userId = getUserId();
  state.error = '';

  if (!userId) {
    state.items = [];
    state.pendingCount = 0;
    state.hasLoaded = true;
    state.loading = false;
    return;
  }

  state.loading = !state.hasLoaded;

  try {
    const response = await api.post(`/carts/${encodeURIComponent(userId)}`);
    state.items = flattenCart(response.data);
    state.pendingCount = 0;
    state.hasLoaded = true;
  } catch (error) {
    state.error = messageFrom(error);
    throw error;
  } finally {
    state.loading = false;
  }
}

async function add(product, quantity = 1) {
  const userId = getUserId();
  const requestedQuantity = Number(quantity);

  if (!userId) {
    state.error = 'Sign in to add items to your cart.';
    return;
  }

  // A product with size/colour options needs its variant from the product page.
  if (product.variant_product && !product.variation) {
    state.error = `Choose the options for "${product.name || 'this product'}" on its product page first.`;
    return;
  }

  if (!Number.isInteger(requestedQuantity) || requestedQuantity < 1) {
    state.error = 'Enter a valid quantity.';
    return;
  }

  state.error = '';
  state.pendingCount += requestedQuantity;

  try {
    const response = await api.post('/carts/add', {
      id: product.id,
      user_id: userId,
      quantity: requestedQuantity,
      variant: product.variation || '',
    });

    if (!response.data?.result) {
      throw new Error(response.data?.message || 'The product could not be added.');
    }

    refresh().catch((error) => {
      state.error = messageFrom(error);
    });
  } catch (error) {
    state.pendingCount = Math.max(0, state.pendingCount - requestedQuantity);
    state.error = messageFrom(error);
  }
}

async function setQuantity(item, quantity) {
  if (quantity < 1) {
    await remove(item.id);
    return;
  }

  const previousQuantity = Number(item.quantity);
  item.quantity = quantity;
  state.error = '';

  try {
    const response = await api.post('/carts/change-quantity', {
      id: item.id,
      quantity,
    });

    if (!response.data?.result) {
      throw new Error(response.data?.message || 'The cart could not be updated.');
    }

    refresh().catch((error) => {
      state.error = messageFrom(error);
    });
  } catch (error) {
    item.quantity = previousQuantity;
    state.error = messageFrom(error);
  }
}

async function remove(itemId) {
  const index = state.items.findIndex((item) => item.id === itemId);
  if (index < 0) return;

  const [removedItem] = state.items.splice(index, 1);
  state.error = '';

  try {
    const response = await api.delete(`/carts/${itemId}`);

    if (!response.data?.result) {
      throw new Error(response.data?.message || 'The item could not be removed.');
    }

    refresh().catch((error) => {
      state.error = messageFrom(error);
    });
  } catch (error) {
    if (removedItem) {
      state.items.splice(Math.min(index, state.items.length), 0, removedItem);
    }
    state.error = messageFrom(error);
  }
}

export function useCart() {
  return {
    items: computed(() => state.items),
    count: computed(() =>
      state.items.reduce((total, item) => total + Number(item.quantity || 0), 0) + state.pendingCount,
    ),
    subtotal: computed(() =>
      state.items.reduce(
        (total, item) => total + Number(item.price || 0) * Number(item.quantity || 0),
        0,
      ),
    ),
    loading: computed(() => state.loading),
    error: computed(() => state.error),
    refresh,
    add,
    setQuantity,
    remove,
  };
}
