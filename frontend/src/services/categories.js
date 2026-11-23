import { computed, reactive } from 'vue';
import { catalogApi } from './endpoints';

// Category > sub > sub-sub tree, fetched once and shared by the sidebar flyout
// and the mobile menu.
const state = reactive({ tree: [], loading: false, loaded: false, error: '' });
let request = null;

function load() {
  if (state.loaded || request) return request;
  state.loading = true;
  request = catalogApi.categoryTree()
    .then(({ data }) => {
      state.tree = Array.isArray(data?.data) ? data.data : [];
      state.loaded = true;
    })
    .catch((problem) => {
      state.error = problem.response?.data?.message || problem.message;
    })
    .finally(() => {
      state.loading = false;
      request = null;
    });
  return request;
}

/** Finds a category anywhere in the tree by id (old URLs) and returns it, or null. */
export async function findCategoryById(id) {
  await load();
  const search = (nodes) => {
    for (const node of nodes) {
      if (String(node.id) === String(id)) return node;
      const found = search(node.children || []);
      if (found) return found;
    }
    return null;
  };
  return search(state.tree);
}

export function useCategoryTree() {
  load();
  return {
    tree: computed(() => state.tree),
    loading: computed(() => state.loading),
    error: computed(() => state.error),
    reload: () => { state.loaded = false; return load(); },
  };
}
