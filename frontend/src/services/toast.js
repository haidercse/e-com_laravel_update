import { reactive } from 'vue';

// Small app-wide toast queue (shown by ToastHost in MainLayout). A toast can
// carry one action, e.g. "Undo" or "View".
const state = reactive({ items: [] });
let nextId = 1;

export function showToast(message, { action = null, tone = 'default', duration = 3200 } = {}) {
  const id = nextId++;
  state.items.push({ id, message, action, tone });
  // Keep at most two on screen so they never cover the page on a phone.
  if (state.items.length > 2) state.items.shift();
  window.setTimeout(() => dismissToast(id), duration);
  return id;
}

export function dismissToast(id) {
  const index = state.items.findIndex((item) => item.id === id);
  if (index >= 0) state.items.splice(index, 1);
}

export function useToasts() {
  return state;
}
