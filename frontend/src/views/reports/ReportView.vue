<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import {
  formatCurrencyAmount,
  formatDateTime,
  paymentStatusLabel,
  registrationStatusLabel,
} from '@/utils/format'

const route = useRoute()
const auth = useAuthStore()

const activeTab = ref('registrations')
const search = ref('')
const status = ref('')
const page = ref(1)
const report = ref(null)
const loading = ref(false)
const error = ref(null)
const canSearchParticipantEmail = computed(
  () => auth.isCio,
)

// Staff can open event reports, but event management is CIO-only. Send them
// back to their Staff workspace instead of a route the guard would reject.
const backTarget = computed(() =>
  auth.isCio ? { name: 'manage-events' } : { name: 'staff-organizations' },
)

const hasFilters = computed(
  () => Boolean(search.value.trim()) || (activeTab.value === 'registrations' && Boolean(status.value)),
)

const canCancelRegistrations = computed(() => auth.isCio)
const cancelTarget = ref(null)
const cancelReason = ref('')
const cancelling = ref(false)
const cancellationError = ref(null)
const cancellationNotice = ref(null)

function openCancellation(registration) {
  cancelTarget.value = registration
  cancelReason.value = ''
  cancellationError.value = null
  cancellationNotice.value = null
}

function closeCancellation() {
  cancelTarget.value = null
  cancelReason.value = ''
  cancellationError.value = null
}

async function submitCancellation() {
  if (!cancelTarget.value) {
    return
  }

  const reason = cancelReason.value.trim()

  if (reason.length < 10) {
    cancellationError.value = 'Alasan pembatalan minimal 10 karakter.'
    return
  }

  cancelling.value = true
  cancellationError.value = null
  cancellationNotice.value = null

  try {
    await api.post(`/registrations/${cancelTarget.value.id}/cancel`, { reason })
    cancellationNotice.value =
      `Registrasi ${cancelTarget.value.user?.name ?? 'peserta'} dibatalkan. `
      + 'Kuota dilepas; tiket lama menjadi VOID jika sudah terbit, dan pembayaran tidak direfund.'
    cancelTarget.value = null
    cancelReason.value = ''
    await load()
  } catch (err) {
    cancellationError.value =
      err.response?.data?.errors?.reason?.[0]
      ?? err.response?.data?.message
      ?? 'Pembatalan belum dapat disimpan. Coba lagi.'
  } finally {
    cancelling.value = false
  }
}

const summaryGroups = computed(() => {
  const summary = report.value?.summary

  if (!summary) {
    return []
  }

  return [
    {
      title: 'Kuota',
      metrics: [
        { label: 'Kapasitas', value: summary.capacity },
        { label: 'Tersedia', value: summary.available_quota },
        { label: 'Reservasi', value: summary.reserved_count },
        { label: 'Tiket terjual', value: summary.sold_count },
      ],
    },
    {
      title: 'Pendaftaran',
      metrics: [
        { label: 'Registrasi', value: summary.registrations_count },
        { label: 'Terkonfirmasi', value: summary.confirmed_registrations_count },
        { label: 'Menunggu', value: summary.pending_registrations_count },
        { label: 'Tiket diterbitkan', value: summary.tickets_count },
      ],
    },
    {
      title: 'Kehadiran & pembayaran',
      metrics: [
        { label: 'Tiket terpakai', value: summary.used_tickets_count },
        { label: 'Check-in', value: summary.check_ins_count },
        { label: 'Pembayaran diterima', value: formatCurrencyAmount(summary.paid_payments_total) },
      ],
    },
  ]
})

async function load() {
  loading.value = true
  error.value = null

  const params = { page: page.value }

  if (search.value.trim()) {
    params.search = search.value.trim()
  }

  if (activeTab.value === 'registrations' && status.value) {
    params.status = status.value
  }

  const endpoint =
    activeTab.value === 'registrations'
      ? `/reports/events/${route.params.id}`
      : `/reports/attendance/${route.params.id}`

  try {
    const { data } = await api.get(endpoint, { params })
    report.value = data.data
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Gagal memuat laporan event.'
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  page.value = 1
  load()
}

function switchTab(tab) {
  if (activeTab.value === tab) {
    return
  }

  activeTab.value = tab
  page.value = 1
  load()
}

function goToPage(target) {
  page.value = target
  load()
}

onMounted(load)
</script>

<template>
  <section class="report-page" aria-labelledby="report-title">
    <header class="report-head">
      <div>
        <p class="eyebrow">Laporan</p>
        <h1 id="report-title">{{ report?.event?.title ?? 'Laporan event' }}</h1>
        <p v-if="report?.event" class="muted">
          {{ report.event.organization?.name }} &middot;
          {{ formatDateTime(report.event.event_start) }}
        </p>
      </div>
      <RouterLink
        :to="backTarget"
        class="report-back"
      >
        Kembali ke event
      </RouterLink>
    </header>

    <div v-if="loading && !report" class="report-loading" role="status" aria-label="Memuat laporan">
      <span class="sr-only">Memuat laporan...</span>
      <AppSkeleton height="36px" width="48%" />
      <AppSkeleton height="190px" radius="16px" />
      <AppSkeleton height="260px" radius="16px" />
    </div>

    <AppAlert v-if="error" variant="error" title="Laporan belum bisa dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <template v-if="report">
      <section class="report-summary" aria-label="Ringkasan event">
        <div v-for="group in summaryGroups" :key="group.title" class="report-summary__group">
          <h2>{{ group.title }}</h2>
          <dl>
            <div v-for="metric in group.metrics" :key="metric.label" class="report-metric">
              <dt>{{ metric.label }}</dt>
              <dd>{{ metric.value }}</dd>
            </div>
          </dl>
        </div>
      </section>

      <div class="report-tabs" aria-label="Jenis laporan">
        <button
          type="button"
          class="report-tab"
          :class="{ 'is-active': activeTab === 'registrations' }"
          :aria-pressed="activeTab === 'registrations'"
          @click="switchTab('registrations')"
        >
          Laporan Registrasi
        </button>
        <button
          type="button"
          class="report-tab"
          :class="{ 'is-active': activeTab === 'attendance' }"
          :aria-pressed="activeTab === 'attendance'"
          @click="switchTab('attendance')"
        >
          Laporan Kehadiran
        </button>
      </div>

      <form class="report-filters" @submit.prevent="applyFilters">
        <div class="field">
          <label for="report-search">Cari peserta atau kode tiket</label>
          <input
            id="report-search"
            v-model="search"
            type="search"
            :placeholder="
              canSearchParticipantEmail
                ? 'Nama, email, atau kode tiket'
                : 'Nama atau kode tiket'
            "
          />
        </div>

        <div v-if="activeTab === 'registrations'" class="field">
          <label for="report-status">Status pendaftaran</label>
          <select id="report-status" v-model="status">
            <option value="">Semua status</option>
            <option value="PENDING">Menunggu pembayaran</option>
            <option value="CONFIRMED">Terkonfirmasi</option>
            <option value="EXPIRED">Kedaluwarsa</option>
            <option value="CANCELLED">Dibatalkan</option>
          </select>
        </div>

        <AppButton type="submit">Terapkan filter</AppButton>
      </form>

      <AppAlert
        v-if="cancellationNotice"
        variant="success"
        title="Pembatalan tersimpan"
      >
        {{ cancellationNotice }}
      </AppAlert>

      <form
        v-if="cancelTarget"
        class="cancel-panel"
        aria-labelledby="cancel-panel-title"
        @submit.prevent="submitCancellation"
      >
        <div>
          <h2 id="cancel-panel-title">
            Batalkan registrasi {{ cancelTarget.user?.name ?? 'peserta' }}
          </h2>
          <p>
            Kuota akan dilepas satu kali. Jika tiket sudah terbit, tiket lama menjadi VOID.
            Riwayat pembayaran tetap tersimpan; pembayaran simulasi tidak direfund.
          </p>
        </div>

        <div class="field">
          <label for="cancel-reason">Alasan pembatalan</label>
          <textarea
            id="cancel-reason"
            v-model="cancelReason"
            minlength="10"
            maxlength="1000"
            rows="3"
            required
            :disabled="cancelling"
          />
        </div>

        <AppAlert v-if="cancellationError" variant="error" title="Pembatalan gagal">
          {{ cancellationError }}
        </AppAlert>

        <div class="cancel-actions">
          <AppButton type="submit" :loading="cancelling" :disabled="cancelling">
            Konfirmasi pembatalan
          </AppButton>
          <AppButton
            type="button"
            variant="secondary"
            :disabled="cancelling"
            @click="closeCancellation"
          >
            Batal
          </AppButton>
        </div>
      </form>

      <p v-if="loading" class="report-loading__message" role="status" aria-live="polite">
        Memuat data...
      </p>

      <template v-else-if="!error">
        <AppEmptyState
          v-if="Number(report.meta?.total ?? 0) === 0"
          title="Belum ada data untuk ditampilkan"
          :description="
            hasFilters
              ? 'Ubah kata kunci atau status untuk melihat hasil lain.'
              : 'Data peserta akan muncul setelah pendaftaran atau check-in tercatat.'
          "
        />

        <div v-else class="table-wrap">
          <table v-if="activeTab === 'registrations'" class="data-table report-table">
            <caption class="sr-only">Data pendaftaran event</caption>
            <thead>
              <tr>
                <th scope="col">Pendaftar</th>
                <th scope="col">Status</th>
                <th scope="col">Kode tiket</th>
                <th scope="col">Pembayaran</th>
                <th scope="col">Waktu daftar</th>
                <th v-if="canCancelRegistrations" scope="col">Tindakan</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="registration in report.registrations" :key="registration.id">
                <td>
                  <strong>{{ registration.user?.name }}</strong>
                  <span v-if="canSearchParticipantEmail" class="muted block">
                    {{ registration.user?.email }}
                  </span>
                </td>
                <td>{{ registrationStatusLabel(registration.status) }}</td>
                <td>{{ registration.ticket?.ticket_code ?? '-' }}</td>
                <td>
                  {{ registration.payment ? paymentStatusLabel(registration.payment.status) : '-' }}
                </td>
                <td>{{ formatDateTime(registration.created_at) }}</td>
                <td v-if="canCancelRegistrations">
                  <AppButton
                    v-if="['PENDING', 'CONFIRMED'].includes(registration.status)"
                    size="sm"
                    variant="secondary"
                    :disabled="cancelling"
                    @click="openCancellation(registration)"
                  >
                    Batalkan
                  </AppButton>
                  <span v-else class="muted">-</span>
                </td>
              </tr>
            </tbody>
          </table>

          <table v-else class="data-table report-table">
            <caption class="sr-only">Data kehadiran event</caption>
            <thead>
              <tr>
                <th scope="col">Peserta</th>
                <th scope="col">Kode tiket</th>
                <th scope="col">Petugas</th>
                <th scope="col">Waktu check-in</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="attendance in report.attendances" :key="attendance.id">
                <td>
                  <strong>{{ attendance.ticket?.owner?.name }}</strong>
                  <span v-if="canSearchParticipantEmail" class="muted block">
                    {{ attendance.ticket?.owner?.email }}
                  </span>
                </td>
                <td>{{ attendance.ticket?.ticket_code }}</td>
                <td>{{ attendance.officer?.name ?? '-' }}</td>
                <td>{{ formatDateTime(attendance.checked_in_at) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <nav
          v-if="report.meta && report.meta.last_page > 1"
          class="report-pagination"
          aria-label="Halaman laporan"
        >
          <AppButton
            type="button"
            variant="secondary"
            size="sm"
            :disabled="report.meta.current_page <= 1"
            @click="goToPage(report.meta.current_page - 1)"
          >
            Sebelumnya
          </AppButton>
          <span class="report-pagination__status" aria-live="polite">
            Halaman {{ report.meta.current_page }} dari {{ report.meta.last_page }}
            ({{ report.meta.total }} data)
          </span>
          <AppButton
            type="button"
            variant="secondary"
            size="sm"
            :disabled="report.meta.current_page >= report.meta.last_page"
            @click="goToPage(report.meta.current_page + 1)"
          >
            Berikutnya
          </AppButton>
        </nav>
      </template>
    </template>
  </section>
</template>

<style scoped>
.report-page {
  display: grid;
  gap: 1.35rem;
}

.report-head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 1rem;
}

.report-head h1 {
  margin: 0;
  font-size: clamp(1.7rem, 3.5vw, 2.45rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.12;
  overflow-wrap: anywhere;
}

.report-head .muted {
  margin: 0.4rem 0 0;
  font-size: var(--text-sm);
}

.report-back {
  display: inline-flex;
  min-height: 44px;
  align-items: center;
  color: var(--brand-700);
  font-size: var(--text-sm);
  font-weight: 700;
}

.report-back:hover {
  text-decoration: underline;
  text-underline-offset: 0.2em;
}

.report-loading {
  display: grid;
  gap: 0.75rem;
}

.report-summary {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: clamp(1rem, 3vw, 2rem);
  padding: clamp(1.2rem, 3vw, 1.75rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
}

.report-summary__group {
  min-width: 0;
  padding-top: 0.75rem;
  border-top: 2px solid var(--border-strong);
}

.report-summary__group:first-child {
  border-top-color: var(--brand);
}

.report-summary__group h2 {
  margin: 0 0 0.7rem;
  font-size: var(--text-sm);
  font-weight: 700;
}

.report-summary__group dl {
  display: grid;
  gap: 0.55rem;
  margin: 0;
}

.report-metric {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 0.75rem;
}

.report-metric dt {
  color: var(--muted);
  font-size: var(--text-xs);
}

.report-metric dd {
  margin: 0;
  color: var(--text);
  font-size: var(--text-sm);
  font-weight: 700;
  text-align: right;
  overflow-wrap: anywhere;
}

.report-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  border-bottom: 1px solid var(--border);
}

.report-tab {
  min-height: 44px;
  padding: 0.55rem 0.8rem;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: var(--text-sm);
  font-weight: 600;
}

.report-tab:hover {
  color: var(--brand-700);
}

.report-tab.is-active {
  border-bottom-color: var(--brand);
  color: var(--brand-700);
}

.report-filters {
  display: grid;
  grid-template-columns: minmax(0, 1.4fr) minmax(0, 0.8fr) auto;
  align-items: end;
  gap: 0.85rem;
  padding: 1rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface);
}

.report-filters .field {
  min-width: 0;
}

.report-filters label {
  color: var(--text-soft);
  font-size: var(--text-xs);
  font-weight: 600;
}

.report-filters input,
.report-filters select {
  width: 100%;
  min-height: 46px;
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: var(--text-sm);
}

.report-filters input:focus,
.report-filters select:focus {
  border-color: var(--brand-300);
  box-shadow: 0 0 0 4px rgb(20 184 166 / 12%);
}

.cancel-panel {
  display: grid;
  gap: 0.9rem;
  padding: 1rem;
  border: 1px solid var(--border-strong);
  border-left: 4px solid var(--error);
  border-radius: var(--radius-lg);
  background: var(--surface);
}

.cancel-panel h2 {
  margin: 0;
  font-size: var(--text-lg);
}

.cancel-panel p {
  margin: 0.35rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.55;
}

.cancel-panel .field {
  display: grid;
  gap: 0.35rem;
}

.cancel-panel label {
  color: var(--text-soft);
  font-size: var(--text-xs);
  font-weight: 600;
}

.cancel-panel textarea {
  width: 100%;
  min-height: 96px;
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: var(--text-sm);
  resize: vertical;
}

.cancel-panel textarea:focus {
  border-color: var(--brand-300);
  box-shadow: 0 0 0 4px rgb(20 184 166 / 12%);
}

.cancel-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.report-loading__message {
  margin: 0;
  color: var(--muted);
  font-size: var(--text-sm);
}

.report-table {
  min-width: 720px;
}

.report-pagination {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.report-pagination__status {
  color: var(--muted);
  font-size: var(--text-sm);
  text-align: center;
}

@media (max-width: 760px) {
  .report-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .report-summary__group:last-child {
    grid-column: 1 / -1;
  }

  .report-filters {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .report-filters :deep(.btn) {
    grid-column: 1 / -1;
  }
}

@media (max-width: 520px) {
  .report-summary,
  .report-filters {
    grid-template-columns: 1fr;
  }

  .report-summary__group:last-child,
  .report-filters :deep(.btn) {
    grid-column: auto;
  }

  .report-pagination {
    justify-content: center;
  }
}
</style>
