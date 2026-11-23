<script setup>
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { resolveAssetUrl } from '../services/api';
import { useCategoryTree } from '../services/categories';

// Mobile menu: tap a category to open its sub categories, and a sub category
// to open its sub-sub categories. Each level also offers "All <name>".
defineEmits(['navigate']);

const { tree, loading, error } = useCategoryTree();
const openRoot = ref(null);
const openChild = ref(null);

function toggleRoot(id) {
  openRoot.value = openRoot.value === id ? null : id;
  openChild.value = null;
}

function toggleChild(id) {
  openChild.value = openChild.value === id ? null : id;
}
</script>

<template>
  <div>
    <p v-if="error" class="px-3 py-2 text-xs text-red-700" role="alert">{{ error }}</p>
    <template v-if="loading && !tree.length">
      <div v-for="n in 6" :key="n" class="mx-3 my-3 h-4 animate-pulse rounded bg-gray-100" />
    </template>
    <ul>
      <li v-for="category in tree" :key="category.id" class="border-b border-gray-50 last:border-0">
        <div class="flex items-center">
          <RouterLink
            v-if="!category.children.length"
            :to="{ name: 'category', params: { slug: category.slug } }"
            class="flex flex-1 items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-ink hover:bg-brand-tint"
            @click="$emit('navigate')"
          >
            <img v-if="category.icon" :src="resolveAssetUrl(category.icon)" alt="" class="h-6 w-6 rounded object-cover" />
            {{ category.name }}
          </RouterLink>
          <button
            v-else
            class="flex flex-1 items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm text-ink hover:bg-brand-tint"
            :class="openRoot === category.id ? 'font-semibold text-brand' : ''"
            type="button"
            :aria-expanded="openRoot === category.id"
            @click="toggleRoot(category.id)"
          >
            <img v-if="category.icon" :src="resolveAssetUrl(category.icon)" alt="" class="h-6 w-6 rounded object-cover" />
            <span class="flex-1">{{ category.name }}</span>
            <span class="text-gray-400 transition-transform" :class="openRoot === category.id ? 'rotate-90' : ''" aria-hidden="true">›</span>
          </button>
        </div>

        <ul v-if="openRoot === category.id" class="mb-2 ml-6 border-l border-brand/20 pl-2">
          <li>
            <RouterLink :to="{ name: 'category', params: { slug: category.slug } }" class="block rounded-lg px-3 py-2 text-xs font-semibold text-brand" @click="$emit('navigate')">All {{ category.name }}</RouterLink>
          </li>
          <li v-for="child in category.children" :key="child.id">
            <RouterLink
              v-if="!child.children.length"
              :to="{ name: 'category', params: { slug: child.slug } }"
              class="block rounded-lg px-3 py-2 text-sm text-muted hover:bg-brand-tint hover:text-brand"
              @click="$emit('navigate')"
            >{{ child.name }}</RouterLink>
            <template v-else>
              <button
                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm text-muted hover:bg-brand-tint hover:text-brand"
                :class="openChild === child.id ? 'font-semibold text-ink' : ''"
                type="button"
                :aria-expanded="openChild === child.id"
                @click="toggleChild(child.id)"
              >
                {{ child.name }}
                <span class="text-gray-400 transition-transform" :class="openChild === child.id ? 'rotate-90' : ''" aria-hidden="true">›</span>
              </button>
              <ul v-if="openChild === child.id" class="ml-3 border-l border-gray-100 pl-2">
                <li>
                  <RouterLink :to="{ name: 'category', params: { slug: child.slug } }" class="block px-3 py-1.5 text-xs font-semibold text-brand" @click="$emit('navigate')">All {{ child.name }}</RouterLink>
                </li>
                <li v-for="grandchild in child.children" :key="grandchild.id">
                  <RouterLink :to="{ name: 'category', params: { slug: grandchild.slug } }" class="block px-3 py-1.5 text-xs text-muted hover:text-brand" @click="$emit('navigate')">{{ grandchild.name }}</RouterLink>
                </li>
              </ul>
            </template>
          </li>
        </ul>
      </li>
    </ul>
  </div>
</template>
