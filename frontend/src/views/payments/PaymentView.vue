<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'

import CountdownTimer from '@/components/CountdownTimer.vue'
import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { categoryLabel } from '@/utils/categories'
import {
  formatDateTime,
  formatEventDate,
  formatEventTime,
  formatPrice,
  paymentStatusLabel,
  registrationStatusLabel,
} from '@/utils/format'

const route = useRoute()

const payment = ref(null)
const ticketToken = ref(null)
const loading = ref(false)
const processing = ref('')
const error = ref(null)
const notice = ref(null)

const registration = computed(() => payment.value?.registration ?? null)
const event = computed(() => registration.value?.event ?? null)
const ticket = computed(() => registration.value?.ticket ?? null)

const paymentTone = computed(
  () =>
    ({
      PAID: 'green',
      PENDING: 'amber',
      FAILED: 'red',
    })[payment.value?.status] ?? 'neutral',
)

const registrationTone = computed(
  () =>
    ({
      PENDING: 'amber',
      CONFIRMED: 'green',
      EXPIRED: 'neutral',
      CANCELLED: 'red',
    })[registration.value?.status] ?? 'neutral',
)

const reservationActive = computed(
  () =>
    registration.value?.status === 'PENDING' &&
    registration.value?.expires_at &&
    new Date(registration.value.expires_at).getTime() > Date.now(),
)

const canSimulate = computed(
  () =>
    payment.value?.status !== 'PAID' &&
    registration.value?.status === 'PENDING' &&
    reservationActive.value,
)

const isInactive = computed(() =>
  ['EXPIRED', 'CANCELLED'].includes(registration.value?.status),
)

const isBusy = computed(() => processing.value !== '')

async function load() {
  loading.value = true
  error.value = null

  try {
    const { data } = await api.get(`/payments/${route.params.id}`)
    payment.value = data.data
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Pembayaran tidak ditemukan.'
  } finally {
    loading.value = false
  }
}

async function simulate(success) {
  processing.value = success ? 'success' : 'failure'
  error.value = null
  notice.value = null

  try {
    const { data } = await api.post(`/payments/${route.params.id}/simulate`, { success })
    payment.value = data.data

    if (data.ticket_token) {
      ticketToken.value = data.ticket_token
    }

    notice.value = success
      ? 'Pembayaran simulasi berhasil. Tiket digital Anda sudah diterbitkan.'
      : 'Pembayaran simulasi gagal. Reservasi masih aktif dan dapat dicoba kembali.'
  } catch (err) {
    const payload = err.response?.data

    if (payload?.data) {
      payment.value = payload.data
    }

    error.value = payload?.message ?? 'Pembayaran gagal diproses.'
  } finally {
    processing.value = ''
  }
}

onMounted(load)
</script>

<template>
  <section class="payment-page" aria-labelledby="payment-title">
    <RouterLink :to="{ name: 'registrations' }" class="back-link">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M19 12H5M11 18l-6-6 6-6" />
      </svg>
      Registrasi saya
    </RouterLink>

    <header class="page-intro">
      <p class="eyebrow">Pembayaran simulasi</p>
      <h1 id="payment-title" class="page-intro__title">Selesaikan pembayaran</h1>
      <p class="page-intro__lead">
        Halaman ini meniru alur pembayaran tiket. Tidak ada transaksi uang nyata
        yang diproses.
      </p>
    </header>

    <div v-if="loading" class="payment-skeleton" aria-hidden="true">
      <div class="payment-skeleton__main">
        <AppSkeleton width="8rem" height="1.2rem" />
        <AppSkeleton width="50%" height="2.4rem" />
        <AppSkeleton height="1rem" />
        <AppSkeleton height="1rem" width="80%" />
        <AppSkeleton height="3rem" radius="var(--radius-full)" />
      </div>
      <AppSkeleton height="14rem" radius="var(--radius-xl)" />
    </div>

    <AppAlert v-else-if="!payment && error" variant="error" title="Pembayaran belum bisa dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
        <AppButton size="sm" :to="{ name: 'registrations' }">Registrasi saya</AppButton>
      </template>
    </AppAlert>

    <div v-else-if="payment" class="payment-layout">
      <div class="payment-main">
        <section class="payment-card" aria-labelledby="amount-title">
          <div class="payment-card__head">
            <div>
              <p id="amount-title" class="payment-card__label">Total pembayaran</p>
              <p class="payment-card__amount">{{ formatPrice(payment.amount) }}</p>
            </div>
            <AppBadge :tone="paymentTone" dot>{{ paymentStatusLabel(payment.status) }}</AppBadge>
          </div>

          <dl class="payment-facts">
            <div>
              <dt>Status registrasi</dt>
              <dd>
                <AppBadge :tone="registrationTone" size="sm">
                  {{ registrationStatusLabel(registration?.status) }}
                </AppBadge>
              </dd>
            </div>
            <div>
              <dt>Waktu pembayaran</dt>
              <dd>{{ payment.paid_at ? formatDateTime(payment.paid_at) : 'Belum dibayar' }}</dd>
            </div>
            <div v-if="registration?.expires_at">
              <dt>Batas reservasi</dt>
              <dd>{{ formatDateTime(registration.expires_at) }}</dd>
            </div>
          </dl>

          <p v-if="reservationActive" class="payment-countdown">
            <span>Sisa waktu pembayaran</span>
            <CountdownTimer :expires-at="registration.expires_at" />
          </p>

          <p v-else-if="registration?.status === 'PENDING'" class="payment-countdown is-expired">
            Reservasi kedaluwarsa pada {{ formatDateTime(registration.expires_at) }}.
          </p>

          <AppAlert v-if="notice" variant="success" class="payment-alert">{{ notice }}</AppAlert>
          <AppAlert v-if="error" variant="error" title="Pembayaran gagal" class="payment-alert">
            {{ error }}
          </AppAlert>

          <div v-if="payment.status === 'PAID'" class="payment-state payment-state--paid">
            <p class="payment-state__title">Pembayaran berhasil</p>
            <p class="payment-state__text">
              Tiket digital Anda sudah aktif.
              <template v-if="ticket?.ticket_code">
                Kode tiket <strong>{{ ticket.ticket_code }}</strong>.
              </template>
            </p>

            <p v-if="ticketToken" class="payment-token">
              Simpan token tiket berikut sekarang. Token hanya ditampilkan sekali.
              <code>{{ ticketToken }}</code>
            </p>

            <div class="payment-state__actions">
              <AppButton
                v-if="ticket?.id"
                :to="{ name: 'ticket-detail', params: { id: ticket.id } }"
              >
                Buka tiket digital
              </AppButton>
              <AppButton :to="{ name: 'registrations' }" variant="secondary">
                Registrasi saya
              </AppButton>
            </div>
          </div>

          <div v-else-if="isInactive" class="payment-state payment-state--inactive">
            <p class="payment-state__title">
              {{ registrationStatusLabel(registration?.status) }}
            </p>
            <p class="payment-state__text">
              Reservasi ini tidak dapat dibayar lagi. Silakan mendaftar ulang
              apabila kuota masih tersedia.
            </p>

            <AppButton
              v-if="event?.id"
              :to="{ name: 'event-detail', params: { id: event.id } }"
              variant="secondary"
            >
              Kembali ke event
            </AppButton>
          </div>

          <div v-else class="payment-actions">
            <p v-if="payment.status === 'FAILED'" class="payment-actions__note">
              Pembayaran terakhir gagal. Anda dapat mengulangi pembayaran selama
              reservasi masih aktif.
            </p>

            <p v-else class="payment-actions__note">
              Pilih salah satu simulasi di bawah untuk menguji hasil pembayaran.
            </p>

            <div class="payment-actions__buttons">
              <AppButton
                type="button"
                :loading="processing === 'success'"
                :disabled="!canSimulate || isBusy"
                @click="simulate(true)"
              >
                Simulasikan pembayaran berhasil
              </AppButton>

              <AppButton
                type="button"
                variant="secondary"
                :loading="processing === 'failure'"
                :disabled="!canSimulate || isBusy"
                @click="simulate(false)"
              >
                Simulasikan pembayaran gagal
              </AppButton>
            </div>
          </div>
        </section>
      </div>

      <aside class="payment-aside" aria-labelledby="event-summary-title">
        <section class="event-summary">
          <p class="event-summary__label">Ringkasan event</p>
          <h2 id="event-summary-title" class="event-summary__title">
            {{ event?.title ?? 'Event' }}
          </h2>
          <p class="event-summary__org">
            {{ event?.organization?.name ?? 'CampusEvent' }}
          </p>

          <dl class="event-summary__facts">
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
          </dl>

          <AppButton
            v-if="event?.id"
            :to="{ name: 'event-detail', params: { id: event.id } }"
            variant="secondary"
            block
          >
            Detail event
          </AppButton>
        </section>

        <p class="payment-aside__note">
          Pembayaran pada CampusEvent adalah simulasi untuk kebutuhan demonstrasi
          sistem. Tidak ada data kartu atau transaksi nyata yang diproses.
        </p>
      </aside>
    </div>
  </section>
</template>

<style scoped>
.payment-page {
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
  margin-bottom: 1.5rem;
}

.page-intro__title {
  margin: 0;
  font-size: clamp(1.75rem, 3.6vw, 2.4rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.1;
}

.page-intro__lead {
  max-width: 40rem;
  margin: 0.5rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.65;
}

.payment-skeleton,
.payment-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.5fr) minmax(0, 0.9fr);
  gap: 1.25rem;
  align-items: start;
}

.payment-skeleton__main {
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
  padding: 1.5rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
}

.payment-card,
.event-summary {
  padding: clamp(1.25rem, 3vw, 1.75rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.payment-card__head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--border);
}

.payment-card__label {
  margin: 0;
  color: var(--muted);
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.payment-card__amount {
  margin: 0.25rem 0 0;
  color: var(--text);
  font-size: clamp(1.75rem, 4vw, 2.4rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
}

.payment-facts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr));
  gap: 1rem;
  margin: 1.1rem 0 0;
}

.payment-facts dt {
  color: var(--muted);
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.payment-facts dd {
  margin: 0.3rem 0 0;
  font-size: var(--text-sm);
  font-weight: 500;
}

.payment-countdown {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.45rem;
  margin: 1.1rem 0 0;
  padding: 0.4rem 0.7rem;
  border-radius: var(--radius-sm);
  background: var(--warn-bg);
  color: var(--warn);
  font-size: var(--text-xs);
  font-weight: 600;
}

.payment-countdown.is-expired {
  background: var(--bg-subtle);
  color: var(--muted);
}

.payment-alert {
  margin-top: 1rem;
}

.payment-state {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  margin-top: 1.1rem;
  padding: 1rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface-muted);
}

.payment-state--paid {
  border-color: var(--ok-border);
  background: var(--ok-bg);
}

.payment-state__title {
  margin: 0;
  font-size: var(--text-base);
  font-weight: 700;
}

.payment-state__text {
  margin: 0;
  color: var(--text-soft);
  font-size: var(--text-sm);
  line-height: 1.6;
}

.payment-state__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  margin-top: 0.3rem;
}

.payment-token {
  margin: 0;
  padding: 0.6rem 0.7rem;
  border-radius: var(--radius-sm);
  background: rgb(255 255 255 / 70%);
  color: var(--text-soft);
  font-size: var(--text-xs);
  line-height: 1.55;
}

.payment-token code {
  display: block;
  margin-top: 0.35rem;
  padding: 0.35rem 0.5rem;
  border-radius: var(--radius-xs);
  background: var(--bg-subtle);
  font-size: 0.72rem;
  word-break: break-all;
}

.payment-actions {
  margin-top: 1.1rem;
}

.payment-actions__note {
  margin: 0 0 0.8rem;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.6;
}

.payment-actions__buttons {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.event-summary__label {
  margin: 0;
  color: var(--brand);
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}

.event-summary__title {
  margin: 0.4rem 0 0;
  font-size: var(--text-lg);
  font-weight: 700;
  letter-spacing: var(--tracking-tight);
  line-height: 1.3;
}

.event-summary__org {
  margin: 0.25rem 0 0;
  color: var(--muted);
  font-size: var(--text-xs);
}

.event-summary__facts {
  display: grid;
  gap: 0.7rem;
  margin: 1.1rem 0;
  padding: 1rem 0;
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
}

.event-summary__facts dt {
  color: var(--muted);
  font-size: 0.66rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.event-summary__facts dd {
  margin: 0.15rem 0 0;
  font-size: var(--text-sm);
  overflow-wrap: anywhere;
}

.payment-aside__note {
  margin: 0.85rem 0 0;
  color: var(--muted);
  font-size: var(--text-xs);
  line-height: 1.6;
}

@media (max-width: 820px) {
  .payment-skeleton,
  .payment-layout {
    grid-template-columns: 1fr;
  }

  .payment-aside {
    order: -1;
  }
}

@media (max-width: 560px) {
  .payment-actions__buttons {
    flex-direction: column;
  }

  .payment-actions__buttons :deep(.btn) {
    width: 100%;
  }
}
</style>
