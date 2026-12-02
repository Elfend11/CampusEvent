<script setup>
import { computed, nextTick, ref } from 'vue'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { formatDateTime } from '@/utils/format'

const auth = useAuthStore()
const token = ref('')
const loading = ref(false)
const error = ref(null)
const result = ref(null)
const tokenField = ref(null)

const ticketStatusLabels = {
  ACTIVE: 'Aktif',
  USED: 'Sudah digunakan',
  VOID: 'Dibatalkan',
}

const ticketStatusTones = {
  ACTIVE: 'green',
  USED: 'neutral',
  VOID: 'red',
}

const isValid = computed(() => Boolean(result.value?.valid))
const hasResult = computed(() => Boolean(result.value))

async function submit() {
  const value = token.value.trim()

  if (!value) {
    error.value = 'Masukkan token QR tiket.'
    return
  }

  loading.value = true
  error.value = null
  result.value = null

  try {
    const { data } = await api.post('/check-in/validate', { token: value })
    result.value = data
  } catch (err) {
    const payload = err.response?.data
    error.value = payload?.message ?? 'Check-in gagal.'
    result.value = payload?.data ? { data: payload.data, valid: false } : null
  } finally {
    loading.value = false
  }
}

async function reset() {
  token.value = ''
  error.value = null
  result.value = null

  await nextTick()
  tokenField.value?.focus()
}
</script>

<template>
  <section class="checkin-page" aria-labelledby="checkin-title">
    <header class="page-intro">
      <p class="eyebrow">{{ auth.hasRole('SUPER_ADMIN') ? 'Admin platform' : 'Petugas check-in' }}</p>
      <h1 id="checkin-title" class="page-intro__title">Validasi tiket</h1>
      <p class="page-intro__lead">
        Gunakan pemindai QR untuk mengisi token atau tempel tokennya, lalu validasi.
        Setiap tiket hanya dapat digunakan satu kali.
      </p>
    </header>

    <div class="checkin-layout">
      <div class="checkin-main">
        <form class="scan-card" @submit.prevent="submit">
          <div class="scan-card__head">
            <span class="scan-card__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 8V6.5A2.5 2.5 0 0 1 6.5 4H8" />
                <path d="M16 4h1.5A2.5 2.5 0 0 1 20 6.5V8" />
                <path d="M20 16v1.5a2.5 2.5 0 0 1-2.5 2.5H16" />
                <path d="M8 20H6.5A2.5 2.5 0 0 1 4 17.5V16" />
                <path d="M7 12h10" />
              </svg>
            </span>
            <div>
              <h2 class="scan-card__title">Masukkan token tiket</h2>
              <p class="scan-card__sub">Gunakan pemindai QR atau tempel token secara manual.</p>
            </div>
          </div>

          <div class="field">
            <label for="ticket-token">Token QR</label>
            <textarea
              id="ticket-token"
              ref="tokenField"
              v-model="token"
              rows="4"
              autocomplete="off"
              spellcheck="false"
              placeholder="Tempel token QR tiket di sini"
            ></textarea>
          </div>

          <div class="scan-card__actions">
            <AppButton type="submit" :loading="loading" :disabled="loading">
              {{ loading ? 'Memvalidasi…' : 'Validasi dan check-in' }}
            </AppButton>
            <AppButton type="button" variant="secondary" :disabled="loading" @click="reset">
              Bersihkan
            </AppButton>
          </div>
        </form>

        <AppAlert v-if="error && !hasResult" variant="error" title="Check-in gagal" class="checkin-alert">
          {{ error }}
        </AppAlert>

        <div v-if="isValid" class="result-card result-card--ok" role="status" aria-live="polite">
          <div class="result-card__head">
            <span class="result-card__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="8.5" />
                <path d="m8.5 12.2 2.4 2.4 4.6-4.8" />
              </svg>
            </span>
            <div>
              <p class="result-card__title">Check-in berhasil</p>
              <p class="result-card__sub">Tiket valid dan tercatat pada event ini.</p>
            </div>
          </div>

          <dl class="result-facts">
            <div>
              <dt>Peserta</dt>
              <dd>{{ result.data?.owner?.name ?? '-' }}</dd>
            </div>
            <div>
              <dt>Event</dt>
              <dd>{{ result.data?.event?.title ?? '-' }}</dd>
            </div>
            <div>
              <dt>Kode tiket</dt>
              <dd><code>{{ result.data?.ticket_code ?? '-' }}</code></dd>
            </div>
            <div>
              <dt>Waktu check-in</dt>
              <dd>{{ formatDateTime(result.data?.attendance?.checked_in_at) }}</dd>
            </div>
          </dl>

          <AppButton type="button" variant="secondary" @click="reset">
            Check-in tiket berikutnya
          </AppButton>
        </div>

        <div v-else-if="hasResult" class="result-card result-card--invalid" role="alert">
          <div class="result-card__head">
            <span class="result-card__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                <circle cx="12" cy="12" r="8.5" />
                <path d="M12 8v5" />
                <circle cx="12" cy="16.4" r="0.9" fill="currentColor" stroke="none" />
              </svg>
            </span>
            <div>
              <p class="result-card__title">Tiket tidak dapat digunakan</p>
              <p class="result-card__sub">{{ error ?? 'Periksa kembali token tiket.' }}</p>
            </div>
          </div>

          <dl class="result-facts">
            <div>
              <dt>Peserta</dt>
              <dd>{{ result.data?.owner?.name ?? '-' }}</dd>
            </div>
            <div>
              <dt>Event</dt>
              <dd>{{ result.data?.event?.title ?? '-' }}</dd>
            </div>
            <div>
              <dt>Kode tiket</dt>
              <dd><code>{{ result.data?.ticket_code ?? '-' }}</code></dd>
            </div>
            <div>
              <dt>Status tiket</dt>
              <dd>
                <AppBadge :tone="ticketStatusTones[result.data?.status] ?? 'neutral'" size="sm">
                  {{ ticketStatusLabels[result.data?.status] ?? result.data?.status ?? '-' }}
                </AppBadge>
              </dd>
            </div>
          </dl>

          <AppButton type="button" variant="secondary" @click="reset">
            Coba tiket lain
          </AppButton>
        </div>

        <div v-else class="checkin-idle">
          <span class="checkin-idle__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
              <path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v1.7a2.8 2.8 0 0 0 0 5.6v1.7a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-1.7a2.8 2.8 0 0 0 0-5.6z" />
              <path d="M9 9.5v5" stroke-dasharray="1 2.4" />
            </svg>
          </span>
          <p class="checkin-idle__title">Belum ada tiket divalidasi</p>
          <p class="checkin-idle__text">
            Hasil validasi akan muncul di sini, lengkap dengan identitas peserta dan
            waktu check-in.
          </p>
        </div>
      </div>

      <aside class="checkin-aside" aria-labelledby="officer-tips-title">
        <h2 id="officer-tips-title" class="checkin-aside__title">Panduan singkat</h2>
        <ol class="checkin-steps">
          <li>Pastikan token berasal dari tiket event yang sedang berlangsung.</li>
          <li>Validasi hanya sekali per tiket. Token yang sudah dipakai akan ditolak.</li>
          <li>Jika tiket ditolak, cocokkan identitas peserta sebelum mengarahkan ke meja bantuan.</li>
        </ol>

        <p class="checkin-aside__note">
          Akses tersedia bagi SUPER_ADMIN dan petugas CHECK_IN_OFFICER. Petugas hanya
          dapat memvalidasi tiket untuk event yang ditugaskan.
        </p>
      </aside>
    </div>
  </section>
</template>

<style scoped>
.checkin-page {
  width: 100%;
  max-width: var(--container-narrow);
  margin: 0 auto;
}

.page-intro {
  margin-bottom: 1.5rem;
}

.page-intro__title {
  margin: 0;
  font-size: clamp(1.75rem, 3.4vw, 2.35rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.1;
}

.page-intro__lead {
  max-width: 42rem;
  margin: 0.45rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.65;
}

.checkin-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.5fr) minmax(0, 0.8fr);
  gap: 1.25rem;
  align-items: start;
}

.checkin-main {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  min-width: 0;
}

.scan-card,
.result-card,
.checkin-idle,
.checkin-aside {
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.scan-card {
  padding: clamp(1.25rem, 3vw, 1.75rem);
}

.scan-card__head {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.scan-card__icon {
  display: grid;
  width: 2.7rem;
  height: 2.7rem;
  flex-shrink: 0;
  place-items: center;
  border-radius: var(--radius-md);
  background: var(--brand-50);
  color: var(--brand);
}

.scan-card__title {
  margin: 0;
  font-size: var(--text-base);
  font-weight: 700;
}

.scan-card__sub {
  margin: 0.15rem 0 0;
  color: var(--muted);
  font-size: var(--text-xs);
}

.scan-card :deep(.field label) {
  color: var(--text-soft);
  font-size: var(--text-xs);
  font-weight: 600;
}

.scan-card :deep(.field textarea) {
  width: 100%;
  min-height: 7rem;
  padding: 0.7rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: var(--text-sm);
  resize: vertical;
  transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
}

.scan-card :deep(.field textarea:focus) {
  border-color: var(--brand-300);
  outline: none;
  box-shadow: 0 0 0 4px rgb(20 184 166 / 12%);
}

.scan-card__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  margin-top: 0.9rem;
}

.checkin-alert {
  margin: 0;
}

.result-card {
  padding: clamp(1.25rem, 3vw, 1.75rem);
}

.result-card--ok {
  border-color: var(--ok-border);
  background: var(--ok-bg);
}

.result-card--invalid {
  border-color: var(--error-border);
  background: var(--error-bg);
}

.result-card__head {
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
}

.result-card__icon {
  display: grid;
  width: 2.6rem;
  height: 2.6rem;
  flex-shrink: 0;
  place-items: center;
  border-radius: 50%;
  background: rgb(255 255 255 / 70%);
}

.result-card--ok .result-card__icon {
  color: var(--ok);
}

.result-card--invalid .result-card__icon {
  color: var(--error);
}

.result-card__title {
  margin: 0;
  font-size: var(--text-lg);
  font-weight: 700;
  letter-spacing: var(--tracking-tight);
}

.result-card__sub {
  margin: 0.2rem 0 0;
  color: var(--text-soft);
  font-size: var(--text-sm);
  line-height: 1.5;
}

.result-facts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr));
  gap: 0.9rem;
  margin: 1.1rem 0;
  padding: 1rem 0;
  border-top: 1px solid rgb(15 23 42 / 8%);
  border-bottom: 1px solid rgb(15 23 42 / 8%);
}

.result-facts dt {
  color: var(--muted);
  font-size: 0.66rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.result-facts dd {
  margin: 0.2rem 0 0;
  color: var(--text);
  font-size: var(--text-sm);
  font-weight: 500;
  overflow-wrap: anywhere;
}

.result-facts code {
  padding: 0.15rem 0.4rem;
  border-radius: var(--radius-xs);
  background: rgb(255 255 255 / 70%);
  font-size: 0.75rem;
  word-break: break-all;
}

.checkin-idle {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: clamp(1.75rem, 5vw, 2.75rem) 1.5rem;
  border-style: dashed;
  text-align: center;
}

.checkin-idle__icon {
  display: grid;
  width: 3.2rem;
  height: 3.2rem;
  place-items: center;
  margin-bottom: 0.8rem;
  border-radius: var(--radius-lg);
  background: var(--bg-subtle);
  color: var(--muted);
}

.checkin-idle__title {
  margin: 0;
  font-size: var(--text-base);
  font-weight: 700;
}

.checkin-idle__text {
  max-width: 26rem;
  margin: 0.35rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.6;
}

.checkin-aside {
  padding: 1.35rem;
}

.checkin-aside__title {
  margin: 0 0 0.75rem;
  font-size: var(--text-base);
  font-weight: 700;
}

.checkin-steps {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
  margin: 0;
  padding-left: 1.1rem;
  color: var(--text-soft);
  font-size: var(--text-sm);
  line-height: 1.6;
}

.checkin-steps li::marker {
  color: var(--brand);
  font-weight: 700;
}

.checkin-aside__note {
  margin: 1rem 0 0;
  padding-top: 0.9rem;
  border-top: 1px solid var(--border);
  color: var(--muted);
  font-size: var(--text-xs);
  line-height: 1.6;
}

@media (max-width: 860px) {
  .checkin-layout {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 520px) {
  .scan-card__actions :deep(.btn) {
    flex: 1 1 100%;
  }
}
</style>
