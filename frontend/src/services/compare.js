import { computed, reactive } from 'vue';

// Product comparison list kept in the browser, like the Blade session-based
// compare page. Stores product ids only; the compare page loads the details.
const STORAGE_KEY = 'ecom_compare';
const MAX_ITEMS = 3;

const state = reactive({ ids: read() });

function read() {
  try {
    const ids = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
    return Array.isArray(ids) ? ids.map(String).slice(0, MAX_ITEMS) : [];
  } catch {
    return [];
  }
}

function save() {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(state.ids));
  } catch {
    // Storage can be unavailable (private mode); the list still works for this visit.
  }
}

function has(productId) {
  return state.ids.includes(String(productId));
}

// Adding a fourth product drops the oldest one, as the Blade version did.
function add(productId) {
  const value = String(productId);
  if (has(value)) return;
  state.ids = [...state.ids, value].slice(-MAX_ITEMS);
  save();
}

function remove(productId) {
  state.ids = state.ids.filter((value) => value !== String(productId));
  save();
}

function reset() {
  state.ids = [];
  save();
}

export function useCompare() {
  return {
    ids: computed(() => state.ids),
    count: computed(() => state.ids.length),
    max: MAX_ITEMS,
    has,
    add,
    remove,
    reset,
  };
}
