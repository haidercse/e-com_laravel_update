<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { resolveAssetUrl } from '../services/api';
import { useCategoryTree } from '../services/categories';

// Desktop sidebar: hovering (or focusing) a category opens a panel with its sub
// categories as headings and their sub-sub categories underneath. On touch
// screens without hover, the first tap opens the panel and a second tap follows
// the link.
const props = defineProps({ limit: { type: Number, default: 12 } });

const router = useRouter();
const { tree, loading, error } = useCategoryTree();
const activeId = ref(null);
let closeTimer;

const roots = computed(() => tree.value.slice(0, props.limit));
const active = computed(() => roots.value.find((category) => category.id === activeId.value) || null);

function open(category) {
  window.clearTimeout(closeTimer);
  activeId.value = category.children.length ? category.id : null;
}

// A short delay lets the pointer travel from the list into the panel.
function scheduleClose() {
  window.clearTimeout(closeTimer);
  closeTimer = window.setTimeout(() => { activeId.value = null; }, 150);
}

function keepOpen() {
  window.clearTimeout(closeTimer);
}

// Touch taps also fire focus and emulated mouse events, so the pointer type
// decides: a mouse hover opens the panel, a touch tap opens it on the first tap.
let pointerType = '';

function onPointerEnter(event, category) {
  if (event.pointerType === 'mouse') open(category);
}

function onFocus(category) {
  if (!pointerType) open(category); // keyboard focus
}

function onClick(event, category) {
  const touch = pointerType && pointerType !== 'mouse';
  pointerType = '';
  // Let the browser handle ctrl/cmd/shift/middle clicks (open in new tab).
  if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
  event.preventDefault();
  if (touch && category.children.length && activeId.value !== category.id) {
    open(category);
    return;
  }
  go(category);
}

function go(category) {
  activeId.value = null;
  router.push({ name: 'category', params: { slug: category.slug } });
}

// Close when the user taps or clicks anywhere outside the menu.
const root = ref(null);
function onOutside(event) {
  if (activeId.value && root.value && !root.value.contains(event.target)) activeId.value = null;
}
onMounted(() => document.addEventListener('pointerdown', onOutside));

onBeforeUnmount(() => {
  window.clearTimeout(closeTimer);
  document.removeEventListener('pointerdown', onOutside);
});
</script>

<template>
  <div ref="root" class="relative" @pointerleave="$event.pointerType === 'mouse' && scheduleClose()" @keydown.esc="activeId = null">
    <p v-if="error" class="p-4 text-xs text-red-700" role="alert">{{ error }}</p>
    <ul v-else class="p-2" role="menu">
      <template v-if="loading && !roots.length">
        <li v-for="n in 8" :key="n" class="mx-3 my-3 h-4 animate-pulse rounded bg-gray-100" />
      </template>
      <li v-for="category in roots" :key="category.id" role="none">
        <!-- A plain link: RouterLink would navigate before onClick can keep a
             touch tap on the page to open the panel instead. -->
        <a
          :href="router.resolve({ name: 'category', params: { slug: category.slug } }).href"
          class="group flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm transition-colors"
          :class="activeId === category.id ? 'bg-brand-tint text-brand' : 'text-muted hover:bg-brand-tint hover:text-brand'"
          role="menuitem"
          :aria-haspopup="category.children.length ? 'true' : undefined"
          :aria-expanded="category.children.length ? String(activeId === category.id) : undefined"
          @pointerdown="pointerType = $event.pointerType"
          @pointerenter="onPointerEnter($event, category)"
          @focus="onFocus(category)"
          @click="onClick($event, category)"
        >
          <img v-if="category.icon" :src="resolveAssetUrl(category.icon)" alt="" class="h-5 w-5 shrink-0 rounded object-cover" loading="lazy" />
          <span class="min-w-0 flex-1 truncate">{{ category.name }}</span>
          <span v-if="category.children.length" class="text-gray-300 transition-transform group-hover:translate-x-0.5 group-hover:text-brand" aria-hidden="true">›</span>
        </a>
      </li>
    </ul>

    <Transition name="flyout">
      <div
        v-if="active"
        class="absolute left-full top-0 z-40 ml-2 w-[min(640px,calc(100vw-320px))] rounded-xl border border-gray-100 bg-white p-5 shadow-2xl"
        role="menu"
        :aria-label="active.name"
        @pointerenter="keepOpen"
      >
        <div class="mb-4 flex items-center justify-between gap-3 border-b border-gray-100 pb-3">
          <h3 class="font-bold text-ink">{{ active.name }}</h3>
          <button class="text-xs font-semibold text-brand hover:text-brand-hover" type="button" @click="go(active)">View all →</button>
        </div>
        <div class="grid grid-cols-2 gap-x-6 gap-y-5 lg:grid-cols-3">
          <div v-for="child in active.children" :key="child.id">
            <RouterLink
              :to="{ name: 'category', params: { slug: child.slug } }"
              class="flex items-center gap-2 text-sm font-semibold text-ink hover:text-brand"
              role="menuitem"
              @click="activeId = null"
            >
              <img v-if="child.icon" :src="resolveAssetUrl(child.icon)" alt="" class="h-6 w-6 rounded object-cover" loading="lazy" />
              {{ child.name }}
            </RouterLink>
            <ul v-if="child.children.length" class="mt-2 space-y-1.5 border-l border-gray-100 pl-3">
              <li v-for="grandchild in child.children" :key="grandchild.id">
                <RouterLink
                  :to="{ name: 'category', params: { slug: grandchild.slug } }"
                  class="text-xs text-muted hover:text-brand"
                  role="menuitem"
                  @click="activeId = null"
                >{{ grandchild.name }}</RouterLink>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.flyout-enter-active,
.flyout-leave-active {
  transition: opacity 120ms ease, transform 120ms ease;
}

.flyout-enter-from,
.flyout-leave-to {
  opacity: 0;
  transform: translateX(-4px);
}
</style>
