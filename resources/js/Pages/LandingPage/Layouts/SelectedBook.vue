<script setup>
import { AkHeart, BsBookmarkPlus } from '@kalimahapps/vue-icons';
import PrimaryButton from '../Components/PrimaryButton.vue';
import SecondaryButton from '../Components/SecondaryButton.vue';
import IconButton from '../Components/IconButton.vue';
import Header from './Header.vue';
import Footer from './Footer.vue';
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
  book: Object
});

// --- Reviews state ---
const workId = computed(() => (props.book?.key || '').replace('/works/', ''));
const summary = ref({ average: null, count: 0, recent: [], userReview: null });
const stars = ref(0);
const comment = ref('');
const saving = ref(false);
const page = usePage();
const canReview = computed(() => !!page.props.auth?.user);

const starClasses = (i) => (
  i <= stars.value
    ? 'text-yellow-500'
    : 'text-gray-300 dark:text-gray-600'
);

const loadSummary = async () => {
  if (!workId.value) return;
  try {
    const { data } = await axios.get(`/books/${workId.value}/reviews`);
    summary.value = data;
    if (data.userReview) {
      stars.value = data.userReview.rating;
      comment.value = data.userReview.comment || '';
    }
  } catch (e) {
    // ignore
  }
};

const submitReview = async () => {
  if (!workId.value || stars.value < 1 || stars.value > 5) return;
  saving.value = true;
  try {
    const { data } = await axios.post(`/books/${workId.value}/reviews`, {
      rating: stars.value,
      comment: comment.value || null,
    });
    summary.value.average = data.average;
    summary.value.count = data.count;
    summary.value.userReview = data.review;
  } catch (e) {
    // TODO: mostrar error si es necesario
  } finally {
    saving.value = false;
    // Recargar recientes
    loadSummary();
  }
};

onMounted(loadSummary);
</script>

<template>
  <!-- Menu -->
  <Header />

  <section class="dark:bg-color-dark dark:text-color-txt-dark bg-color-main text-color-txt p-pdg-mobile md:p-pdg-desk">
    <h1 class="text-xl md:text-4xl font-bold mb-4">{{ book.title }}</h1>

    <div class="flex-row md:flex px-10">
      <!-- Tabla -->
      <dl class="divide-gray-100 text-sm">

        <picture class="pr-5 w-full h-full">
          <img :src="book.covers ? `https://covers.openlibrary.org/b/id/${book.covers[0]}-L.jpg` : '/default-cover.jpg'"
            alt="Portada del libro" class="w-48 h-64 md:w-[230px] md:h-[300px]" />
        </picture>

        <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3 sm:gap-4">
          <dt class="font-semibold text-base"> Autor: </dt>
          <dd class="sm:col-span-2"> {{ book.authors[0]?.name || 'Autor no disponible' }} </dd>
        </div>

        <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3 sm:gap-4">
          <dt class="font-semibold text-base">
            Año de publicación:
          </dt>
          <dd class="sm:col-span-2">
            {{ book.first_publish_date || 'No disponible' }}
          </dd>
        </div>

        <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3 sm:gap-4">
          <dt class="font-semibold text-base">Descripción:</dt>
          <dd class="sm:col-span-2">{{ book.description || ' Descripción No disponible' }}</dd>
        </div>
      </dl>
    </div>

    <!-- Botones -->
    <div class="flex px-10 md:py-3 gap-4">
      <PrimaryButton :href="route('prestamos.create', { id: book.key.replace('/works/', '').replace(/\D/g, '') })" > Prestamo </PrimaryButton>
      <SecondaryButton :href="route('reservas.create', { id: book.key.replace('/works/', '').replace(/\D/g, '') })" > Reservar </SecondaryButton>
      <IconButton> <BsBookmarkPlus/> </IconButton>
      <IconButton> <AkHeart/> </IconButton>
    </div>

    <!-- Reseñas -->
    <div class="px-10 mt-6 max-w-3xl">
      <h2 class="text-lg font-semibold mb-2">Reseñas</h2>

      <!-- Resumen -->
      <div class="flex items-center gap-3 mb-4">
        <div class="flex items-center">
          <svg v-for="i in 5" :key="i" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
               :class="i <= Math.round(summary.average || 0) ? 'text-yellow-500' : 'text-gray-300 dark:text-gray-600'" class="w-5 h-5">
            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.802 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.802-2.034a1 1 0 00-1.176 0l-2.802 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
          </svg>
        </div>
        <div class="text-sm text-gray-600 dark:text-gray-300">
          <span v-if="summary.average !== null">{{ summary.average.toFixed(1) }} / 5</span>
          <span v-else>Sin calificaciones</span>
          · {{ summary.count }} reseña<span v-if="summary.count !== 1">s</span>
        </div>
      </div>

      <!-- Formulario de reseña (solo autenticado) -->
      <div v-if="canReview" class="mb-6 p-4 rounded-md border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
        <div class="mb-2 text-sm font-medium">Tu calificación</div>
        <div class="flex items-center gap-2 mb-3">
          <button v-for="i in 5" :key="i" type="button" @click="stars = i"
                  :aria-label="`Calificar ${i}`"
                  class="focus:outline-none">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-7 h-7" :class="starClasses(i)">
              <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.802 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.802-2.034a1 1 0 00-1.176 0l-2.802 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
            </svg>
          </button>
        </div>

        <label class="block text-sm mb-1">Comentario (opcional)</label>
        <textarea v-model="comment" rows="3"
                  class="w-full rounded-md border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"></textarea>

        <div class="mt-3">
          <button @click="submitReview" :disabled="saving || stars < 1"
                  class="rounded-md bg-color-btn px-4 py-2 text-white disabled:opacity-60">
            {{ saving ? 'Guardando...' : (summary.userReview ? 'Actualizar reseña' : 'Enviar reseña') }}
          </button>
        </div>
      </div>

      <!-- Reseñas recientes -->
      <div v-if="summary.recent?.length" class="space-y-3">
        <article v-for="r in summary.recent" :key="r.id" class="p-3 rounded-md border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
          <div class="flex items-center justify-between">
            <div class="text-sm font-medium">{{ r.user?.name || 'Usuario' }}</div>
            <div class="flex items-center">
              <svg v-for="i in 5" :key="i" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                   :class="i <= r.rating ? 'text-yellow-500' : 'text-gray-300 dark:text-gray-600'" class="w-4 h-4">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.802 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.802-2.034a1 1 0 00-1.176 0l-2.802 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
              </svg>
            </div>
          </div>
          <p v-if="r.comment" class="mt-2 text-sm text-gray-700 dark:text-gray-200">{{ r.comment }}</p>
          <div class="mt-1 text-xs text-gray-500">{{ new Date(r.created_at).toLocaleDateString() }}</div>
        </article>
      </div>
      <div v-else class="text-sm text-gray-600 dark:text-gray-300">Sé el primero en reseñar este libro.</div>
    </div>

  </section>

  <!-- Footer -->
  <Footer />

</template>
