<script setup>
import { computed, onMounted, ref } from 'vue'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { categoryLabel } from '@/utils/categories'
import { formatEventDate, formatEventTime } from '@/utils/format'

const MAX_PAGES = 50

const tickets = ref([])
const loading = ref(false)
const error = ref(null)
const activeFilter = ref('')

const statusLabels = {
  ACTIVE: 'Aktif',
  USED: 'Sudah digunakan',
  VOID: 'Dibatalkan',
}

const statusTones = {
  ACTIVE: 'green',
  USED: 'neutral',
  VOID: 'red',
}

const filters = [
  { value: '', label: 'Semua' },
  { value: 'ACTIVE', label: 'Aktif' },
  { value: 'USED', label: 'Sudah digunakan' },
  { value: 'VOID', label: 'Dibatalkan' },
]

const statusCounts = computed(() => {
  const counts = { '': tickets.value.length }

  for (const filter of filters.slice(1)) {
    counts[filter.value] = tickets.value.filter(
      (ticket) => ticket.status === filter.value,
    ).length
  }

  return counts
})

const filteredTickets = computed(() => {
  if (!activeFilter.value) {
    return tickets.value
  }

  return tickets.value.filter((ticket) => ticket.status === activeFilter.value)
})

async function load() {
  loading.value = true
  error.value = null

  try {
    const collected = []
    let pageNumber = 1

    while (pageNumber <= MAX_PAGES) {
      const { data } = await api.get('/tickets', { params: { page: pageNumber } })
      const batch = Array.isArray(data.data) ? data.data : []
      collected.push(...batch)

      const lastPage = Number(data.meta?.last_page ?? 1)

      if (!batch.length || pageNumber >= lastPage) {
        break
      }

      pageNumber += 1
    }

    tickets.value = collected
  } catch (err) {
    tickets.value = []
    error.value = err.response?.data?.message ?? 'Gagal memuat tiket.'
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="tickets-page" aria-labelledby="tickets-title">
    <header class="page-intro">
      <div>
        <p class="eyebrow">Akun saya</p>
        <h1 id="tickets-title" class="page-intro__title">Tiket saya</h1>
        <p class="page-intro__lead">
          Simpan tiket digitalmu di sini. Tunjukkan QR saat masuk, satu tiket untuk satu check-in.
        </p>
      </div>

      <AppButton :to="{ name: 'events' }" variant="secondary" size="sm">
        Cari event lain
      </AppButton>
    </header>

    <div class="status-tabs" role="group" aria-label="Filter status tiket">
      <button
        v-for="filter in filters"
        :key="filter.value || 'ALL'"
        type="button"
        class="status-tab"
        :class="{ 'is-active': activeFilter === filter.value }"
        :aria-pressed="activeFilter === filter.value"
        @click="activeFilter = filter.value"
      >
        {{ filter.label }}
        <span class="status-tab__count">{{ statusCounts[filter.value] ?? 0 }}</span>
      </button>
    </div>

    <div v-if="loading" class="ticket-list" aria-hidden="true">
      <div v-for="n in 3" :key="n" class="ticket-card ticket-card--skeleton">
        <AppSkeleton width="4.5rem" height="4.5rem" radius="var(--radius-lg)" />
        <div class="ticket-card__body">
          <AppSkeleton width="6rem" height="1.3rem" radius="var(--radius-full)" />
          <AppSkeleton width="72%" height="1.3rem" />
          <AppSkeleton width="52%" height="0.9rem" />
        </div>
      </div>
    </div>

    <AppAlert v-else-if="error" variant="error" title="Tiket belum bisa dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <AppEmptyState
      v-else-if="!filteredTickets.length"
      :title="activeFilter ? 'Tidak ada tiket dengan status ini' : 'Belum ada tiket'"
      :description="
        activeFilter
          ? 'Pilih status lain atau kembali ke semua tiket.'
          : 'Tiket akan muncul di sini setelah pembayaran berhasil atau setelah kamu mendaftar event gratis.'
      "
    >
      <template #actions>
        <AppButton v-if="activeFilter" variant="secondary" @click="activeFilter = ''">
          Lihat semua tiket
        </AppButton>
        <AppButton v-else :to="{ name: 'events' }">Jelajahi event kampus</AppButton>
      </template>
    </AppEmptyState>

    <ul v-else class="ticket-list">
      <li
        v-for="ticket in filteredTickets"
        :key="ticket.id"
        class="ticket-card"
        :class="`ticket-card--${ticket.status.toLowerCase()}`"
      >
        <div class="ticket-card__date" aria-hidden="true">
          <strong>{{ formatEventDate(ticket.event?.event_start).split(' ')[1] ?? '--' }}</strong>
          <span>{{ formatEventDate(ticket.event?.event_start).split(' ')[2] ?? '---' }}</span>
        </div>

        <div class="ticket-card__body">
          <div class="ticket-card__head">
            <AppBadge :tone="statusTones[ticket.status] ?? 'neutral'" size="sm" dot>
              {{ statusLabels[ticket.status] ?? ticket.status }}
            </AppBadge>
            <span v-if="ticket.event?.category" class="ticket-card__category">
              {{ categoryLabel(ticket.event.category) }}
            </span>
          </div>

          <h2 class="ticket-card__title">{{ ticket.event?.title ?? 'Tiket event' }}</h2>

          <p class="ticket-card__meta">
            {{ formatEventDate(ticket.event?.event_start) }}
            <span aria-hidden="true">·</span>
            {{ formatEventTime(ticket.event?.event_start) }}
            <template v-if="ticket.event?.location">
              <span aria-hidden="true">·</span>
              {{ ticket.event.location }}
            </template>
          </p>

          <p class="ticket-card__code">
            <span>Kode tiket</span>
            <code>{{ ticket.ticket_code }}</code>
          </p>
        </div>

        <div class="ticket-card__side">
          <AppButton
            :to="{ name: 'ticket-detail', params: { id: ticket.id } }"
            size="sm"
            :variant="ticket.status === 'ACTIVE' ? 'primary' : 'secondary'"
          >
            Buka tiket
          </AppButton>
          <span v-if="ticket.attendance?.checked_in_at" class="ticket-card__used">
            Check-in tercatat
          </span>
        </div>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.tickets-page {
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
  max-width: 38rem;
  margin: 0.45rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.65;
}

.status-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  margin-bottom: 1.4rem;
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

.ticket-list {
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.ticket-card {
  display: flex;
  align-items: stretch;
  gap: 1.1rem;
  padding: 1rem 1.2rem 1rem 1rem;
  border: 1px solid var(--border);
  border-left: 3px solid var(--brand);
  border-radius: var(--radius-lg);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.ticket-card--used {
  border-left-color: var(--border-strong);
}

.ticket-card--void {
  border-left-color: var(--error);
}

.ticket-card--skeleton {
  border-left-color: var(--border);
}

.ticket-card__date {
  display: flex;
  width: 4.5rem;
  flex-shrink: 0;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  border-right: 1px dashed var(--border-strong);
  color: var(--brand-700);
  line-height: 1;
}

.ticket-card__date strong {
  font-size: 1.85rem;
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
}

.ticket-card__date span {
  margin-top: 0.2rem;
  color: var(--muted);
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}

.ticket-card__body {
  display: flex;
  min-width: 0;
  flex: 1;
  flex-direction: column;
}

.ticket-card__head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
}

.ticket-card__category {
  overflow: hidden;
  color: var(--muted);
  font-size: 0.7rem;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ticket-card__title {
  margin: 0.45rem 0 0;
  font-size: var(--text-lg);
  font-weight: 700;
  letter-spacing: var(--tracking-tight);
  line-height: 1.3;
}

.ticket-card__meta {
  margin: 0.4rem 0 0;
  color: var(--muted);
  font-size: 0.78rem;
  line-height: 1.5;
}

.ticket-card__code {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.45rem;
  margin: 0.55rem 0 0;
  color: var(--muted);
  font-size: 0.7rem;
}

.ticket-card__code code {
  padding: 0.2rem 0.45rem;
  border-radius: var(--radius-xs);
  background: var(--bg-subtle);
  color: var(--text-soft);
  font-size: 0.72rem;
  word-break: break-all;
}

.ticket-card__side {
  display: flex;
  min-width: 8.5rem;
  flex-shrink: 0;
  flex-direction: column;
  align-items: flex-end;
  justify-content: center;
  gap: 0.4rem;
}

.ticket-card__used {
  color: var(--muted);
  font-size: 0.68rem;
}

@media (max-width: 720px) {
  .ticket-card {
    flex-wrap: wrap;
  }

  .ticket-card__date {
    width: 3.4rem;
    border-right: 0;
  }

  .ticket-card__date strong {
    font-size: 1.4rem;
  }

  .ticket-card__body {
    flex-basis: calc(100% - 4.5rem);
  }

  .ticket-card__side {
    width: 100%;
    min-width: 0;
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
    padding-top: 0.8rem;
    border-top: 1px solid var(--border);
  }
}
</style>
