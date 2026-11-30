<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import EventCard from '@/components/events/EventCard.vue'
import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { categoryOptions, normalizeCategory } from '@/utils/categories'

const route = useRoute()
const router = useRouter()

const PAGE_SIZE = 9
const MAX_PAGES = 50

const sortOptions = [
  { value: 'soonest', label: 'Paling cepat' },
  { value: 'price-asc', label: 'Harga terendah' },
  { value: 'price-desc', label: 'Harga tertinggi' },
  { value: 'title', label: 'Nama A-Z' },
]

const events = ref([])
const loading = ref(false)
const error = ref(null)
const currentPage = ref(readPage())
const resultsRef = ref(null)

const categories = categoryOptions()

function readPage() {
  const value = Number(route.query.page)

  return Number.isInteger(value) && value > 0 ? value : 1
}

function readSort(value) {
  return sortOptions.some((option) => option.value === value) ? value : 'soonest'
}

function queryFilters() {
  return {
    search: typeof route.query.search === 'string' ? route.query.search : '',
    category: typeof route.query.category === 'string' ? route.query.category : '',
    sort: readSort(typeof route.query.sort === 'string' ? route.query.sort : 'soonest'),
  }
}

const filters = ref(queryFilters())

const hasFilters = computed(
  () =>
    Boolean(filters.value.search) ||
    Boolean(filters.value.category) ||
    filters.value.sort !== 'soonest',
)

const filteredEvents = computed(() => {
  const category = filters.value.category
  const list = category
    ? events.value.filter((event) => normalizeCategory(event.category) === category)
    : [...events.value]

  return list.sort((left, right) => {
    if (filters.value.sort === 'price-asc') {
      return Number(left.ticket_price) - Number(right.ticket_price)
    }

    if (filters.value.sort === 'price-desc') {
      return Number(right.ticket_price) - Number(left.ticket_price)
    }

    if (filters.value.sort === 'title') {
      return String(left.title).localeCompare(String(right.title), 'id')
    }

    const leftStart = new Date(left.event_start).getTime() || Number.MAX_SAFE_INTEGER
    const rightStart = new Date(right.event_start).getTime() || Number.MAX_SAFE_INTEGER

    return leftStart - rightStart
  })
})

const totalPages = computed(() =>
  Math.max(1, Math.ceil(filteredEvents.value.length / PAGE_SIZE)),
)

const pageEvents = computed(() => {
  const start = (currentPage.value - 1) * PAGE_SIZE

  return filteredEvents.value.slice(start, start + PAGE_SIZE)
})

const resultLabel = computed(() => {
  if (loading.value) {
    return 'Memuat event…'
  }

  if (error.value) {
    return 'Event gagal dimuat.'
  }

  const total = filteredEvents.value.length

  if (!total) {
    return 'Tidak ada event yang cocok.'
  }

  if (totalPages.value > 1) {
    const start = (currentPage.value - 1) * PAGE_SIZE + 1
    const end = Math.min(total, currentPage.value * PAGE_SIZE)

    return `Menampilkan ${start}-${end} dari ${total} event`
  }

  return `${total} event ditemukan`
})

async function fetchEvents(search) {
  const collected = []
  let pageNumber = 1

  while (pageNumber <= MAX_PAGES) {
    const { data } = await api.get('/events', {
      params: {
        ...(search ? { search } : {}),
        page: pageNumber,
      },
    })

    const batch = Array.isArray(data.data) ? data.data : []
    collected.push(...batch)

    const lastPage = Number(data.meta?.last_page ?? 1)

    if (!batch.length || pageNumber >= lastPage) {
      break
    }

    pageNumber += 1
  }

  return collected
}

async function load() {
  loading.value = true
  error.value = null

  try {
    events.value = await fetchEvents(filters.value.search.trim())
  } catch (err) {
    events.value = []
    error.value = err.response?.data?.message ?? 'Gagal memuat event.'
  } finally {
    loading.value = false
  }
}

watch(totalPages, (value) => {
  if (currentPage.value > value) {
    currentPage.value = value
  }
})

function applyFilters() {
  const next = {
    search: filters.value.search.trim(),
    category: filters.value.category,
    sort: readSort(filters.value.sort),
  }

  const unchanged =
    (route.query.search ?? '') === next.search &&
    (route.query.category ?? '') === next.category &&
    readSort(typeof route.query.sort === 'string' ? route.query.sort : 'soonest') === next.sort

  if (unchanged) {
    currentPage.value = 1

    if (route.query.page) {
      router.replace({
        name: 'events',
        query: { ...route.query, page: undefined },
      })
    }

    load()
    return
  }

  const query = {}

  if (next.search) {
    query.search = next.search
  }

  if (next.category) {
    query.category = next.category
  }

  if (next.sort !== 'soonest') {
    query.sort = next.sort
  }

  router.push({ name: 'events', query })
}

function resetFilters() {
  filters.value = { search: '', category: '', sort: 'soonest' }
  router.push({ name: 'events' })
}

function goToPage(target) {
  const next = Math.min(Math.max(1, target), totalPages.value)

  if (next === currentPage.value) {
    return
  }

  currentPage.value = next

  router.replace({
    name: 'events',
    query: { ...route.query, page: next > 1 ? String(next) : undefined },
  })

  nextTick(() => {
    resultsRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  })
}

watch(
  () => [route.query.search, route.query.category, route.query.sort],
  () => {
    filters.value = queryFilters()
    currentPage.value = 1
    load()
  },
)

watch(
  () => route.query.page,
  () => {
    currentPage.value = readPage()
  },
)

onMounted(load)
</script>

<template>
  <section ref="resultsRef" class="events-page" aria-labelledby="events-title">
    <header class="events-head">
      <p class="eyebrow">Jelajahi</p>
      <h1 id="events-title" class="events-head__title">Event kampus</h1>
      <p class="events-head__lead">
        Temukan seminar, workshop, kompetisi, dan konser yang sedang dibuka di kampusmu.
        Gunakan pencarian, kategori, dan urutan yang paling membantu.
      </p>
    </header>

    <form class="filters" role="search" @submit.prevent="applyFilters">
      <div class="filters__field">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
          <circle cx="11" cy="11" r="6.5" />
          <path d="m16 16 4 4" />
        </svg>
        <label class="sr-only" for="events-search">Cari event atau lokasi</label>
        <input
          id="events-search"
          v-model.trim="filters.search"
          type="search"
          name="search"
          placeholder="Cari event atau lokasi…"
          autocomplete="off"
        />
      </div>

      <div class="filters__select">
        <label class="sr-only" for="events-category">Kategori event</label>
        <select id="events-category" v-model="filters.category" name="category">
          <option value="">Semua kategori</option>
          <option v-for="item in categories" :key="item.value" :value="item.value">
            {{ item.label }}
          </option>
        </select>
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
          <path d="m6 9 6 6 6-6" />
        </svg>
      </div>

      <div class="filters__select filters__select--sort">
        <label class="sr-only" for="events-sort">Urutkan event</label>
        <select id="events-sort" v-model="filters.sort" name="sort">
          <option v-for="option in sortOptions" :key="option.value" :value="option.value">
            {{ option.label }}
          </option>
        </select>
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
          <path d="m6 9 6 6 6-6" />
        </svg>
      </div>

      <AppButton type="submit" class="filters__submit">Terapkan</AppButton>

      <button v-if="hasFilters" type="button" class="filters__reset" @click="resetFilters">
        Reset
      </button>
    </form>

    <p class="results" role="status" aria-live="polite">{{ resultLabel }}</p>

    <div v-if="loading" class="events-grid" aria-hidden="true">
      <div v-for="n in 6" :key="n" class="skeleton-card">
        <AppSkeleton height="118px" radius="0" />
        <div class="skeleton-card__body">
          <AppSkeleton width="40%" height="11px" />
          <AppSkeleton width="92%" height="20px" />
          <AppSkeleton width="70%" height="11px" />
          <AppSkeleton width="55%" height="11px" />
        </div>
      </div>
    </div>

    <AppAlert v-else-if="error" variant="error" title="Event belum bisa dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <AppEmptyState
      v-else-if="!filteredEvents.length"
      :title="hasFilters ? 'Belum ada event yang cocok' : 'Belum ada event yang dipublikasikan'"
      :description="
        hasFilters
          ? 'Coba kata kunci lain, ganti kategori, ubah urutan, atau reset filter untuk melihat semua event.'
          : 'Event baru akan muncul di sini setelah diterbitkan oleh pengelola.'
      "
    >
      <template #actions>
        <AppButton v-if="hasFilters" variant="secondary" @click="resetFilters">Reset filter</AppButton>
        <AppButton v-else :to="{ name: 'home' }">Kembali ke beranda</AppButton>
      </template>
    </AppEmptyState>

    <template v-else>
      <div class="events-grid">
        <EventCard v-for="event in pageEvents" :key="event.id" :event="event" />
      </div>

      <nav v-if="totalPages > 1" class="pagination" aria-label="Navigasi halaman event">
        <AppButton
          size="sm"
          variant="secondary"
          :disabled="currentPage === 1"
          @click="goToPage(currentPage - 1)"
        >
          Sebelumnya
        </AppButton>

        <ol class="pagination__pages">
          <li v-for="pageNumber in totalPages" :key="pageNumber">
            <button
              type="button"
              class="pagination__page"
              :class="{ 'is-active': pageNumber === currentPage }"
              :aria-current="pageNumber === currentPage ? 'page' : undefined"
              :aria-label="`Halaman ${pageNumber}`"
              @click="goToPage(pageNumber)"
            >
              {{ pageNumber }}
            </button>
          </li>
        </ol>

        <AppButton
          size="sm"
          variant="secondary"
          :disabled="currentPage === totalPages"
          @click="goToPage(currentPage + 1)"
        >
          Berikutnya
        </AppButton>
      </nav>
    </template>
  </section>
</template>

<style scoped>
.events-page {
  width: 100%;
  scroll-margin-top: 6rem;
}

.events-head {
  max-width: 42rem;
  margin-bottom: 1.5rem;
}

.events-head__title {
  margin: 0;
  font-size: clamp(1.85rem, 3.6vw, 2.5rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.1;
}

.events-head__lead {
  margin: 0.5rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.65;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.35rem;
  padding: 0.45rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
  transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
}

.filters:focus-within {
  border-color: var(--brand-300);
  box-shadow: 0 0 0 4px rgb(20 184 166 / 12%);
}

.filters__field {
  display: flex;
  flex: 1 1 15rem;
  min-width: 0;
  align-items: center;
  gap: 0.55rem;
  padding: 0 0.6rem;
  color: var(--muted);
}

.filters__field input {
  width: 100%;
  min-height: 44px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: var(--text-sm);
  outline: none;
}

.filters__field input::placeholder {
  color: #94a3b8;
}

.filters__field input::-webkit-search-cancel-button {
  display: none;
}

.filters__select {
  position: relative;
  display: flex;
  flex: 0 1 10.5rem;
  align-items: center;
  border-left: 1px solid var(--border);
}

.filters__select--sort {
  flex-basis: 9rem;
}

.filters__select select {
  width: 100%;
  min-height: 44px;
  padding: 0 2rem 0 0.9rem;
  border: 0;
  background: transparent;
  color: var(--text-soft);
  font: inherit;
  font-size: var(--text-sm);
  font-weight: 500;
  outline: none;
  appearance: none;
  cursor: pointer;
}

.filters__select svg {
  position: absolute;
  right: 0.7rem;
  color: var(--muted);
  pointer-events: none;
}

.filters__submit {
  flex-shrink: 0;
}

.filters__reset {
  min-height: 44px;
  padding: 0 0.7rem;
  border: 0;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: var(--text-sm);
  font-weight: 600;
  cursor: pointer;
}

.filters__reset:hover {
  color: var(--brand);
}

.results {
  margin: 1rem 0 1.15rem;
  color: var(--muted);
  font-size: var(--text-xs);
  font-weight: 600;
}

.events-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 255px), 1fr));
  gap: 1rem;
}

.skeleton-card {
  overflow: hidden;
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
}

.skeleton-card__body {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  padding: 1rem 1.1rem 1.2rem;
}

.pagination {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin-top: 2rem;
  padding-top: 1.25rem;
  border-top: 1px solid var(--border);
}

.pagination__pages {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.3rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.pagination__page {
  display: grid;
  width: 2.75rem;
  height: 2.75rem;
  place-items: center;
  border: 1px solid var(--border);
  border-radius: var(--radius-full);
  background: var(--surface);
  color: var(--text-soft);
  font: inherit;
  font-size: var(--text-sm);
  font-weight: 600;
  cursor: pointer;
  transition: border-color var(--transition-fast), background-color var(--transition-fast), color var(--transition-fast);
}

.pagination__page:hover {
  border-color: var(--brand-300);
  color: var(--brand-700);
}

.pagination__page.is-active {
  border-color: var(--brand);
  background: var(--brand);
  color: #fff;
}

@media (max-width: 820px) {
  .filters {
    align-items: stretch;
  }

  .filters__select {
    flex: 1 1 calc(50% - 0.35rem);
    border-top: 1px solid var(--border);
    border-left: 0;
  }

  .filters__select--category {
    border-right: 1px solid var(--border);
  }

  .filters__submit {
    flex: 1 1 100%;
  }

  .filters__reset {
    flex: 1 1 100%;
    border-top: 1px solid var(--border);
  }
}

@media (max-width: 560px) {
  .filters__select {
    flex: 1 1 100%;
    border-right: 0;
    border-top: 1px solid var(--border);
  }

  .filters__select--category {
    border-right: 0;
  }

  .pagination {
    justify-content: center;
  }

  .pagination__pages {
    order: 3;
    flex-basis: 100%;
  }
}
</style>
