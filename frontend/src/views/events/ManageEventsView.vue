<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { categoryLabel } from '@/utils/categories'
import { formatEventDate, formatEventTime, formatPrice } from '@/utils/format'

const MAX_PAGES = 50

const events = ref([])
const loading = ref(false)
const loadError = ref(null)
const actionError = ref(null)
const activeStatus = ref('')
const search = ref('')
const updatingId = ref(null)

const statusLabels = {
  DRAFT: 'Draf',
  PUBLISHED: 'Terbit',
  CLOSED: 'Ditutup',
  CANCELLED: 'Dibatalkan',
}

const statusTones = {
  DRAFT: 'violet',
  PUBLISHED: 'green',
  CLOSED: 'amber',
  CANCELLED: 'red',
}

const statusActions = {
  DRAFT: [
    { label: 'Terbitkan', target: 'PUBLISHED' },
    { label: 'Batalkan', target: 'CANCELLED' },
  ],
  PUBLISHED: [
    { label: 'Tutup', target: 'CLOSED' },
    { label: 'Batalkan', target: 'CANCELLED' },
  ],
  CLOSED: [],
  CANCELLED: [],
}

const statusFilters = [
  { value: '', label: 'Semua' },
  { value: 'PUBLISHED', label: 'Terbit' },
  { value: 'DRAFT', label: 'Draf' },
  { value: 'CLOSED', label: 'Ditutup' },
  { value: 'CANCELLED', label: 'Dibatalkan' },
]

const statusCounts = computed(() => {
  const counts = { '': events.value.length }

  for (const filter of statusFilters.slice(1)) {
    counts[filter.value] = events.value.filter((event) => event.status === filter.value).length
  }

  return counts
})

const filteredEvents = computed(() => {
  const term = search.value.trim().toLowerCase()

  return events.value.filter((event) => {
    if (activeStatus.value && event.status !== activeStatus.value) {
      return false
    }

    if (!term) {
      return true
    }

    return [event.title, event.organization?.name, event.location]
      .filter(Boolean)
      .some((value) => String(value).toLowerCase().includes(term))
  })
})

const hasFilters = computed(() => Boolean(search.value.trim()) || Boolean(activeStatus.value))

async function load() {
  loading.value = true
  loadError.value = null

  try {
    const collected = []
    let pageNumber = 1

    while (pageNumber <= MAX_PAGES) {
      const { data } = await api.get('/events', {
        params: { mine: 1, page: pageNumber },
      })
      const batch = Array.isArray(data.data) ? data.data : []
      collected.push(...batch)

      const lastPage = Number(data.meta?.last_page ?? 1)

      if (!batch.length || pageNumber >= lastPage) {
        break
      }

      pageNumber += 1
    }

    events.value = collected
  } catch (err) {
    loadError.value = err.response?.data?.message ?? 'Gagal memuat event.'
  } finally {
    loading.value = false
  }
}

async function changeStatus(event, target) {
  actionError.value = null
  updatingId.value = event.id

  try {
    await api.patch(`/events/${event.id}/status`, { status: target })
    await load()
  } catch (err) {
    actionError.value = err.response?.data?.message ?? 'Gagal mengubah status event.'
  } finally {
    updatingId.value = null
  }
}

async function remove(event) {
  if (!window.confirm(`Hapus event "${event.title}"? Tindakan ini tidak dapat dibatalkan.`)) {
    return
  }

  actionError.value = null
  updatingId.value = event.id

  try {
    await api.delete(`/events/${event.id}`)
    await load()
  } catch (err) {
    actionError.value = err.response?.data?.message ?? 'Gagal menghapus event.'
  } finally {
    updatingId.value = null
  }
}

function resetFilters() {
  search.value = ''
  activeStatus.value = ''
}

onMounted(load)
</script>

<template>
  <section class="manage-page" aria-labelledby="manage-title">
    <header class="page-intro">
      <div>
        <p class="eyebrow">Manajemen</p>
        <h1 id="manage-title" class="page-intro__title">Kelola event</h1>
        <p class="page-intro__lead">
          Atur event organisasi Anda, pantau status publikasi, dan buka laporan
          pendaftaran atau kehadiran.
        </p>
      </div>

      <AppButton :to="{ name: 'event-create' }">Tambah event</AppButton>
    </header>

    <div class="manage-filters">
      <div class="manage-search">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
          <circle cx="11" cy="11" r="6.5" />
          <path d="m16 16 4 4" />
        </svg>
        <label class="sr-only" for="manage-search">Cari event</label>
        <input
          id="manage-search"
          v-model.trim="search"
          type="search"
          placeholder="Cari nama event, organisasi, atau lokasi…"
          autocomplete="off"
        />
      </div>
    </div>

    <div class="status-tabs" role="group" aria-label="Filter status event">
      <button
        v-for="filter in statusFilters"
        :key="filter.value || 'ALL'"
        type="button"
        class="status-tab"
        :class="{ 'is-active': activeStatus === filter.value }"
        :aria-pressed="activeStatus === filter.value"
        @click="activeStatus = filter.value"
      >
        {{ filter.label }}
        <span class="status-tab__count">{{ statusCounts[filter.value] ?? 0 }}</span>
      </button>
    </div>

    <AppAlert v-if="actionError" variant="error" title="Aksi belum berhasil" class="manage-alert">
      {{ actionError }}
    </AppAlert>

    <div v-if="loading" class="manage-skeleton" aria-hidden="true">
      <div v-for="n in 3" :key="n" class="manage-skeleton__row">
        <div class="manage-skeleton__body">
          <AppSkeleton width="5rem" height="1.3rem" radius="var(--radius-full)" />
          <AppSkeleton width="60%" height="1.3rem" />
          <AppSkeleton width="45%" height="0.9rem" />
        </div>
        <AppSkeleton width="7rem" height="2rem" radius="var(--radius-full)" />
      </div>
    </div>

    <AppAlert v-else-if="loadError" variant="error" title="Event belum bisa dimuat">
      {{ loadError }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <AppEmptyState
      v-else-if="!filteredEvents.length"
      :title="hasFilters ? 'Tidak ada event yang cocok' : 'Belum ada event'"
      :description="
        hasFilters
          ? 'Ubah kata kunci atau pilih status lain untuk melihat event Anda.'
          : 'Mulai dengan membuat event pertama untuk organisasi Anda.'
      "
    >
      <template #actions>
        <AppButton v-if="hasFilters" variant="secondary" @click="resetFilters">
          Reset filter
        </AppButton>
        <AppButton v-else :to="{ name: 'event-create' }">Tambah event</AppButton>
      </template>
    </AppEmptyState>

    <ul v-else class="manage-list">
      <li v-for="event in filteredEvents" :key="event.id" class="manage-item">
        <div class="manage-item__main">
          <div class="manage-item__badges">
            <AppBadge :tone="statusTones[event.status] ?? 'neutral'" size="sm" dot>
              {{ statusLabels[event.status] ?? event.status }}
            </AppBadge>
            <span class="manage-item__category">{{ categoryLabel(event.category) }}</span>
          </div>

          <h2 class="manage-item__title">{{ event.title }}</h2>

          <p class="manage-item__meta">
            {{ event.organization?.name ?? 'CampusEvent' }}
            <span aria-hidden="true">·</span>
            {{ formatEventDate(event.event_start) }}
            <span aria-hidden="true">·</span>
            {{ formatEventTime(event.event_start) }}
          </p>

          <p class="manage-item__meta manage-item__meta--muted">
            {{ event.location || 'Lokasi menyusul' }}
            <span aria-hidden="true">·</span>
            {{ formatPrice(event.ticket_price) }}
            <span aria-hidden="true">·</span>
            {{ event.available_quota }} dari {{ event.capacity }} tiket tersisa
          </p>
        </div>

        <div class="manage-item__actions">
          <RouterLink :to="`/reports/events/${event.id}`" class="manage-link">Laporan</RouterLink>
          <RouterLink :to="`/manage/events/${event.id}/edit`" class="manage-link">Edit</RouterLink>

          <button
            v-for="action in statusActions[event.status]"
            :key="action.target"
            type="button"
            class="manage-link manage-link--button"
            :disabled="updatingId === event.id"
            @click="changeStatus(event, action.target)"
          >
            {{ action.label }}
          </button>

          <button
            type="button"
            class="manage-link manage-link--danger"
            :disabled="updatingId === event.id"
            @click="remove(event)"
          >
            Hapus
          </button>
        </div>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.manage-page {
  width: 100%;
}

.page-intro {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1.4rem;
}

.page-intro__title {
  margin: 0;
  font-size: clamp(1.75rem, 3.4vw, 2.35rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.1;
}

.page-intro__lead {
  max-width: 40rem;
  margin: 0.45rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.65;
}

.manage-filters {
  margin-bottom: 0.9rem;
}

.manage-search {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  width: 100%;
  max-width: 34rem;
  padding: 0 0.85rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-full);
  background: var(--surface);
  color: var(--muted);
  box-shadow: var(--shadow-xs);
  transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
}

.manage-search:focus-within {
  border-color: var(--brand-300);
  box-shadow: 0 0 0 4px rgb(20 184 166 / 12%);
}

.manage-search input {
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

.manage-search input::placeholder {
  color: #94a3b8;
}

.manage-search input::-webkit-search-cancel-button {
  display: none;
}

.status-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  margin-bottom: 1.25rem;
}

.status-tab {
  display: inline-flex;
  min-height: 44px;
  align-items: center;
  gap: 0.45rem;
  padding: 0.45rem 0.8rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-full);
  background: var(--surface);
  color: var(--text-soft);
  font: inherit;
  font-size: var(--text-xs);
  font-weight: 600;
  cursor: pointer;
  transition: border-color var(--transition-fast), background-color var(--transition-fast), color var(--transition-fast);
}

.status-tab:hover {
  border-color: var(--brand-300);
  color: var(--brand-700);
}

.status-tab.is-active {
  border-color: var(--brand);
  background: var(--brand);
  color: #fff;
}

.status-tab__count {
  display: inline-grid;
  min-width: 1.35rem;
  min-height: 1.35rem;
  place-items: center;
  padding: 0 0.3rem;
  border-radius: var(--radius-full);
  background: var(--bg-subtle);
  color: var(--muted);
  font-size: 0.65rem;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}

.status-tab.is-active .status-tab__count {
  background: rgb(255 255 255 / 20%);
  color: #fff;
}

.manage-alert {
  margin-bottom: 1rem;
}

.manage-skeleton {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.manage-skeleton__row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.1rem 1.25rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface);
}

.manage-skeleton__body {
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
  width: 100%;
}

.manage-list {
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.manage-item {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.1rem 1.25rem;
  border: 1px solid var(--border);
  border-left: 3px solid var(--brand);
  border-radius: var(--radius-lg);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.manage-item__main {
  min-width: 0;
  flex: 1 1 22rem;
}

.manage-item__badges {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.45rem;
}

.manage-item__category {
  color: var(--muted);
  font-size: 0.7rem;
  font-weight: 600;
}

.manage-item__title {
  margin: 0;
  font-size: var(--text-lg);
  font-weight: 700;
  letter-spacing: var(--tracking-tight);
  line-height: 1.3;
  overflow-wrap: anywhere;
}

.manage-item__meta {
  margin: 0.4rem 0 0;
  color: var(--text-soft);
  font-size: var(--text-xs);
  line-height: 1.5;
}

.manage-item__meta--muted {
  color: var(--muted);
}

.manage-item__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.35rem 0.9rem;
  padding-top: 0.2rem;
}

.manage-link {
  display: inline-flex;
  min-height: 36px;
  align-items: center;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--brand-700);
  font: inherit;
  font-size: var(--text-xs);
  font-weight: 700;
  cursor: pointer;
  transition: color var(--transition-fast);
}

.manage-link:hover {
  color: var(--brand);
}

.manage-link--button {
  color: var(--text-soft);
}

.manage-link--button:hover {
  color: var(--brand-700);
}

.manage-link--danger {
  color: var(--error);
}

.manage-link--danger:hover {
  color: #b91c1c;
}

.manage-link:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

@media (max-width: 640px) {
  .page-intro {
    align-items: flex-start;
  }

  .manage-item__actions {
    width: 100%;
    padding-top: 0.75rem;
    border-top: 1px solid var(--border);
  }
}
</style>
