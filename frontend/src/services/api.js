import axios from 'axios';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api/v2',
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
});

// When Laravel serves the built app (same origin), Sanctum treats API calls as
// stateful and checks CSRF on POST/PUT/DELETE. The Blade shell
// (frontend/vue-storefront.blade.php) renders the token in a meta tag.
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('ecom_access_token');

  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }

  if (csrfToken) {
    config.headers['X-CSRF-TOKEN'] = csrfToken;
  }

  return config;
});

export function extractList(payload) {
  const candidates = [
    payload,
    payload?.data,
    payload?.products,
    payload?.categories,
    payload?.data?.data,
    payload?.data?.products,
    payload?.data?.categories,
  ];

  const list = candidates.find(Array.isArray);

  if (!list) {
    throw new Error('The API response did not contain a product or category list.');
  }

  return list;
}

export function resolveAssetUrl(value) {
  const path = String(value || '').trim();

  if (!path || /^(https?:|data:|\/)/i.test(path)) {
    return path;
  }

  return `/${path.replace(/^\.?\//, '')}`;
}

export default api;
