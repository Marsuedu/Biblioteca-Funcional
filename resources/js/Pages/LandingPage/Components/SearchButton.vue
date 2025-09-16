<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import { useForm } from '@inertiajs/inertia-vue3';

const searchQuery = ref('');
const form = useForm({ query: searchQuery });

// Live search state
const suggestions = ref([]);
const loading = ref(false);
const showDropdown = ref(false);
let debounceTimer = null;
let currentAbort = null;

const submitSearch = () => {
  // Navega a la página de resultados completos
  form.get(route('book.search'));
};

const fetchSuggestions = async (q) => {
  if (currentAbort) currentAbort.abort();
  currentAbort = new AbortController();
  loading.value = true;
  try {
    const url = '/api/books/live-search';
    const res = await fetch(`${url}?q=${encodeURIComponent(q)}&limit=8`, {
      signal: currentAbort.signal,
      headers: {
        'Accept': 'application/json'
      }
    });
    if (!res.ok) throw new Error('Network error');
    const data = await res.json();
    suggestions.value = data.results || [];
    showDropdown.value = suggestions.value.length > 0;
  } catch (e) {
    if (e.name !== 'AbortError') {
      suggestions.value = [];
      showDropdown.value = false;
    }
  } finally {
    loading.value = false;
  }
};

watch(searchQuery, (q) => {
  if (debounceTimer) clearTimeout(debounceTimer);
  if (!q || q.length < 2) {
    suggestions.value = [];
    showDropdown.value = false;
    return;
  }
  debounceTimer = setTimeout(() => fetchSuggestions(q), 300);
});

const goToBook = (id) => {
  // Redirige al detalle del libro
  window.location.href = route('book.show', { id });
};

const onBlur = () => {
  // Cierra el dropdown ligeramente después para permitir clics
  setTimeout(() => { showDropdown.value = false; }, 150);
};

onBeforeUnmount(() => {
  if (debounceTimer) clearTimeout(debounceTimer);
  if (currentAbort) currentAbort.abort();
});
</script>

<template>
  <div class="relative">
    <label for="Search" class="sr-only"> Search </label>

    <input v-model="searchQuery" type="text" placeholder="Buscar por título o autor..."
      @focus="showDropdown = suggestions.length > 0" @blur="onBlur"
      class="w-full rounded-md border-gray-200 py-2.5 pe-10 shadow-sm sm:text-sm dark:bg-gray-800 dark:border-gray-700 dark:text-gray-100" />

    <span class="absolute inset-y-0 end-0 grid w-10 place-content-center">
      <button @click="submitSearch" type="button" class="text-gray-600 hover:text-gray-700">
        <span class="sr-only">Search</span>

        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
          class="size-4">
          <path stroke-linecap="round" stroke-linejoin="round"
            d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
        </svg>
      </button>
    </span>

    <!-- Dropdown de sugerencias -->
    <div v-if="showDropdown" class="absolute z-50 mt-1 w-full rounded-md border border-gray-200 bg-white shadow-lg dark:bg-gray-800 dark:border-gray-700">
      <div v-if="loading" class="px-3 py-2 text-sm text-gray-500 dark:text-gray-300">Buscando...</div>
      <ul v-else>
        <li v-for="item in suggestions" :key="item.key" @mousedown.prevent @click="goToBook(item.id)"
            class="flex items-center gap-3 px-3 py-2 hover:bg-gray-50 cursor-pointer dark:hover:bg-gray-700">
          <img :src="item.cover" alt="" class="w-8 h-10 object-cover rounded" />
          <div class="min-w-0">
            <p class="text-sm font-medium text-gray-900 truncate dark:text-gray-100">{{ item.title }}</p>
            <p class="text-xs text-gray-600 dark:text-gray-300">{{ item.author }}<span v-if="item.year"> • {{ item.year }}</span></p>
          </div>
        </li>
      </ul>
      <div v-if="!loading && suggestions.length === 0" class="px-3 py-2 text-sm text-gray-500 dark:text-gray-300">Sin resultados</div>
    </div>
  </div>
</template>