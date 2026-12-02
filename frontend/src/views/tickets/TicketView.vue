<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import QRCode from 'qrcode'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { categoryLabel } from '@/utils/categories'
import { formatDateTime, formatEventDate, formatEventTime } from '@/utils/format'

const route = useRoute()

const ticket = ref(null)
const qrDataUrl = ref(null)
const loading = ref(false)
const error = ref(null)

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

const event = computed(() => ticket.value?.event ?? null)
const isActive = computed(() => ticket.value?.status === 'ACTIVE')

async function load() {
  loading.value = true
  error.value = null

  try {
    const { data } = await api.get(`/tickets/${route.params.id}`)
    ticket.value = data.data

    if (data.data.token) {
      qrDataUrl.value = await QRCode.toDataURL(data.data.token, {
        width: 280,
        margin: 1,
        errorCorrectionLevel: 'M',
      })
    }
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Tiket tidak ditemukan.'
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="ticket-page" aria-labelledby="ticket-title">
    <RouterLink :to="{ name: 'tickets' }" class="back-link">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M19 12H5M11 18l-6-6 6-6" />
      </svg>
      Semua tiket
    </RouterLink>

    <header class="page-intro">
      <p class="eyebrow">E-ticket</p>
      <h1 id="ticket-title" class="page-intro__title">Tiket digital</h1>
    </header>

    <div v-if="loading" class="ticket-skeleton" aria-hidden="true">
      <div class="ticket-skeleton__body">
        <AppSkeleton width="6rem" height="1.4rem" radius="var(--radius-full)" />
        <AppSkeleton width="70%" height="2rem" />
        <AppSkeleton width="45%" height="1rem" />
        <AppSkeleton height="1rem" />
        <AppSkeleton height="1rem" width="85%" />
      </div>
      <div class="ticket-skeleton__qr">
        <AppSkeleton width="13rem" height="13rem" radius="var(--radius-lg)" />
      </div>
    </div>

    <AppAlert v-else-if="!ticket && error" variant="error" title="Tiket belum bisa dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
        <AppButton size="sm" :to="{ name: 'tickets' }">Semua tiket</AppButton>
      </template>
    </AppAlert>

    <template v-else-if="ticket">
      <article class="digital-ticket" aria-labelledby="ticket-event-title">
        <div class="digital-ticket__main">
          <div class="digital-ticket__head">
            <AppBadge :tone="statusTones[ticket.status] ?? 'neutral'" dot>
              {{ statusLabels[ticket.status] ?? ticket.status }}
            </AppBadge>
            <span class="digital-ticket__code">{{ ticket.ticket_code }}</span>
          </div>

          <h2 id="ticket-event-title" class="digital-ticket__title">
            {{ event?.title ?? 'Tiket event' }}
          </h2>
          <p class="digital-ticket__org">
            {{ event?.organization?.name ?? 'CampusEvent' }}
          </p>

          <dl class="digital-ticket__facts">
            <div>
              <dt>Tanggal</dt>
              <dd>{{ formatEventDate(event?.event_start) }}</dd>
            </div>
            <div>
              <dt>Waktu</dt>
              <dd>{{ formatEventTime(event?.event_start) }}</dd>
            </div>
            <div>
              <dt>Lokasi</dt>
              <dd>{{ event?.location || 'Lokasi menyusul' }}</dd>
            </div>
            <div>
              <dt>Kategori</dt>
              <dd>{{ categoryLabel(event?.category) }}</dd>
            </div>
            <div>
              <dt>Pemilik tiket</dt>
              <dd>{{ ticket.owner?.name ?? 'Peserta' }}</dd>
            </div>
            <div>
              <dt>Selesai event</dt>
              <dd>{{ formatDateTime(event?.event_end) }}</dd>
            </div>
          </dl>

          <div v-if="ticket.attendance" class="checkin-note checkin-note--done">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="8.5" />
              <path d="m8.5 12.2 2.4 2.4 4.6-4.8" />
            </svg>
            <div>
              <strong>Check-in tercatat</strong>
              <span>{{ formatDateTime(ticket.attendance.checked_in_at) }}</span>
            </div>
          </div>

          <div v-else-if="isActive" class="checkin-note">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v1.7a2.8 2.8 0 0 0 0 5.6v1.7a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-1.7a2.8 2.8 0 0 0 0-5.6z" />
              <path d="M9 9.5v5" stroke-dasharray="1 2.4" />
            </svg>
            <div>
              <strong>Tunjukkan QR saat masuk</strong>
              <span>Satu tiket hanya berlaku untuk satu kali check-in.</span>
            </div>
          </div>

          <div v-else class="checkin-note checkin-note--muted">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
              <circle cx="12" cy="12" r="8.5" />
              <path d="M12 8v5" />
              <circle cx="12" cy="16.4" r="0.9" fill="currentColor" stroke="none" />
            </svg>
            <div>
              <strong>Tiket tidak aktif</strong>
              <span>Tiket ini tidak dapat digunakan untuk check-in.</span>
            </div>
          </div>
        </div>

        <div class="digital-ticket__stub">
          <p class="digital-ticket__stub-label">QR check-in</p>

          <div class="ticket-qr">
            <img
              v-if="qrDataUrl"
              :src="qrDataUrl"
              :alt="`QR check-in untuk ${event?.title ?? 'tiket event'}`"
              width="280"
              height="280"
            />
            <p v-else class="ticket-qr__empty">QR tidak tersedia.</p>
          </div>

          <p class="digital-ticket__stub-code">{{ ticket.ticket_code }}</p>
          <p class="digital-ticket__stub-note">
            Token QR hanya dapat dipakai satu kali.
          </p>
        </div>
      </article>

      <div class="ticket-actions">
        <AppButton
          v-if="event?.id"
          :to="{ name: 'event-detail', params: { id: event.id } }"
          variant="secondary"
        >
          Detail event
        </AppButton>
        <AppButton :to="{ name: 'tickets' }" variant="ghost">
          Kembali ke daftar tiket
        </AppButton>
      </div>
    </template>
  </section>
</template>

<style scoped>
.ticket-page {
  width: 100%;
  max-width: var(--container-narrow);
  margin: 0 auto;
}

.back-link {
  display: inline-flex;
  min-height: 44px;
  align-items: center;
  gap: 0.4rem;
  margin-bottom: 0.75rem;
  color: var(--muted);
  font-size: var(--text-sm);
  font-weight: 600;
}

.back-link:hover {
  color: var(--brand-700);
}

.page-intro {
  margin-bottom: 1.4rem;
}

.page-intro__title {
  margin: 0;
  font-size: clamp(1.75rem, 3.6vw, 2.4rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.1;
}

.ticket-skeleton {
  display: grid;
  grid-template-columns: minmax(0, 1.4fr) minmax(0, 0.8fr);
  border: 1px solid var(--border);
  border-radius: var(--radius-2xl);
  background: var(--surface);
}

.ticket-skeleton__body {
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
  padding: 1.75rem;
}

.ticket-skeleton__qr {
  display: grid;
  place-items: center;
  padding: 1.75rem;
  border-left: 1px dashed var(--border-strong);
}

.digital-ticket {
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1.45fr) minmax(0, 0.85fr);
  overflow: hidden;
  border: 1px solid var(--border);
  border-radius: var(--radius-2xl);
  background: var(--surface);
  box-shadow: var(--shadow-md);
}

.digital-ticket::before,
.digital-ticket::after {
  position: absolute;
  top: 50%;
  width: 1.5rem;
  height: 1.5rem;
  border: 1px solid var(--border);
  border-radius: 50%;
  background: var(--bg);
  content: '';
  transform: translateY(-50%);
  z-index: 1;
}

.digital-ticket::before {
  left: calc(63% - 0.75rem);
}

.digital-ticket::after {
  right: calc(37% - 0.75rem);
}

.digital-ticket__main {
  min-width: 0;
  padding: clamp(1.35rem, 3vw, 2rem);
}

.digital-ticket__head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.6rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--border);
}

.digital-ticket__code {
  color: var(--muted);
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  word-break: break-all;
}

.digital-ticket__title {
  margin: 1rem 0 0;
  font-size: clamp(1.35rem, 2.8vw, 1.9rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tight);
  line-height: 1.18;
  overflow-wrap: anywhere;
}

.digital-ticket__org {
  margin: 0.35rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
}

.digital-ticket__facts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr));
  gap: 0.9rem 1.25rem;
  margin: 1.25rem 0 0;
}

.digital-ticket__facts dt {
  color: var(--muted);
  font-size: 0.66rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.digital-ticket__facts dd {
  margin: 0.2rem 0 0;
  color: var(--text);
  font-size: var(--text-sm);
  font-weight: 500;
  overflow-wrap: anywhere;
}

.checkin-note {
  display: flex;
  align-items: flex-start;
  gap: 0.6rem;
  margin-top: 1.25rem;
  padding: 0.8rem 0.9rem;
  border: 1px solid var(--brand-200);
  border-radius: var(--radius-lg);
  background: var(--brand-50);
  color: var(--brand-700);
}

.checkin-note--done {
  border-color: var(--ok-border);
  background: var(--ok-bg);
  color: var(--ok);
}

.checkin-note--muted {
  border-color: var(--border);
  background: var(--bg-subtle);
  color: var(--muted);
}

.checkin-note svg {
  flex-shrink: 0;
  margin-top: 0.1rem;
}

.checkin-note div {
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
}

.checkin-note strong {
  font-size: var(--text-sm);
}

.checkin-note span {
  font-size: var(--text-xs);
  line-height: 1.5;
}

.digital-ticket__stub {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 1.5rem;
  border-left: 1px dashed var(--border-strong);
  background:
    radial-gradient(circle at 50% 0%, var(--brand-50), transparent 70%),
    var(--surface-muted);
  text-align: center;
}

.digital-ticket__stub-label {
  margin: 0;
  color: var(--brand-700);
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}

.ticket-qr {
  padding: 0.7rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: #fff;
  box-shadow: var(--shadow-xs);
}

.ticket-qr img {
  display: block;
  width: min(100%, 200px);
  height: auto;
  aspect-ratio: 1;
}

.ticket-qr__empty {
  display: grid;
  width: 12rem;
  height: 12rem;
  place-items: center;
  margin: 0;
  color: var(--muted);
  font-size: var(--text-xs);
}

.digital-ticket__stub-code {
  margin: 0;
  color: var(--text);
  font-size: var(--text-sm);
  font-weight: 800;
  letter-spacing: 0.06em;
  word-break: break-all;
}

.digital-ticket__stub-note {
  max-width: 12rem;
  margin: 0;
  color: var(--muted);
  font-size: var(--text-xs);
  line-height: 1.5;
}

.ticket-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  margin-top: 1.25rem;
}

@media (max-width: 760px) {
  .digital-ticket,
  .ticket-skeleton {
    grid-template-columns: 1fr;
  }

  .digital-ticket::before,
  .digital-ticket::after {
    display: none;
  }

  .digital-ticket__stub {
    border-top: 1px dashed var(--border-strong);
    border-left: 0;
  }

  .ticket-skeleton__qr {
    border-top: 1px dashed var(--border-strong);
    border-left: 0;
  }
}
</style>
