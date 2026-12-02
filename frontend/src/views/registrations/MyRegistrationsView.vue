<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'

import CountdownTimer from '@/components/CountdownTimer.vue'
import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { categoryLabel } from '@/utils/categories'
import {
  formatDateTime,
  formatEventDate,
  formatEventTime,
  paymentStatusLabel,
  registrationStatusLabel,
} from '@/utils/format'

const MAX_PAGES = 50

const registrations = ref([])
const loading = ref(false)
const error = ref(null)
const activeFilter = ref('')

const statusFilters = [
  { value: '', label: 'Semua' },
  { value: 'PENDING', label: 'Menunggu pembayaran' },
  { value: 'CONFIRMED', label: 'Terkonfirmasi' },
  { value: 'EXPIRED', label: 'Kedaluwarsa' },
  { value: 'CANCELLED', label: 'Dibatalkan' },
]

const statusTones = {
  PENDING: 'amber',
  CONFIRMED: 'green',
  EXPIRED: 'neutral',
  CANCELLED: 'red',
}

const statusCounts = computed(() => {
  const counts = { '': registrations.value.length }

  for (const filter of statusFilters.slice(1)) {
    counts[filter.value] = registrations.value.filter(
      (registration) => registration.status === filter.value,
    ).length
  }

  return counts
})

const filteredRegistrations = computed(() => {
  if (!activeFilter.value) {
    return registrations.value
  }

  return registrations.value.filter(
    (registration) => registration.status === activeFilter.value,
  )
})

async function load() {
  loading.value = true
  error.value = null

  try {
    const collected = []
    let pageNumber = 1

    while (pageNumber <= MAX_PAGES) {
      const { data } = await api.get('/registrations', { params: { page: pageNumber } })
      const batch = Array.isArray(data.data) ? data.data : []
      collected.push(...batch)

      const lastPage = Number(data.meta?.last_page ?? 1)

      if (!batch.length || pageNumber >= lastPage) {
        break
      }

      pageNumber += 1
    }

    registrations.value = collected
  } catch (err) {
    registrations.value = []
    error.value = err.response?.data?.message ?? 'Gagal memuat registrasi.'
  } finally {
    loading.value = false
  }
}

function isReservationActive(registration) {
  return (
    registration.status === 'PENDING' &&
    registration.expires_at &&
    new Date(registration.expires_at).getTime() > Date.now()
  )
}

function selectFilter(value) {
  activeFilter.value = value
}

onMounted(load)
</script>

<template>
  <section class="registrations-page" aria-labelledby="registrations-title">
    <header class="page-intro">
      <div>
        <p class="eyebrow">Akun saya</p>
        <h1 id="registrations-title" class="page-intro__title">Registrasi saya</h1>
        <p class="page-intro__lead">
          Pantau status pendaftaran, sisa waktu pembayaran, dan tiket yang sudah terbit.
        </p>
      </div>

      <AppButton :to="{ name: 'tickets' }" variant="secondary" size="sm">
        Tiket saya
      </AppButton>
    </header>

    <div class="status-tabs" role="group" aria-label="Filter status registrasi">
      <button
        v-for="filter in statusFilters"
        :key="filter.value || 'ALL'"
        type="button"
        class="status-tab"
        :class="{ 'is-active': activeFilter === filter.value }"
        :aria-pressed="activeFilter === filter.value"
        @click="selectFilter(filter.value)"
      >
        {{ filter.label }}
        <span class="status-tab__count">{{ statusCounts[filter.value] ?? 0 }}</span>
      </button>
    </div>

    <div v-if="loading" class="reg-list" aria-hidden="true">
      <div v-for="n in 3" :key="n" class="reg-card reg-card--skeleton">
        <div class="reg-card__main">
          <AppSkeleton width="7rem" height="1.4rem" radius="var(--radius-full)" />
          <AppSkeleton width="70%" height="1.4rem" />
          <AppSkeleton width="48%" height="0.9rem" />
          <AppSkeleton width="62%" height="0.9rem" />
        </div>
        <div class="reg-card__side">
          <AppSkeleton width="5.5rem" height="2rem" radius="var(--radius-full)" />
          <AppSkeleton width="4.5rem" height="0.9rem" />
        </div>
      </div>
    </div>

    <AppAlert v-else-if="error" variant="error" title="Registrasi belum bisa dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <AppEmptyState
      v-else-if="!filteredRegistrations.length"
      :title="activeFilter ? 'Tidak ada registrasi dengan status ini' : 'Belum ada registrasi'"
      :description="
        activeFilter
          ? 'Pilih status lain atau kembali ke semua registrasi.'
          : 'Registrasi yang kamu buat akan muncul di sini, lengkap dengan status dan tiketnya.'
      "
    >
      <template #actions>
        <AppButton v-if="activeFilter" variant="secondary" @click="selectFilter('')">
          Lihat semua registrasi
        </AppButton>
        <AppButton v-else :to="{ name: 'events' }">Jelajahi event kampus</AppButton>
      </template>
    </AppEmptyState>

    <ul v-else class="reg-list">
      <li
        v-for="registration in filteredRegistrations"
        :key="registration.id"
        class="reg-card"
        :class="`reg-card--${registration.status.toLowerCase()}`"
      >
        <div class="reg-card__main">
          <div class="reg-card__badges">
            <AppBadge :tone="statusTones[registration.status] ?? 'neutral'" size="sm" dot>
              {{ registrationStatusLabel(registration.status) }}
            </AppBadge>
            <span v-if="registration.event?.category" class="reg-card__category">
              {{ categoryLabel(registration.event.category) }}
            </span>
          </div>

          <RouterLink
            v-if="registration.event?.id"
            :to="{ name: 'event-detail', params: { id: registration.event.id } }"
            class="reg-card__title"
          >
            {{ registration.event.title }}
          </RouterLink>
          <p v-else class="reg-card__title">{{ registration.event?.title ?? 'Event' }}</p>

          <ul class="reg-card__meta">
            <li>
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                <rect x="4" y="5.5" width="16" height="14" rx="3" />
                <path d="M8 3.5v4M16 3.5v4M4 10h16" />
              </svg>
              {{ formatEventDate(registration.event?.event_start) }}
              <span class="reg-card__dot" aria-hidden="true"></span>
              {{ formatEventTime(registration.event?.event_start) }}
            </li>
            <li v-if="registration.event?.location">
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 21s6.5-5.4 6.5-10a6.5 6.5 0 1 0-13 0C5.5 15.6 12 21 12 21z" />
                <circle cx="12" cy="11" r="2.4" />
              </svg>
              {{ registration.event.location }}
            </li>
            <li v-if="registration.event?.organization?.name">
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 20V9.5L12 4l8 5.5V20" />
                <path d="M9 20v-5h6v5" />
              </svg>
              {{ registration.event.organization.name }}
            </li>
          </ul>

          <div v-if="isReservationActive(registration)" class="reg-card__note reg-card__note--pending">
            <span>Sisa waktu pembayaran</span>
            <CountdownTimer :expires-at="registration.expires_at" />
          </div>

          <p v-else-if="registration.status === 'PENDING'" class="reg-card__note">
            Reservasi kedaluwarsa pada {{ formatDateTime(registration.expires_at) }}.
          </p>

          <p v-if="registration.payment" class="reg-card__payment">
            Pembayaran: {{ paymentStatusLabel(registration.payment.status) }}
          </p>
        </div>

        <div class="reg-card__side">
          <template v-if="registration.ticket">
            <span class="reg-card__label">Kode tiket</span>
            <code class="reg-card__code">{{ registration.ticket.ticket_code }}</code>
            <AppButton
              :to="{ name: 'ticket-detail', params: { id: registration.ticket.id } }"
              size="sm"
              variant="secondary"
            >
              Buka tiket
            </AppButton>
          </template>

          <AppButton
            v-if="
              registration.payment &&
              registration.status === 'PENDING' &&
              isReservationActive(registration)
            "
            :to="{ name: 'payment', params: { id: registration.payment.id } }"
            size="sm"
          >
            Bayar sekarang
          </AppButton>

          <RouterLink
            v-if="registration.event?.id"
            :to="{ name: 'event-detail', params: { id: registration.event.id } }"
            class="reg-card__link"
          >
            Detail event
          </RouterLink>
        </div>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.registrations-page {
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

.reg-list {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.reg-card {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 1.5rem;
  padding: 1.2rem 1.3rem;
  border: 1px solid var(--border);
  border-left: 3px solid var(--border-strong);
  border-radius: var(--radius-lg);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.reg-card--confirmed {
  border-left-color: var(--ok);
}

.reg-card--pending {
  border-left-color: var(--warn);
}

.reg-card--cancelled {
  border-left-color: var(--error);
}

.reg-card--expired {
  border-left-color: var(--border-strong);
}

.reg-card--skeleton {
  border-left-color: var(--border);
}

.reg-card__main {
  min-width: 0;
}

.reg-card__badges {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.55rem;
}

.reg-card__category {
  overflow: hidden;
  color: var(--muted);
  font-size: 0.7rem;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.reg-card__title {
  display: block;
  margin: 0;
  color: var(--text);
  font-size: var(--text-lg);
  font-weight: 700;
  letter-spacing: var(--tracking-tight);
  line-height: 1.3;
}

a.reg-card__title:hover {
  color: var(--brand-700);
}

.reg-card__meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem 1rem;
  margin: 0.6rem 0 0;
  padding: 0;
  color: var(--muted);
  font-size: 0.78rem;
  list-style: none;
}

.reg-card__meta li {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.35rem;
}

.reg-card__meta svg {
  flex-shrink: 0;
  color: var(--brand);
}

.reg-card__dot {
  width: 3px;
  height: 3px;
  border-radius: 50%;
  background: var(--border-strong);
}

.reg-card__note {
  margin: 0.65rem 0 0;
  color: var(--muted);
  font-size: var(--text-xs);
}

.reg-card__note--pending {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.35rem 0.6rem;
  border-radius: var(--radius-sm);
  background: var(--warn-bg);
  color: var(--warn);
  font-weight: 600;
}

.reg-card__payment {
  margin: 0.45rem 0 0;
  color: var(--muted);
  font-size: var(--text-xs);
}

.reg-card__side {
  display: flex;
  min-width: 10rem;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.5rem;
  text-align: right;
}

.reg-card__label {
  color: var(--muted);
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.reg-card__code {
  padding: 0.3rem 0.5rem;
  border-radius: var(--radius-xs);
  background: var(--bg-subtle);
  color: var(--text-soft);
  font-size: 0.75rem;
  word-break: break-all;
}

.reg-card__link {
  color: var(--brand-700);
  font-size: var(--text-xs);
  font-weight: 600;
}

.reg-card__link:hover {
  color: var(--brand);
}

@media (max-width: 720px) {
  .reg-card {
    grid-template-columns: 1fr;
    gap: 1rem;
  }

  .reg-card__side {
    min-width: 0;
    align-items: flex-start;
    padding-top: 0.9rem;
    border-top: 1px solid var(--border);
    text-align: left;
  }
}
</style>
