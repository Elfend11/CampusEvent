<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'

import CountdownTimer from '@/components/CountdownTimer.vue'
import CategoryIcon from '@/components/events/CategoryIcon.vue'
import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { categoryMeta } from '@/utils/categories'
import {
  formatDateTime,
  formatEventDate,
  formatEventTime,
  formatPrice,
  registrationStatusLabel,
} from '@/utils/format'

const route = useRoute()
const auth = useAuthStore()

const event = ref(null)
const registration = ref(null)
const ticketToken = ref(null)
const loading = ref(false)
const registering = ref(false)
const error = ref(null)
const actionError = ref(null)
const registrationError = ref(null)
const soldOutMessage = ref(null)
const message = ref(null)

const meta = computed(() => categoryMeta(event.value?.category))
const canRegister = computed(() => auth.hasRole('STUDENT'))

const capacity = computed(() => Number(event.value?.capacity) || 0)
const available = computed(() => Number(event.value?.available_quota) || 0)

const quotaPercent = computed(() => {
  if (!capacity.value) {
    return 0
  }

  const used = Math.min(capacity.value, Math.max(0, capacity.value - available.value))

  return Math.round((used / capacity.value) * 100)
})

const isLowQuota = computed(
  () => available.value > 0 && capacity.value > 0 && available.value / capacity.value <= 0.15,
)

const description = computed(() => {
  if (!event.value?.description) {
    return ''
  }

  return String(event.value.description)
    .replace(/\s*\[DEMO:[^\]]*\]/gi, '')
    .trim()
})

const statusTone = computed(() => {
  const status = registration.value?.status

  return (
    {
      PENDING: 'amber',
      CONFIRMED: 'green',
      EXPIRED: 'neutral',
      CANCELLED: 'red',
    }[status] ?? 'neutral'
  )
})

const reservationActive = computed(
  () =>
    registration.value?.status === 'PENDING' &&
    registration.value?.expires_at &&
    new Date(registration.value.expires_at).getTime() > Date.now(),
)

const registrationClosedReason = computed(() => {
  if (!event.value) {
    return null
  }

  if (event.value.status !== 'PUBLISHED') {
    return 'Event ini belum dibuka untuk pendaftaran.'
  }

  const now = Date.now()

  if (now < new Date(event.value.registration_start).getTime()) {
    return `Pendaftaran dibuka pada ${formatDateTime(event.value.registration_start)}.`
  }

  if (now > new Date(event.value.registration_end).getTime()) {
    return 'Pendaftaran sudah ditutup.'
  }

  if (event.value.available_quota <= 0) {
    return 'Kuota tiket sudah habis.'
  }

  return null
})

function eventLoadErrorMessage(err) {
  const status = err.response?.status

  if (status === 401) {
    return 'Sesi Anda tidak valid. Silakan masuk kembali untuk melanjutkan.'
  }

  if (status === 403) {
    return 'Anda tidak memiliki izin untuk melihat event ini.'
  }

  if (status === 404) {
    return 'Event tidak ditemukan atau tidak tersedia.'
  }

  if (status === 409) {
    return 'Informasi event berubah. Muat ulang halaman untuk mencoba lagi.'
  }

  if (status >= 500) {
    return 'Event belum dapat dimuat. Silakan coba lagi.'
  }

  return err.response?.data?.message ?? 'Event tidak ditemukan.'
}

async function load(options = {}) {
  const silent = options?.silent === true

  if (!silent) {
    loading.value = true
  }

  error.value = null

  try {
    const { data } = await api.get(`/events/${route.params.id}`)
    event.value = data.data
  } catch (err) {
    if (!silent) {
      error.value = eventLoadErrorMessage(err)
    }
  } finally {
    if (!silent) {
      loading.value = false
    }
  }
}

function firstValidationMessage(errors) {
  if (!errors || typeof errors !== 'object') {
    return ''
  }

  for (const value of Object.values(errors)) {
    const candidate = Array.isArray(value) ? value.find((item) => typeof item === 'string') : value

    if (typeof candidate === 'string' && candidate.trim()) {
      return candidate.trim()
    }
  }

  return ''
}

function parseRegistrationError(err) {
  const status = err.response?.status
  const data = err.response?.data
  const backendMessage = typeof data?.message === 'string' ? data.message.trim() : ''
  const fallback = 'Pendaftaran tidak berhasil. Silakan coba lagi.'

  if (!err.response) {
    return {
      type: 'ERROR',
      message: 'Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.',
    }
  }

  if (status >= 500) {
    return { type: 'ERROR', message: fallback }
  }

  if (status === 409 && /kuota|habis|sold/i.test(backendMessage)) {
    return { type: 'SOLD_OUT', message: backendMessage }
  }

  const statusMessages = {
    401: 'Sesi Anda berakhir. Silakan masuk kembali untuk mendaftar.',
    403: 'Akun Anda tidak memiliki izin untuk mendaftar pada event ini.',
    404: 'Event tidak ditemukan atau tidak tersedia untuk pendaftaran.',
    409: 'Status pendaftaran berubah. Muat ulang halaman sebelum mencoba lagi.',
  }

  return {
    type: status === 409 ? 'CONFLICT' : 'ERROR',
    message:
      backendMessage ||
      firstValidationMessage(data?.errors) ||
      statusMessages[status] ||
      fallback,
  }
}

async function loadRegistration() {
  if (!auth.isAuthenticated) {
    return
  }

  registrationError.value = null

  try {
    const { data } = await api.get('/registrations', {
      params: { event_id: route.params.id },
    })
    registration.value = data.data[0] ?? null
  } catch (err) {
    registration.value = null
    registrationError.value = err.response?.status === 401
      ? 'Sesi Anda berakhir. Silakan masuk kembali untuk melihat status pendaftaran.'
      : err.response?.status === 403
        ? 'Anda tidak memiliki izin untuk melihat status pendaftaran ini.'
        : err.response?.data?.message ??
          'Status pendaftaran Anda belum dapat dimuat. Muat ulang halaman untuk mencoba lagi.'
  }
}

async function register() {
  if (registering.value || soldOutMessage.value) {
    return
  }

  if (!canRegister.value) {
    actionError.value = 'Pendaftaran tersedia untuk akun dengan role mahasiswa (STUDENT).'
    return
  }

  registering.value = true
  actionError.value = null
  soldOutMessage.value = null
  message.value = null
  ticketToken.value = null

  try {
    const { data } = await api.post('/registrations', { event_id: event.value.id })
    registration.value = data.data
    ticketToken.value = data.data.ticket_token

    message.value =
      data.data.status === 'CONFIRMED'
        ? 'Pendaftaran berhasil. Tiket Anda sudah diterbitkan.'
        : 'Reservasi berhasil. Selesaikan pembayaran sebelum waktu habis.'

    await load()
  } catch (err) {
    const failure = parseRegistrationError(err)

    if (failure.type === 'SOLD_OUT') {
      soldOutMessage.value = failure.message
      message.value = null

      await load({ silent: true })
      await loadRegistration()
    } else {
      actionError.value = failure.message

      if (err.response?.status === 409) {
        await loadRegistration()
      }
    }
  } finally {
    registering.value = false
  }
}

onMounted(async () => {
  await load()
  await loadRegistration()
})
</script>

<template>
  <section class="detail-page" aria-labelledby="event-title">
    <RouterLink :to="{ name: 'events' }" class="back-link">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M19 12H5M11 18l-6-6 6-6" />
      </svg>
      Semua event
    </RouterLink>

    <div v-if="loading" class="detail-skeleton" aria-hidden="true">
      <div class="detail-skeleton__hero">
        <AppSkeleton width="8rem" height="1.5rem" radius="var(--radius-full)" />
        <AppSkeleton width="72%" height="2.6rem" />
        <AppSkeleton width="48%" height="1rem" />
      </div>
      <div class="detail-skeleton__layout">
        <div class="detail-skeleton__main">
          <AppSkeleton height="1.5rem" width="9rem" />
          <AppSkeleton height="0.9rem" />
          <AppSkeleton height="0.9rem" />
          <AppSkeleton height="0.9rem" width="82%" />
          <AppSkeleton height="7rem" />
        </div>
        <AppSkeleton height="18rem" radius="var(--radius-xl)" />
      </div>
    </div>

    <AppAlert
      v-else-if="!event && error"
      variant="error"
      title="Event belum bisa dimuat"
    >
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
        <AppButton size="sm" :to="{ name: 'events' }">Jelajahi event</AppButton>
      </template>
    </AppAlert>

    <template v-else-if="event">
      <header
        class="detail-hero"
        :style="{ '--cat-color': meta.color, '--cat-soft': meta.soft }"
      >
        <div class="detail-hero__copy">
          <span class="detail-hero__category" :title="meta.raw || meta.label">
            <CategoryIcon :name="meta.icon" :size="16" />
            {{ meta.label }}
          </span>

          <h1 id="event-title" class="detail-hero__title">{{ event.title }}</h1>

          <p class="detail-hero__org">
            <span>{{ event.organization?.name ?? 'CampusEvent' }}</span>
            <span class="detail-hero__dot" aria-hidden="true"></span>
            <span>{{ event.location || 'Lokasi menyusul' }}</span>
          </p>

          <ul class="detail-hero__facts">
            <li>
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                <rect x="4" y="5.5" width="16" height="14" rx="3" />
                <path d="M8 3.5v4M16 3.5v4M4 10h16" />
              </svg>
              {{ formatEventDate(event.event_start) }}
            </li>
            <li>
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                <circle cx="12" cy="12" r="8.5" />
                <path d="M12 7.5V12l3 1.8" />
              </svg>
              {{ formatEventTime(event.event_start) }}
            </li>
            <li class="detail-hero__price" :class="{ 'is-free': event.is_free }">
              {{ formatPrice(event.ticket_price) }}
            </li>
          </ul>
        </div>

        <div class="detail-hero__art" aria-hidden="true">
          <span class="detail-hero__pattern"></span>
          <CategoryIcon :name="meta.icon" :size="120" />
        </div>
      </header>

      <div class="detail-layout">
        <div class="detail-main">
          <section class="detail-block" aria-labelledby="about-title">
            <h2 id="about-title" class="detail-block__title">Tentang event</h2>
            <p v-if="description" class="detail-description">{{ description }}</p>
            <p v-else class="detail-description detail-description--empty">
              Deskripsi event belum ditambahkan oleh penyelenggara.
            </p>
          </section>

          <section class="detail-block" aria-labelledby="schedule-title">
            <h2 id="schedule-title" class="detail-block__title">Jadwal dan lokasi</h2>

            <dl class="detail-facts">
              <div class="detail-fact">
                <dt>Mulai event</dt>
                <dd>{{ formatDateTime(event.event_start) }}</dd>
              </div>
              <div class="detail-fact">
                <dt>Selesai event</dt>
                <dd>{{ formatDateTime(event.event_end) }}</dd>
              </div>
              <div class="detail-fact">
                <dt>Pendaftaran dibuka</dt>
                <dd>{{ formatDateTime(event.registration_start) }}</dd>
              </div>
              <div class="detail-fact">
                <dt>Pendaftaran ditutup</dt>
                <dd>{{ formatDateTime(event.registration_end) }}</dd>
              </div>
              <div class="detail-fact detail-fact--wide">
                <dt>Lokasi</dt>
                <dd>{{ event.location || 'Lokasi menyusul' }}</dd>
              </div>
              <div class="detail-fact detail-fact--wide">
                <dt>Penyelenggara</dt>
                <dd>{{ event.organization?.name ?? 'CampusEvent' }}</dd>
              </div>
            </dl>
          </section>

          <section class="detail-block" aria-labelledby="quota-title">
            <div class="detail-block__head">
              <h2 id="quota-title" class="detail-block__title">Ketersediaan tiket</h2>
              <span class="detail-quota" :class="{ 'is-low': isLowQuota }">
                {{ available }} dari {{ capacity }} tersisa
              </span>
            </div>

            <span
              class="quota-bar"
              role="progressbar"
              :aria-label="`Kuota terisi ${quotaPercent} persen`"
              aria-valuemin="0"
              aria-valuemax="100"
              :aria-valuenow="quotaPercent"
            >
              <span :style="{ width: `${quotaPercent}%` }"></span>
            </span>

            <p class="detail-quota-note">
              <template v-if="available > 0">
                {{ quotaPercent }}% kuota sudah terisi. Pendaftaran ditutup lebih awal jika tiket habis.
              </template>
              <template v-else>
                Seluruh kuota tiket sudah terisi. Pantau kembali jika ada pembatalan.
              </template>
            </p>
          </section>
        </div>

        <aside class="detail-aside" aria-labelledby="signup-title">
          <div class="signup-card">
            <div class="signup-card__head">
              <div>
                <p class="signup-card__label">Harga tiket</p>
                <p class="signup-card__price" :class="{ 'is-free': event.is_free }">
                  {{ formatPrice(event.ticket_price) }}
                </p>
              </div>
              <AppBadge v-if="event.status !== 'PUBLISHED'" tone="neutral" size="sm">
                {{ event.status }}
              </AppBadge>
              <AppBadge v-else-if="registration" :tone="statusTone" size="sm" dot>
                {{ registrationStatusLabel(registration.status) }}
              </AppBadge>
            </div>

            <h2 id="signup-title" class="signup-card__title">Pendaftaran</h2>

            <template v-if="!auth.isAuthenticated">
              <p v-if="registrationClosedReason" class="signup-card__closed">
                {{ registrationClosedReason }}
              </p>
              <template v-else>
                <p class="signup-card__text">
                  Masuk dengan akun mahasiswa untuk mendaftar event ini dan mendapatkan tiket digital.
                </p>

                <AppButton
                  :to="{ name: 'login', query: { redirect: route.fullPath } }"
                  block
                >
                  Masuk untuk mendaftar
                </AppButton>
              </template>
            </template>

            <template v-else>
              <AppAlert
                v-if="registrationError"
                variant="error"
                title="Status pendaftaran tidak termuat"
              >
                {{ registrationError }}
              </AppAlert>
              <AppAlert v-else-if="actionError" variant="error" title="Pendaftaran gagal">
                {{ actionError }}
              </AppAlert>
              <AppAlert v-else-if="message" variant="success">{{ message }}</AppAlert>

              <div v-if="soldOutMessage" class="signup-state signup-state--soldout" role="alert">
                <p class="signup-state__title">Tiket sudah habis</p>
                <p class="signup-state__line">{{ soldOutMessage }}</p>
                <span class="signup-soldout__note">
                  Pendaftaran tidak berhasil. Pilih event lain atau kembali ke halaman event untuk
                  melihat ketersediaan terbaru.
                </span>
                <AppButton :to="{ name: 'events' }" variant="secondary" block>
                  Kembali ke halaman event
                </AppButton>
              </div>

              <template v-else>
                <div v-if="registration?.status === 'CONFIRMED'" class="signup-state signup-state--confirmed">
                  <p class="signup-state__title">Tiket Anda sudah aktif</p>
                  <p v-if="registration.ticket?.ticket_code" class="signup-state__line">
                    Kode tiket
                    <strong>{{ registration.ticket.ticket_code }}</strong>
                  </p>

                  <p v-if="ticketToken" class="signup-token">
                    Simpan token tiket berikut sekarang. Token hanya ditampilkan sekali.
                    <code>{{ ticketToken }}</code>
                  </p>

                  <AppButton
                    v-if="registration.ticket?.id"
                    :to="{ name: 'ticket-detail', params: { id: registration.ticket.id } }"
                    block
                  >
                    Buka tiket digital
                  </AppButton>
                  <AppButton :to="{ name: 'registrations' }" variant="secondary" block>
                    Registrasi saya
                  </AppButton>
                </div>

                <div v-else-if="reservationActive" class="signup-state signup-state--pending">
                  <p class="signup-state__title">Reservasi aktif</p>
                  <p class="signup-state__line">
                    Sisa waktu pembayaran
                    <CountdownTimer :expires-at="registration.expires_at" />
                  </p>

                  <AppButton
                    v-if="registration.payment"
                    :to="{ name: 'payment', params: { id: registration.payment.id } }"
                    block
                  >
                    Bayar sekarang
                  </AppButton>
                  <p v-else class="signup-card__text">
                    Pembayaran belum tersedia untuk reservasi ini.
                  </p>

                  <AppButton :to="{ name: 'registrations' }" variant="secondary" block>
                    Lihat registrasi
                  </AppButton>
                </div>

                <template v-else>
                  <p v-if="registration" class="signup-card__text">
                    Registrasi sebelumnya berstatus
                    <strong>{{ registrationStatusLabel(registration.status) }}</strong>.
                    Anda dapat mendaftar kembali selama kuota tersedia.
                  </p>

                  <p v-if="registrationClosedReason" class="signup-card__closed">
                    {{ registrationClosedReason }}
                  </p>

                  <p v-else-if="!canRegister" class="signup-card__closed">
                    Gunakan akun dengan role mahasiswa (STUDENT) untuk mendaftar event ini.
                  </p>

                  <AppButton
                    v-else-if="canRegister"
                    type="button"
                    :loading="registering"
                    block
                    @click="register"
                  >
                    {{ registering ? 'Memproses…' : 'Daftar sekarang' }}
                  </AppButton>
                </template>
              </template>
            </template>

            <ul class="signup-notes">
              <li>
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="m8.5 12.2 2.4 2.4 4.6-4.8" />
                  <circle cx="12" cy="12" r="8.5" />
                </svg>
                Tiket digital terbit otomatis setelah pendaftaran atau pembayaran berhasil.
              </li>
              <li>
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 21s6.5-5.4 6.5-10a6.5 6.5 0 1 0-13 0C5.5 15.6 12 21 12 21z" />
                  <circle cx="12" cy="11" r="2.4" />
                </svg>
                Tunjukkan QR tiket di pintu masuk untuk check-in sekali pakai.
              </li>
            </ul>
          </div>

          <p v-if="canRegister" class="detail-aside__link">
            <RouterLink :to="{ name: 'registrations' }">Lihat semua registrasi saya</RouterLink>
          </p>
        </aside>
      </div>
    </template>
  </section>
</template>

<style scoped>
.detail-page {
  width: 100%;
}

.back-link {
  display: inline-flex;
  min-height: 44px;
  align-items: center;
  gap: 0.4rem;
  margin-bottom: 1rem;
  color: var(--muted);
  font-size: var(--text-sm);
  font-weight: 600;
  transition: color var(--transition-fast);
}

.back-link:hover {
  color: var(--brand-700);
}

.detail-skeleton {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.detail-skeleton__hero {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
  padding: clamp(1.5rem, 4vw, 2.5rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-2xl);
  background: var(--surface);
}

.detail-skeleton__layout {
  display: grid;
  grid-template-columns: minmax(0, 1.6fr) minmax(0, 0.9fr);
  gap: 1.5rem;
}

.detail-skeleton__main {
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
  padding: 1.5rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
}

.detail-hero {
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 1rem;
  overflow: hidden;
  padding: clamp(1.5rem, 4vw, 2.75rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-2xl);
  background:
    radial-gradient(circle at 12% 0%, rgb(255 255 255 / 60%), transparent 55%),
    var(--cat-soft);
}

.detail-hero__copy {
  position: relative;
  z-index: 1;
  min-width: 0;
}

.detail-hero__category {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.28rem 0.7rem;
  border: 1px solid var(--cat-color);
  border-radius: var(--radius-full);
  background: rgb(255 255 255 / 72%);
  color: var(--cat-color);
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.detail-hero__title {
  max-width: 22ch;
  margin: 0.8rem 0 0;
  font-size: clamp(1.75rem, 4vw, 2.9rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.08;
  overflow-wrap: anywhere;
}

.detail-hero__org {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
  margin: 0.75rem 0 0;
  color: var(--text-soft);
  font-size: var(--text-sm);
}

.detail-hero__dot {
  width: 4px;
  height: 4px;
  border-radius: 50%;
  background: var(--cat-color);
  opacity: 0.6;
}

.detail-hero__facts {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin: 1.25rem 0 0;
  padding: 0;
  list-style: none;
}

.detail-hero__facts li {
  display: inline-flex;
  min-height: 36px;
  align-items: center;
  gap: 0.4rem;
  padding: 0.35rem 0.75rem;
  border-radius: var(--radius-full);
  background: rgb(255 255 255 / 78%);
  color: var(--text-soft);
  font-size: var(--text-xs);
  font-weight: 600;
}

.detail-hero__facts svg {
  color: var(--cat-color);
}

.detail-hero__price {
  color: var(--text) !important;
  font-weight: 800 !important;
}

.detail-hero__price.is-free {
  color: var(--cat-color) !important;
}

.detail-hero__art {
  position: relative;
  display: grid;
  width: clamp(5rem, 14vw, 9rem);
  place-items: center;
  color: var(--cat-color);
}

.detail-hero__pattern {
  position: absolute;
  inset: -2rem;
  background-image: radial-gradient(currentColor 1.2px, transparent 1.2px);
  background-size: 18px 18px;
  opacity: 0.14;
}

.detail-hero__art :deep(svg) {
  position: relative;
  opacity: 0.4;
}

.detail-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.6fr) minmax(0, 0.9fr);
  gap: 1.5rem;
  align-items: start;
  margin-top: 1.5rem;
}

.detail-main {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  min-width: 0;
}

.detail-block {
  padding: clamp(1.25rem, 3vw, 1.75rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.detail-block__head {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.75rem;
}

.detail-block__title {
  margin: 0 0 0.75rem;
  font-size: var(--text-lg);
  font-weight: 700;
  letter-spacing: var(--tracking-tight);
}

.detail-block__head .detail-block__title {
  margin-bottom: 0;
}

.detail-description {
  margin: 0;
  color: var(--text-soft);
  font-size: var(--text-sm);
  line-height: 1.75;
  white-space: pre-line;
}

.detail-description--empty {
  color: var(--muted);
  font-style: italic;
}

.detail-facts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr));
  gap: 1rem;
  margin: 0;
}

.detail-fact--wide {
  grid-column: 1 / -1;
}

.detail-fact dt {
  color: var(--muted);
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.detail-fact dd {
  margin: 0.25rem 0 0;
  color: var(--text);
  font-size: var(--text-sm);
  font-weight: 500;
  overflow-wrap: anywhere;
}

.detail-quota {
  color: var(--muted);
  font-size: var(--text-xs);
  font-weight: 600;
}

.detail-quota.is-low {
  color: var(--warn);
}

.quota-bar {
  display: block;
  height: 8px;
  overflow: hidden;
  border-radius: var(--radius-full);
  background: var(--bg-subtle);
}

.quota-bar > span {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: var(--brand);
  transition: width var(--transition-base);
}

.quota-bar > span[style*='100%'] {
  background: var(--warn);
}

.detail-quota-note {
  margin: 0.65rem 0 0;
  color: var(--muted);
  font-size: var(--text-xs);
  line-height: 1.6;
}

.detail-aside {
  position: sticky;
  top: calc(var(--header-height) + 1rem);
  min-width: 0;
}

.signup-card {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  padding: 1.35rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-md);
}

.signup-card__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  padding-bottom: 0.9rem;
  border-bottom: 1px solid var(--border);
}

.signup-card__label {
  margin: 0;
  color: var(--muted);
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.signup-card__price {
  margin: 0.2rem 0 0;
  color: var(--text);
  font-size: 1.5rem;
  font-weight: 800;
  letter-spacing: var(--tracking-tight);
}

.signup-card__price.is-free {
  color: var(--brand-700);
}

.signup-card__title {
  margin: 0;
  font-size: var(--text-base);
  font-weight: 700;
}

.signup-card__text {
  margin: 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.6;
}

.signup-card__closed {
  margin: 0;
  padding: 0.65rem 0.75rem;
  border-radius: var(--radius-sm);
  background: var(--warn-bg);
  color: var(--warn);
  font-size: var(--text-xs);
  font-weight: 600;
  line-height: 1.5;
}

.signup-soldout__note {
  display: block;
  margin-top: 0.35rem;
  color: var(--warn);
  font-size: var(--text-xs);
  line-height: 1.5;
}

.signup-state {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  padding: 0.85rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface-muted);
}

.signup-state--confirmed {
  border-color: var(--ok-border);
  background: var(--ok-bg);
}

.signup-state--pending {
  border-color: var(--warn-border);
  background: var(--warn-bg);
}

.signup-state--soldout {
  border-color: var(--warn-border);
  background: var(--warn-bg);
}

.signup-state__title {
  margin: 0;
  font-size: var(--text-sm);
  font-weight: 700;
}

.signup-state__line {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.4rem;
  margin: 0;
  color: var(--text-soft);
  font-size: var(--text-xs);
}

.signup-token {
  margin: 0;
  padding: 0.6rem;
  border-radius: var(--radius-sm);
  background: rgb(255 255 255 / 70%);
  color: var(--text-soft);
  font-size: var(--text-xs);
  line-height: 1.55;
}

.signup-token code {
  display: block;
  margin-top: 0.35rem;
  padding: 0.35rem 0.5rem;
  border-radius: var(--radius-xs);
  background: var(--bg-subtle);
  font-size: 0.72rem;
  word-break: break-all;
}

.signup-notes {
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
  margin: 0.25rem 0 0;
  padding: 0.9rem 0 0;
  border-top: 1px solid var(--border);
  list-style: none;
}

.signup-notes li {
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
  color: var(--muted);
  font-size: var(--text-xs);
  line-height: 1.5;
}

.signup-notes svg {
  flex-shrink: 0;
  margin-top: 0.1rem;
  color: var(--brand);
}

.detail-aside__link {
  margin: 0.9rem 0 0;
  text-align: center;
  font-size: var(--text-xs);
  font-weight: 600;
}

.detail-aside__link a {
  color: var(--brand-700);
}

.detail-aside__link a:hover {
  color: var(--brand);
}

@media (max-width: 900px) {
  .detail-layout,
  .detail-skeleton__layout {
    grid-template-columns: 1fr;
  }

  .detail-aside {
    position: static;
    order: -1;
  }
}

@media (max-width: 640px) {
  .detail-hero {
    grid-template-columns: 1fr;
  }

  .detail-hero__art {
    display: none;
  }

  .detail-hero__title {
    font-size: clamp(1.6rem, 7vw, 2.1rem);
  }

  .signup-card {
    padding: 1.1rem;
  }
}
</style>
