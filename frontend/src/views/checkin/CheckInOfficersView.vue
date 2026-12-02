<script setup>
import { onMounted, ref } from 'vue'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/services/api'
import { formatDateTime } from '@/utils/format'

const applications = ref([])
const activeOfficers = ref([])
const meta = ref(null)
const page = ref(1)
const loading = ref(false)
const error = ref(null)
const notice = ref(null)

const statusLabels = {
  PENDING: 'Pending',
  APPROVED: 'Disetujui',
  REJECTED: 'Ditolak',
  DISABLED: 'Dinonaktifkan',
}

const statusTones = {
  PENDING: 'amber',
  APPROVED: 'green',
  REJECTED: 'red',
  DISABLED: 'neutral',
}

async function load(nextPage = page.value) {
  loading.value = true
  error.value = null

  try {
    const { data } = await api.get('/check-in/officer-applications', {
      params: { page: nextPage },
    })
    applications.value = data.data
    activeOfficers.value = data.active_officers
    meta.value = data.meta
    page.value = data.meta.current_page
  } catch (requestError) {
    error.value = requestError.response?.data?.message ?? 'Gagal memuat daftar petugas.'
  } finally {
    loading.value = false
  }
}

async function review(application, decision) {
  error.value = null
  notice.value = null

  try {
    await api.post(`/check-in/officer-applications/${application.id}/${decision}`)
    notice.value = decision === 'approve'
      ? 'Pengajuan disetujui. Petugas dapat ditugaskan ke event organisasinya.'
      : 'Pengajuan ditolak.'
    await load()
  } catch (requestError) {
    error.value = requestError.response?.data?.message ?? 'Status pengajuan tidak dapat diperbarui.'
  }
}

async function disable(officer) {
  if (!window.confirm(
    `Nonaktifkan ${officer.name} sebagai petugas? Hak scan dan semua penugasan event di seluruh organisasi akan dicabut.`,
  )) {
    return
  }

  error.value = null
  notice.value = null

  try {
    await api.delete(`/check-in/officers/${officer.organization_id}`)
    notice.value = 'Petugas dinonaktifkan dan seluruh hak scan serta penugasan event di semua organisasinya dicabut.'
    await load()
  } catch (requestError) {
    error.value = requestError.response?.data?.message ?? 'Petugas tidak dapat dinonaktifkan.'
  }
}

onMounted(() => load(1))
</script>

<template>
  <section class="officers-page" aria-labelledby="officers-title">
    <header class="page-intro">
      <p class="eyebrow">Admin platform</p>
      <h1 id="officers-title" class="page-intro__title">Petugas check-in</h1>
      <p class="page-intro__lead">
        Verifikasi perwakilan organisasi sebelum mereka dapat ditugaskan ke event dan melakukan check-in.
      </p>
    </header>

    <AppAlert v-if="error" variant="error" title="Perubahan tidak berhasil">{{ error }}</AppAlert>
    <AppAlert v-if="notice" variant="success" title="Status diperbarui">{{ notice }}</AppAlert>

    <section class="officer-section" aria-labelledby="active-title">
      <div class="section-heading">
        <div>
          <p class="eyebrow">Penugasan organisasi</p>
          <h2 id="active-title">Petugas aktif</h2>
        </div>
        <span class="section-count">{{ activeOfficers.length }}</span>
      </div>

      <div v-if="activeOfficers.length" class="active-list">
        <article v-for="officer in activeOfficers" :key="officer.organization_id" class="officer-card">
          <div class="officer-card__identity">
            <div>
              <h3>{{ officer.name }}</h3>
              <p>{{ officer.email }}</p>
            </div>
            <AppBadge tone="green" size="sm">Terverifikasi</AppBadge>
          </div>
          <dl class="officer-card__facts">
            <div>
              <dt>Organisasi</dt>
              <dd>{{ officer.organization_name }}</dd>
            </div>
            <div>
              <dt>Disetujui</dt>
              <dd>{{ formatDateTime(officer.approved_at) }}</dd>
            </div>
          </dl>
          <AppButton
            type="button"
            variant="secondary"
            :disabled="loading"
            @click="disable(officer)"
          >
            Nonaktifkan
          </AppButton>
        </article>
      </div>
      <p v-else class="officer-empty">Belum ada petugas aktif.</p>
    </section>

    <section class="officer-section" aria-labelledby="applications-title">
      <div class="section-heading">
        <div>
          <p class="eyebrow">Tinjau akses</p>
          <h2 id="applications-title">Pengajuan dan riwayat</h2>
        </div>
        <button type="button" class="text-button" :disabled="loading" @click="load()">
          Muat ulang
        </button>
      </div>

      <div v-if="loading && !applications.length" class="officer-empty" role="status">
        Memuat pengajuan…
      </div>
      <div v-else-if="applications.length" class="application-table-wrap">
        <table class="application-table">
          <thead>
            <tr>
              <th scope="col">Organisasi</th>
              <th scope="col">Pemohon</th>
              <th scope="col">Status</th>
              <th scope="col">Tanggal</th>
              <th scope="col"><span class="sr-only">Tindakan</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="application in applications" :key="application.id">
              <td>{{ application.organization?.name ?? '-' }}</td>
              <td>
                <strong>{{ application.applicant?.name ?? '-' }}</strong>
                <span class="applicant-email">{{ application.applicant?.email }}</span>
              </td>
              <td>
                <AppBadge :tone="statusTones[application.status] ?? 'neutral'" size="sm">
                  {{ statusLabels[application.status] ?? application.status }}
                </AppBadge>
                <span v-if="application.review_note" class="review-note">
                  {{ application.review_note }}
                </span>
              </td>
              <td>{{ formatDateTime(application.created_at) }}</td>
              <td class="application-actions">
                <template v-if="application.status === 'PENDING'">
                  <AppButton
                    type="button"
                    size="sm"
                    :disabled="loading"
                    @click="review(application, 'approve')"
                  >
                    Setujui
                  </AppButton>
                  <AppButton
                    type="button"
                    size="sm"
                    variant="secondary"
                    :disabled="loading"
                    @click="review(application, 'reject')"
                  >
                    Tolak
                  </AppButton>
                </template>
                <span v-else class="reviewer-name">
                  {{ application.reviewer?.name ? `Ditinjau ${application.reviewer.name}` : '' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-else class="officer-empty">Belum ada pengajuan petugas.</p>

      <div v-if="meta && meta.last_page > 1" class="pagination">
        <AppButton
          type="button"
          size="sm"
          variant="secondary"
          :disabled="loading || page <= 1"
          @click="load(page - 1)"
        >
          Sebelumnya
        </AppButton>
        <span>Halaman {{ page }} dari {{ meta.last_page }}</span>
        <AppButton
          type="button"
          size="sm"
          variant="secondary"
          :disabled="loading || page >= meta.last_page"
          @click="load(page + 1)"
        >
          Berikutnya
        </AppButton>
      </div>
    </section>
  </section>
</template>

<style scoped>
.officers-page {
  width: 100%;
  max-width: var(--container);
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

.officer-section {
  margin-top: 1.5rem;
  padding: clamp(1rem, 3vw, 1.5rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.section-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1rem;
}

.section-heading h2 {
  margin: 0;
  font-size: var(--text-lg);
}

.section-heading .eyebrow {
  margin: 0 0 0.15rem;
}

.section-count {
  display: grid;
  min-width: 2rem;
  min-height: 2rem;
  place-items: center;
  border-radius: 50%;
  background: var(--brand-50);
  color: var(--brand-700);
  font-weight: 700;
}

.active-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 19rem), 1fr));
  gap: 0.8rem;
}

.officer-card {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 0.9rem;
  min-width: 0;
  padding: 1rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
}

.officer-card__identity {
  display: flex;
  width: 100%;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.6rem;
}

.officer-card h3 {
  margin: 0;
  font-size: var(--text-base);
}

.officer-card p {
  margin: 0.2rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  overflow-wrap: anywhere;
}

.officer-card__facts {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
  width: 100%;
  margin: 0;
}

.officer-card__facts dt {
  color: var(--muted);
  font-size: var(--text-xs);
}

.officer-card__facts dd {
  margin: 0.15rem 0 0;
  font-size: var(--text-sm);
  overflow-wrap: anywhere;
}

.officer-empty {
  margin: 0;
  padding: 1rem 0;
  color: var(--muted);
  font-size: var(--text-sm);
}

.application-table-wrap {
  overflow-x: auto;
}

.application-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.application-table th,
.application-table td {
  padding: 0.8rem 0.7rem;
  border-top: 1px solid var(--border);
  vertical-align: top;
  font-size: var(--text-sm);
}

.application-table th {
  color: var(--muted);
  font-size: var(--text-xs);
  font-weight: 700;
}

.application-table td strong,
.applicant-email,
.review-note {
  display: block;
}

.applicant-email,
.review-note,
.reviewer-name {
  margin-top: 0.25rem;
  color: var(--muted);
  font-size: var(--text-xs);
  overflow-wrap: anywhere;
}

.application-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  margin-top: 1rem;
  color: var(--muted);
  font-size: var(--text-sm);
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  clip-path: inset(50%);
}

.text-button {
  padding: 0.35rem 0;
  border: 0;
  background: transparent;
  color: var(--brand-700);
  font: inherit;
  font-size: var(--text-sm);
  font-weight: 650;
  cursor: pointer;
}

.text-button:disabled {
  opacity: 0.55;
  cursor: wait;
}

@media (max-width: 720px) {
  .application-table {
    min-width: 44rem;
  }

  .pagination {
    flex-wrap: wrap;
  }
}
</style>
