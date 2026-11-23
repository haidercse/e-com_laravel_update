import { computed, ref } from 'vue';

// Paged product lists. Laravel's paginated resources return { data, meta };
// unpaged ones return { data } only, which is treated as a single page.
export function usePagedProducts(fetchPage) {
  const products = ref([]);
  const loading = ref(false);
  const loadingMore = ref(false);
  const error = ref('');
  const page = ref(1);
  const lastPage = ref(1);
  const total = ref(0);
  let requestId = 0;

  const hasMore = computed(() => page.value < lastPage.value);

  async function load(reset = true) {
    const current = ++requestId;
    if (reset) {
      page.value = 1;
      products.value = [];
      loading.value = true;
    } else {
      loadingMore.value = true;
    }
    error.value = '';

    try {
      const { data } = await fetchPage(page.value);
      if (current !== requestId) return;
      const list = Array.isArray(data?.data) ? data.data : [];
      products.value = reset ? list : [...products.value, ...list];
      lastPage.value = Number(data?.meta?.last_page || 1);
      total.value = Number(data?.meta?.total ?? products.value.length);
    } catch (problem) {
      if (current !== requestId) return;
      error.value = problem.response?.data?.message || problem.message;
    } finally {
      if (current === requestId) {
        loading.value = false;
        loadingMore.value = false;
      }
    }
  }

  function loadMore() {
    if (!hasMore.value || loadingMore.value) return;
    page.value += 1;
    load(false);
  }

  return { products, loading, loadingMore, error, total, hasMore, load, loadMore };
}

// The API wraps lists as { data: [...] } or { data: { data: [...] } }.
export function listOf(payload) {
  if (Array.isArray(payload?.data?.data)) return payload.data.data;
  if (Array.isArray(payload?.data)) return payload.data;
  return Array.isArray(payload) ? payload : [];
}

/**
 * Link to a product page: /product/<slug> when the API gave a slug, otherwise
 * the id link (cart lines only have product_id), which then switches to the slug.
 */
export function productRoute(product) {
  if (product?.slug) return { name: 'product', params: { slug: product.slug } };
  return { name: 'product-by-id', params: { id: product?.product_id ?? product?.id } };
}

/** /brand/<slug>, or the id link (search suggestions only send the id). */
export function brandRoute(brand) {
  if (brand?.slug) return { name: 'brand-products', params: { slug: brand.slug } };
  return { name: 'brand-by-id', params: { id: brand?.id } };
}

/** /shop/<slug>, or the id link when only the id is known. */
export function shopRoute(shop) {
  if (shop?.slug) return { name: 'shop', params: { slug: shop.slug } };
  return { name: 'shop-by-id', params: { id: shop?.id } };
}

export function errorText(problem, fallback = 'Something went wrong. Please try again.') {
  return problem?.response?.data?.message || problem?.message || fallback;
}
